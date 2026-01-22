<?php
namespace Bushww\EngageMuse\Mods;
use const Bushww\EngageMuse\Common\HOOK_PREFIX as HOOK_PREFIX;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

class Aiquery extends \Bushww\EngageMuse\Common\SingletonAbstract
{
    protected static $_instance = null;
    public $fieldData = null;
    public $mockData = null;
    public $prompt_template = null;
    public $google_template = null;
    public $envs = [];
    const NONCENAME = 'bwwaiq692125970e56d';
    private $nonceval = null;

    public function __construct()
    {
        add_action('init', [$this, 'initialize_assets'], 8);
        if (file_exists('Constants/mockData.json')):
            $this->mockData = json_decode(
                file_get_contents(plugin_dir_path(__FILE__) . 'Constants/mockData.json', false),
                false,
            );
        endif;
        $this->prompt_template = include_once 'prompt_template.php';
        $this->google_template = include_once 'google_template.php';
        $this->nonceval = __FILE__ . get_current_user_id();
        $env_path = plugin_dir_path(dirname(__FILE__, 2)) . '.env.php';
        $this->envs = file_exists($env_path) ? include $env_path : [];
    }

    public function initialize_assets()
    {
        $this->fieldData = json_decode(
            include plugin_dir_path(__FILE__) . 'Constants/fieldData.php',
            true,
        );

        add_action('wp_ajax_' . $this->fieldData['AJAX_ACTION'], [$this, 'perform_query_ajax']);
        add_action('admin_enqueue_scripts', [$this, 'add_inline_script'], 50);
    }

    /**
     * Methods in Aiquery will verify this nonce.
     * Therefore, any classes intending to make queries,
     * must emit a nonce by invoking this method
     */
    public function emit_nonce()
    {
        wp_print_inline_script_tag(
            wp_kses(
                wp_nonce_field(esc_html($this->nonceval), esc_html(self::NONCENAME), false, false),
                [
                    'input' => [
                        'type' => ['hidden'],
                        'id' => [self::NONCENAME],
                        'name' => [self::NONCENAME],
                        'value' => [],
                    ],
                ],
            ),
            [
                'type' => 'text/html',
                'id' => esc_attr($this->fieldData['NONCE_CONTAINER']),
            ],
        );
    }

    protected function handle_error($code, $message)
    {
        $error = new \WP_Error($code, $message);
        return $error;
    }

    public function perform_query_ajax()
    {
        if (
            !\wp_verify_nonce(
                \sanitize_text_field(\wp_unslash($_POST[self::NONCENAME] ?? '')),
                $this->nonceval,
            )
        ):
            wp_send_json_error('Forbidden', 403);
        endif;

        $result = $this->perform_query($_POST);
        if (is_wp_error($result)):
            $error_code = $result->get_error_code();
            wp_send_json_error($result, is_numeric($error_code) ? intval($error_code) : 500);
            die();
        endif;
        $did_update = false;
        $post_id = intval($_POST[$this->fieldData['PARAMETERS']['post_id']] ?? 0);
        if ($post_id):
            $did_update = \Bushww\EngageMuse\CPT\AudienceDimensions\Management::instance()->set_terms_and_meta(
                $post_id,
                $result,
            );
            if ($did_update):
                wp_send_json_success($result, 200);
            endif;
        endif;
        wp_send_json_error(__('Error updating terms', 'engagemuse-insights'), 500);
    }

