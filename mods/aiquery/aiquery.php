<?php
namespace Bushww\EngageMuse\Mods;
use const Bushww\EngageMuse\Common\HOOK_PREFIX as HOOK_PREFIX;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

include_once 'vendors/vendor_abstract.php';
include_once 'vendors/openai.php';
include_once 'vendors/free.php';
include_once 'vendors/google.php';
include_once 'vendors/anthropic.php';

class Aiquery extends \Bushww\EngageMuse\Common\SingletonAbstract
{
    protected static $_instance = null;
    public $fieldData = null;
    public $mockData = null;
    public $prompt_template = null;
    public $envs = [];
    /** @var Aiquery\Vendors\VendorAbstract[] adapters by vendor, made on first use */
    protected $vendors = [];
    /** @var array what construct_prompt() last sent, for the llm_request log: words, dimensions */
    protected $prompt_stats = [];
    const NONCENAME = 'bwwaiq692125970e56d';
    private $nonceval = null;

    public function __construct()
    {
        add_action('init', [$this, 'initialize_assets'], 8);
        $this->prompt_template = include_once 'prompt_template.php';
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
        $this->register_log_key();

        // mock mode (development only: `'mock' => true` in the plugin's .env.php)
        if ($this->envs['mock'] ?? false):
            $data_path = plugin_dir_path(__FILE__) . $this->fieldData['MOCK']['data_file'];
            if (file_exists($data_path)):
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file
                $this->mockData = json_decode(file_get_contents($data_path), true);
            endif;
            add_action('admin_notices', [$this, 'render_mock_notice']);
        endif;
    }

    /**
     * Registers llm_request (one row per vendor call) with the log. Its meta_ref map is a
     * permanent contract: rows written with it are read with it, so a slot is never reused for
     * another field.
     */
    protected function register_log_key()
    {
        $LOG = $this->fieldData['LOG'];
        $Log = \Bushww\EngageMuse\Data\Log::instance();
        $Log->report($Log->register_key($LOG['key'], ['meta_refs' => $LOG['meta_refs']]));
    }

    /**
     * The nonce action perform_query() verifies, for a form that submits to it (the Dev Page)
     */
    public function nonce_action()
    {
        return $this->nonceval;
    }

    public function render_mock_notice()
    {
        if (!current_user_can($this->fieldData['CAPABILITY'])):
            return;
        endif;
        printf(
            '<div class="notice notice-warning"><p>%s</p></div>',
            esc_html($this->fieldData['MOCK']['notice']),
        );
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

    /**
     * An error whose message the user may see, whatever its code (the front end shows only
     * messages below 500 otherwise)
     */
    protected function handle_public_error($code, $message)
    {
        return new \WP_Error($code, $message, [$this->fieldData['PUBLIC_FLAG'] => true]);
    }

    /**
     * An adapter's error (VendorAbstract), public when it says so
     */
    protected function handle_vendor_error($error)
    {
        return empty($error['public'])
            ? $this->handle_error($error['code'], $error['message'])
            : $this->handle_public_error($error['code'], $error['message']);
    }

    public function perform_query_ajax()
    {
        if (
            !\wp_verify_nonce(
                \sanitize_text_field(\wp_unslash($_POST[self::NONCENAME] ?? '')),
                $this->nonceval,
            )
        ):
            wp_send_json_error($this->fieldData['ERRORS']['forbidden'], 403);
        endif;

        $result = $this->perform_query($_POST);
        if (is_wp_error($result)):
            $error_code = $result->get_error_code();
            // built here, as wp_send_json_error builds it from a WP_Error, plus the public flag
            // (wp_send_json_error drops the error's data)
            $PUBLIC_FLAG = $this->fieldData['PUBLIC_FLAG'];
            $error = ['code' => $error_code, 'message' => $result->get_error_message()];
            if (($result->get_error_data()[$PUBLIC_FLAG] ?? false) === true):
                $error[$PUBLIC_FLAG] = true;
            endif;
            wp_send_json_error([$error], is_numeric($error_code) ? intval($error_code) : 500);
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
        wp_send_json_error($this->fieldData['ERRORS']['terms_not_updated'], 500);
    }

    /**
     * The adapter for a vendor (a VENDORS value). OpenAI's for any other value, as before
     * adapters existed.
     *
     * @return Aiquery\Vendors\VendorAbstract
     */
    public function get_vendor($vendor_id)
    {
        $VENDORS = \Bushww\EngageMuse\Mods\LLMConfig::instance()->fieldData['VENDORS'];
        $classes = [
            $VENDORS['FREE'] => Aiquery\Vendors\Free::class,
            $VENDORS['OPENAI'] => Aiquery\Vendors\OpenAi::class,
            $VENDORS['GOOGLE'] => Aiquery\Vendors\Google::class,
            $VENDORS['ANTHROPIC'] => Aiquery\Vendors\Anthropic::class,
        ];
        $class = $classes[$vendor_id] ?? Aiquery\Vendors\OpenAi::class;
        $this->vendors[$vendor_id] ??= new $class(
            $vendor_id,
            $this->fieldData['ERRORS'],
            $this->fieldData['LOG'],
        );
        return $this->vendors[$vendor_id];
    }

    public function perform_query($params)
    {
        if (!is_user_logged_in() || !current_user_can($this->fieldData['CAPABILITY'])):
            return $this->handle_error(401, $this->fieldData['ERRORS']['unauthorized']);
        endif;

        if (
            !\wp_verify_nonce(
                \sanitize_text_field(\wp_unslash($params[self::NONCENAME])),
                $this->nonceval,
            )
        ):
            return $this->handle_error(403, $this->fieldData['ERRORS']['forbidden']);
        endif;

        $configs = \Bushww\EngageMuse\CPT\AudienceDimensions\Management::instance()->configs;
        // nothing to analyze: stop before building the prompt (and before mock mode)
        if (empty($configs['dimensions'])):
            return $this->handle_public_error(400, $this->fieldData['ERRORS']['no_dimensions']);
        endif;
        $post_id = intval($params[$this->fieldData['PARAMETERS']['post_id']] ?? null);
        $post_title = sanitize_text_field(
            $params[$this->fieldData['PARAMETERS']['post_title']] ?? null,
        );
        $post_content = $params[$this->fieldData['PARAMETERS']['post_content']] ?? null;

        if ($post_title && $post_content):
            $request_body = $this->construct_prompt($post_title, $post_content);
            // a WP_Error when the post doesn't exist
        elseif ($post_id):
            $request_body = $this->construct_prompt_for_postid($post_id);

            if (!$request_body || is_wp_error($request_body)):
                return $this->handle_error(
                    500,
                    sprintf($this->fieldData['ERRORS']['unknown_post'], $post_id),
                );
            endif;
        else:
            return $this->handle_error(400, $this->fieldData['ERRORS']['missing_post_data']);
        endif;

        $vendor = $this->get_vendor($configs['vendor']);

        if ($vendor->allows_prompt_filter()):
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

        // mock mode: the request is built as for a real analysis, but not sent
        if ($this->envs['mock'] ?? false):
            return $this->mock_response($post_id, $request_body, $configs);
        endif;

        // Free's proxy uses its own key: the stored key isn't read or sent
        $auth_headers = [];
        if ($vendor->uses_stored_key()):
            $Table = \Bushww\EngageMuse\Data\Table::instance();
            // a stored key that can't be opened: don't send the request without it
            if ($Table->key_unreadable):
                return $this->handle_public_error(
                    400,
                    $Table->fieldData['OPTIONS']['key']['ui']['unreadable'],
                );
            endif;
            // read here, not by the adapter: only a few classes may read the key
            // (Table::class_is_allowed)
            $auth_headers = $vendor->auth_headers($Table->key);
        endif;

        $started = microtime(true);
        $received = \wp_remote_post($vendor->url($configs['model']), [
            'headers' => array_merge(
                [
                    'Content-Type' => 'application/json',
                    'Content-Length' => strlen($request_body),
                ],
                $vendor->contract_headers(),
                $auth_headers,
            ),
            'timeout' => $vendor->timeout(),
            'body' => $request_body,
        ]);
        $duration_ms = intval(round((microtime(true) - $started) * 1000));

        [$result, $status, $http_code, $body_array] = $this->read_response(
            $vendor,
            $received,
            $post_id,
        );
        // dev mode: the response as received, for debugging and test fixtures
        if (($this->envs['dev'] ?? false) && $post_id):
            $RAW = $this->fieldData['RAW_EXCHANGE'];
            $this->save_raw_exchange($post_id, [
                $RAW['fields']['mode'] => $RAW['modes']['dev'],
                $RAW['fields']['vendor'] => (string) $configs['vendor'],
                $RAW['fields']['http_code'] => $http_code,
                $RAW['fields']['response'] => $this->raw_body($received),
            ]);
        endif;
        $this->log_request([
            'post_id' => $post_id,
            'source' => $this->request_source($params),
            'vendor_id' => $configs['vendor'],
            'vendor' => $vendor,
            'model_sent' => $this->model_sent($request_body, $configs['model']),
            'body' => $body_array,
            'status' => $status,
            'http_code' => $http_code,
            'duration_ms' => $duration_ms,
        ]);
        return $result;
    }

    /**
     * The vendor's response as the analysis result (the output, or an error), with what the
     * llm_request log records about it
     *
     * @return array [result, status, HTTP code or null, decoded body or null]
     */
    protected function read_response($vendor, $received, $post_id)
    {
        $STATUSES = $this->fieldData['LOG']['STATUSES'];

        if (empty($received)):
            return [
                $this->handle_error(500, $this->fieldData['ERRORS']['submission_error']),
                $STATUSES['http_error'],
                null,
                null,
            ];
        elseif (is_wp_error($received)):
            return [
                $this->handle_error(500, $received->get_error_message()),
                $this->is_timeout($received) ? $STATUSES['timeout'] : $STATUSES['http_error'],
                null,
                null,
            ];
        endif;

        $code = $received['response']['code'] ?? null;
        $http_code = is_numeric($code) ? intval($code) : null;
        if (gettype($received['body']) == 'object'):
            $body_array = (array) $received['body'];
        else:
            $body_array = json_decode($received['body'], true);
        endif;
        $error = $vendor->response_error($body_array, $code);
        if ($error):
            return [
                $this->handle_vendor_error($error),
                $STATUSES['http_error'],
                $http_code,
                $body_array,
            ];
        endif;

        $output = $vendor->parse_output($body_array);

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

        if (!$output):
            // why there's no output: the vendor's stop, an HTTP error, or the format
            $stop = $vendor->stop_status($body_array);
            if (in_array($stop, [$STATUSES['max_tokens'], $STATUSES['refusal']], true)):
                $status = $stop;
            elseif (!is_null($http_code) && $http_code >= 400):
                $status = $STATUSES['http_error'];
            else:
                $status = $STATUSES['format_error'];
            endif;

            $error = $vendor->incomplete_error($body_array);
            if ($error):
                return [$this->handle_vendor_error($error), $status, $http_code, $body_array];
            endif;
            return [
                $this->envs['dev'] ?? false
                    ? $this->handle_error(500, $received['body'])
                    : $this->handle_error(500, $this->fieldData['ERRORS']['format_error']),
                $status,
                $http_code,
                $body_array,
            ];
        endif;

        return [$output, $STATUSES['completed'], $http_code, $body_array];
    }

    /**
     * The response body as received: a string, the transport error's message, or '' when
     * there was nothing
     */
    protected function raw_body($received)
    {
        if (is_wp_error($received)):
            return $received->get_error_message();
        endif;
        $body = is_array($received) ? $received['body'] ?? '' : '';
        return is_string($body) ? $body : (string) wp_json_encode($body);
    }

    /**
     * Dev and mock modes only: the latest exchange for a post, under a protected meta key
     * (not registered, so not in REST). Nothing in the plugin reads it.
     */
    protected function save_raw_exchange($post_id, $record)
    {
        $RAW = $this->fieldData['RAW_EXCHANGE'];
        $record = array_merge([$RAW['fields']['saved_at'] => gmdate('Y-m-d H:i:s')], $record);
        // update_metadata unslashes its value; slash it so it's stored faithfully
        \update_metadata('post', $post_id, $RAW['key'], \wp_slash($record));
    }

    /**
     * WordPress reports a timeout as a transport error (cURL error 28); no error code tells it
     * apart from other transport errors
     */
    protected function is_timeout($error)
    {
        $message = strtolower($error->get_error_message());
        return strpos($message, 'curl error 28') !== false ||
            strpos($message, 'timed out') !== false;
    }

    /**
     * The request's source (a LOG SOURCES value), or null when missing or unknown
     */
    protected function request_source($params)
    {
        $source = sanitize_key((string) ($params[$this->fieldData['PARAMETERS']['source']] ?? ''));
        return in_array($source, $this->fieldData['LOG']['SOURCES'], true) ? $source : null;
    }

    /**
     * The model in the request as sent (after any `constructed_prompt` change); the configured
     * model when the body has none (Google's is in the URL)
     */
    protected function model_sent($request_body, $configured_model)
    {
        $request = json_decode((string) $request_body, true);
        $model = is_array($request) ? $request['model'] ?? null : null;
        return is_string($model) && strlen($model) ? $model : (string) $configured_model;
    }

    /**
     * Writes the llm_request row for a vendor call. A failure is reported, never returned:
     * logging doesn't stop the analysis.
     */
    protected function log_request($call)
    {
        $LOG = $this->fieldData['LOG'];
        $FIELDS = $LOG['FIELDS'];
        $fields = array_merge($call['vendor']->usage($call['body'], $call['model_sent']), [
            $FIELDS['vendor'] => (string) $call['vendor_id'],
            $FIELDS['source'] => $call['source'],
            $FIELDS['model_sent'] => $call['model_sent'],
            $FIELDS['status'] => $call['status'],
            $FIELDS['http_code'] => $call['http_code'],
            $FIELDS['duration_ms'] => $call['duration_ms'],
            $FIELDS['words_sent'] => $this->prompt_stats['words_sent'] ?? null,
            $FIELDS['dimensions'] => $this->prompt_stats['dimensions'] ?? null,
        ]);
        $Log = \Bushww\EngageMuse\Data\Log::instance();
        $Log->report(
            $Log->add(
                $LOG['key'],
                $fields,
                $call['post_id'] ? $LOG['object_type'] : null,
                $call['post_id'] ?: null,
            ),
        );
    }

    /**
     * Mock mode: a simulated response for the selected dimensions, shaped like a real one
     * (keyed by dimension name, plus the explanation). The post's raw exchange keeps the
     * request that would have been sent, so the prompt can be reviewed without using tokens.
     */
    protected function mock_response($post_id, $request_body, $configs)
    {
        $MOCK = $this->fieldData['MOCK'];
        $cptFieldData = \Bushww\EngageMuse\CPT\AudienceDimensions\Registry::instance()->fieldData;
        $body = $this->get_mock_data($configs['dimensions'] ?? []);
        $body[$cptFieldData['RESPONSE_META_KEY']] = sprintf($MOCK['metadata'], $post_id);

        if ($post_id):
            $RAW = $this->fieldData['RAW_EXCHANGE'];
            $request = json_decode($request_body, true);
            $this->save_raw_exchange($post_id, [
                $RAW['fields']['mode'] => $RAW['modes']['mock'],
                $RAW['fields']['vendor'] => (string) ($configs['vendor'] ?? ''),
                $RAW['fields']['request'] => is_array($request) ? $request : $request_body,
                $RAW['fields']['response'] => $body,
            ]);
        endif;
        if (intval($MOCK['delay_seconds']) > 0):
            sleep(intval($MOCK['delay_seconds']));
        endif;
        return $body;
    }

    /**
     * Simulated descriptors for each selected dimension: now and then `indeterminate`,
     * otherwise a few picked from get_mock_pool() with random confidence scores.
     *
     * @param array $dimensions selected dimension records (Management::get_selected_dimensions)
     */
    public function get_mock_data($dimensions = [])
    {
        $MOCK = $this->fieldData['MOCK'];
        $INDETERMINATE = \Bushww\EngageMuse\CPT\AudienceDimensions\Registry::instance()->fieldData[
            'INDETERMINATE'
        ];
        $data = [];
        foreach ((array) $dimensions as $dimension):
            if (!wp_rand(0, max(1, intval($MOCK['indeterminate_odds'])) - 1)):
                $data[$dimension['name']] = [['descriptor' => $INDETERMINATE, 'confidence' => 0.9]];
                continue;
            endif;
            $pool = $this->get_mock_pool($dimension);
            $picked = (array) array_rand($pool, min(intval($MOCK['picks']), count($pool)));
            $data[$dimension['name']] = array_map(function ($ix) use ($pool) {
                return ['descriptor' => $pool[$ix], 'confidence' => wp_rand(10, 100) / 100];
            }, $picked);
        endforeach;
        return $data;
    }

    /**
     * Descriptor names to pick from: the preferred ones when the dimension submits preferred
     * only, else the names in mockData.json for that dimension, else its existing descriptors,
     * else generic placeholders. `indeterminate` is never in the pool.
     */
    protected function get_mock_pool($dimension)
    {
        $management = \Bushww\EngageMuse\CPT\AudienceDimensions\Management::instance();
        $INDETERMINATE = \Bushww\EngageMuse\CPT\AudienceDimensions\Registry::instance()->fieldData[
            'INDETERMINATE'
        ];
        $not_indeterminate = function ($name) use ($INDETERMINATE) {
            return strlen($name) && strtolower($name) !== $INDETERMINATE;
        };

        $preferred = $this->submitted_preferred($dimension);
        if (count($preferred)):
            return $preferred;
        endif;

        $from_file = array_filter(
            array_column($this->mockData[$dimension['name']] ?? [], 'descriptor'),
            $not_indeterminate,
        );
        if (count($from_file)):
            return array_values($from_file);
        endif;

        $existing = array_filter(
            array_map(function ($term) {
                return wp_specialchars_decode($term->name, ENT_QUOTES);
            }, (array) $management->get_existing_terms($dimension['term_id'])),
            $not_indeterminate,
        );
        if (count($existing)):
            return array_values($existing);
        endif;

        return $this->fieldData['MOCK']['placeholders'];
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
        // within the limit (including exactly at it): nothing to cut
        if ($wordlimit >= count($wordix)) {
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
            return $this->handle_error(
                'not_found',
                sprintf($this->fieldData['ERRORS']['post_not_found'], $post_id),
            );
        }
        $post_title = $post->post_title;
        $post_content = $post->post_content;
        return $this->construct_prompt($post_title, $post_content);
    }

    public function construct_prompt($post_title, $raw_post_content)
    {
        $_schema = $this->prompt_template['schema'];
        $configs = \Bushww\EngageMuse\CPT\AudienceDimensions\Management::instance()->configs;
        $vendor = $this->get_vendor($configs['vendor']);

        $full_content = str_replace(['&nbsp;', PHP_EOL], ' ', wp_strip_all_tags($raw_post_content));
        $post_content = $full_content;
        $word_limit = $vendor->word_limit($configs);
        if ($word_limit):
            $post_content = $this->truncate($full_content, $word_limit);
        endif;
        $dimension_names = array_column($configs['dimensions'], 'name');
        $this->prompt_stats = [
            'words_sent' => str_word_count($post_content),
            'dimensions' => count($configs['dimensions']),
        ];

        // data only: the dimensions (with any preferred lists), then the article last,
        // marked when it was cut to the word limit
        $user_content =
            $this->dimensions_block($configs['dimensions']) .
            sprintf(
                $this->prompt_template['prompt']['Article'],
                $this->prompt_text($post_title),
                $this->prompt_text($post_content),
                $post_content !== $full_content
                    ? $this->prompt_template['prompt']['Truncated']
                    : '',
            );

        // the dimension arrays first, then `metadata`: the model writes properties in schema
        // order, so the evidence is written after the descriptors it explains
        $_schema['properties'] = array_merge(
            array_reduce(
                $dimension_names,
                function ($carry, $name) {
                    $carry[$name] = [
                        'type' => 'array',
                        'description' => 'Descriptors for ' . $this->prompt_name($name),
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
            $_schema['properties'],
        );

        $_schema['required'] = array_merge($dimension_names, $_schema['required']);

        $assembled_request = $vendor->assemble_request(
            $configs['model'],
            $this->prompt_template['instructions'],
            $user_content,
            $_schema,
        );

        return wp_json_encode($assembled_request, JSON_PRETTY_PRINT);
    }

    /**
     * The <dimensions> block: one <dimension> per selected dimension, in the given order
     * (sorted by name). A dimension that submits preferred descriptors only and has any gets
     * a <preferred> list, one per line; the rule for using it is in `instructions`.
     * A dimension with the flag but no preferred descriptors is prompted as if it were off.
     */
    protected function dimensions_block($dimensions)
    {
        $template = $this->prompt_template['prompt'];
        $blocks = '';
        foreach ((array) $dimensions as $dimension):
            $preferred_block = '';
            $preferred = array_map([$this, 'prompt_name'], $this->submitted_preferred($dimension));
            if (count($preferred)):
                $preferred_block = sprintf($template['Preferred'], implode("\n", $preferred));
            endif;
            $blocks .= sprintf(
                $template['Dimension'],
                $this->prompt_name($dimension['name']),
                $preferred_block,
            );
        endforeach;
        return sprintf($template['Dimensions'], $blocks);
    }

    /**
     * Names of the preferred descriptors to submit for a dimension: none unless it submits
     * preferred only, and no more than the vendor's limit (the first ones by name).
     */
    protected function submitted_preferred($dimension)
    {
        if (empty($dimension['submit_preferred_only'])):
            return [];
        endif;
        $management = \Bushww\EngageMuse\CPT\AudienceDimensions\Management::instance();
        $names = array_values(
            array_filter(
                array_column($management->get_preferred_descriptors($dimension['term_id']), 'name'),
                fn($name) => strlen($this->prompt_name($name)),
            ),
        );
        $limit = $this->get_vendor($management->configs['vendor'])->preferred_limit();
        return $limit ? array_slice($names, 0, $limit) : $names;
    }

    /**
     * A dimension or descriptor name as written in the prompt: without `<` and `>`, which
     * could form a tag, or backticks (removed on save too; existing terms may still have them).
     */
    protected function prompt_name($name)
    {
        return trim(str_replace(['`', '<', '>'], '', (string) $name));
    }

    /**
     * The title or content as written in the prompt: without our own tag names (opening or
     * closing, in any case), so the text can't close its <article> early.
     */
    protected function prompt_text($text)
    {
        $tags = implode('|', array_map('preg_quote', $this->prompt_template['prompt']['Tags']));
        return preg_replace('#<\s*/?\s*(?:' . $tags . ')\b[^>]*>#i', '', (string) $text);
    }
}