    public function perform_query($params)
    {
        if (!is_user_logged_in() || !current_user_can($this->fieldData['CAPABILITY'])):
            return $this->handle_error(401, 'Unauthorized');
        endif;

        if (
            !\wp_verify_nonce(
                \sanitize_text_field(\wp_unslash($params[self::NONCENAME])),
                $this->nonceval,
            )
        ):
            return $this->handle_error(403, 'Forbidden');
        endif;

        $configs = \Bushww\EngageMuse\CPT\AudienceDimensions\Management::instance()->configs;
        $post_id = intval($params[$this->fieldData['PARAMETERS']['post_id']] ?? null);
        $post_title = sanitize_text_field(
            $params[$this->fieldData['PARAMETERS']['post_title']] ?? null,
        );
        $post_content = $params[$this->fieldData['PARAMETERS']['post_content']] ?? null;

        if ($this->envs['mock'] ?? false):
            // for mock data, we simply merge the $params with the randomly-generated data
            $body = array_merge(
                $this->get_mock_data(),
                ['metadata' => "This is a mock \"placeholder\" explanation for post $post_id"],
                (array) $params,
            );

            if ($post_id):
                \update_metadata(
                    'post',
                    $post_id,
                    \Bushww\EngageMuse\CPT\AudienceDimensions\Registry::instance()->fieldData[
                        'META_LOG'
                    ]['key'],
                    $body,
                );
            endif;

            sleep(1);

            return $body;
        endif;

        if ($post_title && $post_content):
            $request_body = $this->construct_prompt($post_title, $post_content);
        elseif ($post_id):
            $request_body = $this->construct_prompt_for_postid($post_id);

            if (!$request_body):
                return $this->handle_error(500, "Unknown post $post_id");
            endif;
        else:
            return $this->handle_error(400, 'Missing post data');
        endif;

        $llm_vendor = $configs['vendor'];
        $llm_url = \Bushww\EngageMuse\Mods\LLMConfig::instance()->fieldData['OPTIONS']['vendor'][
            'constants'
        ][$llm_vendor]['url'];
        if (strpos($llm_url, '%s') > 0):
            $llm_url = sprintf($llm_url, $configs['model']);
        endif;
        $llm_key = \Bushww\EngageMuse\Data\Table::instance()->key;

        if ($llm_vendor !== 'Free'):
            /**
             * Filters the constructed prompt
             *
             * @param string $request_body  JSON-encoded prompt
             * @param int $post_id          ID of the post being analyzed (may be 0)
             */
            $request_body = apply_filters(
                // HOOK_PREFIX is correctly prefixed `engagemuse_`, ignoring check warning
                // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
                HOOK_PREFIX . 'constructed_prompt',
                $request_body,
                $post_id,
            );
        endif;

        $auth_header_keyval = \Bushww\EngageMuse\Mods\LLMConfig::instance()->fieldData[
            'AUTH_HEADER'
        ][$llm_vendor];

        $received = \wp_remote_post($llm_url, [
            'headers' => [
                'Content-Type' => 'application/json',
                'Content-Length' => strlen($request_body),
                $auth_header_keyval['key'] => sprintf($auth_header_keyval['value'], $llm_key),
            ],
            'timeout' => 90,
            'body' => $request_body,
        ]);

        if (empty($received)):
            return $this->handle_error(500, 'Unknown submission error');
        elseif (is_wp_error($received)):
            return $this->handle_error(500, $received->get_message());
        endif;

        if (gettype($received['body']) == 'object'):
            $body_array = (array) $body;
        else:
            $body_array = json_decode($received['body'], true);
        endif;
        // prettier-ignore
        if ($received['response']['code'] === 429):
            $error_message =
                $llm_vendor === 'Free'
                    ? __(
                        'You have reached the limits of the Free option. Please wait until tomorrow to submit more requests.',
                        'engagemuse-insights',
                    )
                    : __(
                        'Requests from LLM have been throttled. Please try again later.',
                        'engagemuse-insights',
                    );
            return $this->handle_error($received['response']['code'], $error_message);
        elseif (isset($body_array['error'])):
            return $this->handle_error(
                $received['response']['code'] ?? 500,
                sprintf(
                    /* translators: 1: generated error message */
                    __('Error from LLM: %s', 'engagemuse-insights'),
                    $body_array['error']['message'],
                ),
            );
        elseif (isset($body_array['success']) && !$body_array['success']):
            return $this->handle_error(
                $received['response']['code'] ?? 500,
                __('There was an error submitting to the LLM.', 'engagemuse-insights'),
            );
        endif;

        switch ($llm_vendor):
            case 'Google':
                $output = $this->parse_output_google($body_array, $post_id);
                break;
            default:
                $output = $this->parse_output_openai($body_array, $post_id);
                break;
        endswitch;

        /**
         * Filters the 'output' portion of the response received from LLM
         *
         * @param array $output     The 'output' portion of the recieved response
         * @param int $post_id      The ID of the post currently being analyzed
         */
        $output = apply_filters(
            // HOOK_PREFIX is correctly prefixed `engagemuse_`, ignoring check warning
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
            HOOK_PREFIX . 'received_output',
            $output,
            $post_id,
        );

        if (!$output) {
            if ($body_array['incomplete_details'] ?? false):
                // prettier-ignore
                if (($body_array['incomplete_details']['reason'] ?? '') == 'max_output_tokens'):
                    return $this->handle_error(
                        500,
                        __(
                            'Output token limit exceeded. Try reducing the LLM submission word limit.',
                            'engagemuse-insights',
                        ),
                    );
                else:
                    return $this->handle_error(
                        500,
                        sprintf(
                            /* translators: 1: generated error message */
                            __('Incomplete response: %s', 'engagemuse-insights'),
                            $body_array['incomplete_details']['reason'] ?? 'unsure why',
                        ),
                    );
                endif;
            endif;
            return $this->envs['dev'] ?? false
                ? this->handle_error(500, $received['body'])
                : $this->handle_error(500, __('Response format error', 'engagemuse-insights'));
        }

        return $output;
    }

    public function get_mock_data()
    {
        $data = [];
        foreach (get_object_vars($this->mockData) as $key => $values):
            if (wp_rand(0, 3)):
                $data[$key] = array_map(function ($ix) use ($values) {
                    return (array) $values[$ix];
                }, array_rand($values, 2));
            else:
                $data[$key] = [['descriptor' => 'indeterminate', 'confidence' => 0.9]];
            endif;
        endforeach;
        return $data;
    }

    protected function parse_output_openai(&$body_array, $post_id = null)
    {
        $output = null;
        foreach ($body_array['output'] as &$outitem):
            if ($outitem['type'] === 'message'):
                $meta_log_key = \Bushww\EngageMuse\CPT\AudienceDimensions\Registry::instance()
                    ->fieldData['META_LOG']['key'];
                try {
                    $output = json_decode($outitem['content'][0]['text'], 1);
                    $outitem['content'][0]['text'] = $output;
                    if ($post_id):
                        \update_metadata('post', $post_id, $meta_log_key, $body_array);
                        wp_cache_delete($meta_log_key, \Bushww\EngageMuse\Data\Table::TABLE_NAME);
                    endif;
                } catch (Exception $e) {
                    return $this->handle_error(500, $e->getMessage());
                }
                break;
            endif;
        endforeach;
        return $output;
    }

    public function parse_output_google(&$body_array, $post_id = null)
    {
        $output = null;
        foreach ($body_array['candidates'][0]['content']['parts'] ?? [] as $outitem):
            if (isset($outitem['text'])):
                $meta_log_key = \Bushww\EngageMuse\CPT\AudienceDimensions\Registry::instance()
                    ->fieldData['META_LOG']['key'];
                try {
                    $output = json_decode($outitem['text'], 1);
                    if (gettype($output) !== 'array'):
                        continue;
                    endif;
                    $body_array['output'][0]['content'][0]['text'] ??= $output;
                    $body_array['created_at'] = time();
                    if ($post_id):
                        \update_metadata('post', $post_id, $meta_log_key, $body_array);
                        wp_cache_delete($meta_log_key, \Bushww\EngageMuse\Data\Table::TABLE_NAME);
                    endif;
                } catch (Exception $e) {
                    return $this->handle_error(500, $e->getMessage());
                }
                break;
            endif;
        endforeach;
        return $output;
    }

    public function add_inline_script()
    {
        if (!current_user_can($this->fieldData['CAPABILITY'])) {
            return;
        }
        $assetName = $this->fieldData['QUERY_URL_NAME'] . time();
        wp_register_script(
            $assetName,
            null,
            null,
            \Bushww\EngageMuse\Mods\LLMConfig::instance()->assetFile['version'],
            [
                'in_footer' => false,
            ],
        );
        wp_enqueue_script($assetName);
        wp_add_inline_script(
            $assetName,
            "var {$this->fieldData['QUERY_URL_NAME']} = " .
                wp_json_encode(
                    esc_url(
                        add_query_arg(
                            [
                                'action' => $this->fieldData['AJAX_ACTION'],
                            ],
                            admin_url('admin-ajax.php'),
                        ),
                    ),
                ),
            'before',
        );
    }

    public function truncate($content, $wordlimit)
    {
        $wordix = str_word_count($content, 2);
        if ($wordlimit > count($wordix)) {
            return $content;
        }
        $stoplength = array_keys($wordix)[$wordlimit];
        return substr($content, 0, $stoplength);
    }

    public function construct_prompt_for_postid($post_id)
    {
        $configs = \Bushww\EngageMuse\CPT\AudienceDimensions\Management::instance()->configs;
        $post = get_post($post_id, OBJECT, 'display');
        if (is_wp_error($post) || !$post) {
            // prettier-ignore
            return $this->handle_error(
                'not_found',
                sprintf(
                    /* translators: 1: numeric post ID */
                    __('Post with ID %s was not found.', 'engagemuse-insights'), $post_id),
            );
        }
        $post_title = $post->post_title;
        $post_content = $post->post_content;
        return $this->construct_prompt($post_title, $post_content);
    }

    public function construct_prompt($post_title, $raw_post_content)
    {
        $_schema = $this->prompt_template['request']['text']['format']['schema'];
        $configs = \Bushww\EngageMuse\CPT\AudienceDimensions\Management::instance()->configs;

        $post_content = str_replace(['&nbsp;', PHP_EOL], ' ', wp_strip_all_tags($raw_post_content));
        if ($configs['vendor'] === 'Free'):
            $post_content = $this->truncate($post_content, 500);
        elseif ($configs['wordlimit']):
            $post_content = $this->truncate($post_content, $configs['wordlimit']);
        endif;
        $ol_dimensions = [];
        foreach ($configs['dimensions'] as $ix => $name):
            $ol_dimensions[] = sprintf('%d: `%s`', $ix + 1, $name);
        endforeach;

        $json_dimensions = array_reduce(
            $configs['dimensions'],
            function ($carry, $name) {
                return $carry . "`$name`: descriptors for $name; ";
            },
            '',
        );

        $user_content =
            sprintf(
                $this->prompt_template['prompt']['Instructions'],
                implode(', ', $ol_dimensions),
                $post_title,
            ) . PHP_EOL;

        $user_content .= __('Input: ', 'engagemuse-insights') . $post_content;

        $_schema['properties'] = array_merge(
            $_schema['properties'],
            array_reduce(
                $configs['dimensions'],
                function ($carry, $name) {
                    $carry[$name] = [
                        'type' => 'array',
                        'description' => "Descriptors for `$name`",
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'descriptor' => [
                                    'type' => 'string',
                                    'description' => 'the individual descriptor text',
                                ],
                                'confidence' => [
                                    'type' => 'number',
                                    'description' =>
                                        'your confidence in your choice of this descriptor, between 0 and 1',
                                ],
                            ],
                            'required' => ['descriptor', 'confidence'],
                            'additionalProperties' => false,
                        ],
                    ];
                    return $carry;
                },
                [],
            ),
        );

        $_schema['required'] = array_merge($_schema['required'], $configs['dimensions']);

        switch ($configs['vendor']):
            case 'Google':
                $assembled_request = $this->assemble_google($configs, $user_content, $_schema);
                break;
            default:
                $assembled_request = $this->assemble_openai($configs, $user_content, $_schema);
                break;
        endswitch;

        return wp_json_encode($assembled_request, JSON_PRETTY_PRINT);
    }

    protected function assemble_openai($configs, $user_content, $_schema)
    {
        $assembled_request = array_merge($this->prompt_template['request'], [
            'model' => $configs['model'],
        ]);
        $assembled_request['input'][] = [
            'role' => 'user',
            'content' => __('Instructions: ', 'engagemuse-insights') . $user_content,
        ];
        $assembled_request['text']['format']['schema'] = $_schema;
        return $assembled_request;
    }

    protected function assemble_google($configs, $user_content, $_schema)
    {
        $assembled_request = $this->google_template;
        $assembled_request['contents'][0]['parts'][0]['text'] =
            __('Instructions: ', 'engagemuse-insights') .
            $this->prompt_template['request']['instructions'] .
            $user_content;

        $assembled_request['generationConfig']['responseJsonSchema'] = $_schema;
        return $assembled_request;
    }
}
