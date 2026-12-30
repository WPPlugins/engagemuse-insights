<?php

namespace Bushww\EngageMuse\Mods;
use function Bushww\EngageMuse\Common\getBuildPathUrl as getBuildPathUrl;
use const Bushww\EngageMuse\Common\HOOK_PREFIX as HOOK_PREFIX;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

class LLMConfig extends \Bushww\EngageMuse\Common\SingletonAbstract
{
    protected static $_instance = null;
    const SLUG = 'llmconfig';
    const NONCENAME = 'bwwllmconfigfuwopp';
    // save_configs() result when the model isn't listed for the vendor: a PANEL_UI.saveNotice key
    const SAVE_INVALID_MODEL = 'invalidModel';
    public $fieldData = null;
    public $assetFile = null;
    public $assetName = null;
    private $nonceval = null;

    public function __construct()
    {
        add_action('init', [$this, 'initialize_assets'], 8);
        add_action('admin_menu', [$this, 'register_submenu'], 50);
        add_action('rest_api_init', [$this, 'register_rest']);
        $this->nonceval = __FILE__ . get_current_user_id();
    }

    public function initialize_assets()
    {
        $this->fieldData = json_decode(
            include plugin_dir_path(__FILE__) . 'Constants/fieldData.php',
            true,
        );
        $this->fieldData['OPTIONS']['key'] = \Bushww\EngageMuse\Data\table::instance()->fieldData[
            'OPTIONS'
        ]['key'];

        $assetFilePath = getBuildPathUrl(self::SLUG . '.asset.php')[0];
        if (file_exists($assetFilePath)):
            $this->assetFile = include $assetFilePath;
            $this->assetName = $this->fieldData['SLUG'] . '-asset';
            add_action('admin_enqueue_scripts', [$this, 'q_assets']);
        endif;
        add_action('wp_ajax_' . $this->fieldData['AJAX_ACTION'], [$this, 'perform_action_ajax']);
        add_action('admin_enqueue_scripts', [$this, 'add_inline_script'], 50);
    }

    public function register_submenu()
    {
        add_submenu_page(
            Dashboard::instance()->fieldData['SLUG'],
            $this->fieldData['PAGE_TITLE'],
            $this->fieldData['MENU_TITLE'],
            $this->fieldData['CAPABILITIES'],
            $this->fieldData['SLUG'],
            [$this, 'submenu_panel'],
        );
    }

    public function submenu_panel()
    {
        $saved = null;
        if (
            isset(
                // only confirming isset here; nonce check is done in ->save_configs()
                // phpcs:ignore WordPress.Security.NonceVerification.Missing
                $_POST[self::NONCENAME],
            )
        ):
            $saved = $this->save_configs();
        endif;
        ?>
        <div class="wrap <?php echo esc_attr(\Bushww\EngageMuse\Common\ROOT_CLASSNAME); ?>">
            <h1><?php echo esc_html($this->fieldData['PAGE_TITLE']); ?></h1>

            <form method="POST">
            <div id="<?php echo esc_attr($this->fieldData['DOM_ID']['app']); ?>"<?php echo is_null(
    $saved,
)
    ? null
    : sprintf(
        ' data-saved="%s"',
        esc_attr(is_bool($saved) ? ($saved ? 'true' : 'false') : $saved),
    ); ?>>
                — — —
            </div>
            <?php wp_nonce_field($this->nonceval, self::NONCENAME); ?>
            <button type="submit" class="button button-primary">Save Configuration</button>
            </form>
        </div>

        <?php
    }

    public function okay_to_q()
    {
        if (!current_user_can($this->fieldData['CAPABILITIES'])) {
            return false;
        }
        $self_id =
            sanitize_title(Dashboard::instance()->fieldData['MENU_TITLE']) .
            '_page_' .
            $this->fieldData['SLUG'];
        $current_screen = get_current_screen();
        return $current_screen->id === $self_id;
    }

    public function q_assets()
    {
        if (!$this->okay_to_q()):
            return;
        endif;

        wp_enqueue_style('wp-components');

        wp_register_script(
            $this->assetName,
            getBuildPathUrl(self::SLUG . '.js')[1],
            $this->assetFile['dependencies'],
            $this->assetFile['version'],
            [
                'strategy' => 'defer',
            ],
        );
        wp_enqueue_script($this->assetName);

        $css_pathurl = getBuildPathUrl('style-' . self::SLUG . '.css');

        if (!file_exists($css_pathurl[0])) {
            return;
        }
        wp_register_style($this->assetName, $css_pathurl[1], [], $this->assetFile['version']);
        wp_enqueue_style($this->assetName);
    }

    public function add_inline_script()
    {
        if (!$this->okay_to_q()):
            return;
        endif;

        $assetName = $this->fieldData['QUERY_URL_NAME'] . time();
        wp_register_script($assetName, null, null, $this->assetFile['version'], [
            'in_footer' => false,
        ]);
        wp_enqueue_script($assetName);
        wp_add_inline_script(
            $assetName,
            "var {$this->fieldData['QUERY_URL_NAME']} = " .
                wp_json_encode(
                    add_query_arg(
                        [
                            'action' => $this->fieldData['AJAX_ACTION'],
                        ],
                        admin_url('admin-ajax.php'),
                    ),
                    JSON_HEX_TAG,
                ),
            'before',
        );
        // the model lists after the ui_model_dropdown filter, and each vendor's recommended model
        wp_add_inline_script(
            $assetName,
            "var {$this->fieldData['MODEL_OPTIONS_NAME']} = " .
                wp_json_encode(
                    [
                        'options' => $this->get_model_lists(),
                        'recommended' => $this->get_recommended_models(),
                    ],
                    JSON_HEX_TAG,
                ),
            'before',
        );
    }

    /**
     * The model IDs in a vendor's dropdown: the coded list, after the ui_model_dropdown filter
     * for BYOK vendors (Fusio sets Free's model, so Free's list isn't filtered)
     *
     * @param string $vendor a VENDORS value
     * @return string[] model IDs, in order
     */
    public function get_model_options($vendor)
    {
        $coded = array_values(
            (array) ($this->fieldData['OPTIONS']['model']['ui']['options'][$vendor] ?? []),
        );
        if ($vendor === $this->fieldData['VENDORS']['FREE']):
            return $coded;
        endif;

        /**
         * Filters the model IDs listed in a vendor's model dropdown on the LLM Config page
         *
         * @param string[] $options the plugin's model IDs for this vendor
         * @param string   $vendor  the vendor, e.g. "Open AI" or "Google"
         */
        $filtered = apply_filters(
            // HOOK_PREFIX is correctly prefixed `engagemuse_`, ignoring check warning
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
            HOOK_PREFIX . 'ui_model_dropdown',
            $coded,
            $vendor,
        );
        if (!is_array($filtered) || !count($filtered)):
            return $coded;
        endif;
        // non-empty strings, trimmed, once each; reindexed so JS gets an array, not an object
        $models = array_values(
            array_unique(
                array_filter(
                    array_map(function ($model) {
                        return is_string($model) ? trim($model) : '';
                    }, $filtered),
                    'strlen',
                ),
            ),
        );
        return count($models) ? $models : $coded;
    }

    /**
     * The (filtered) model lists of every vendor, keyed by VENDORS value
     */
    public function get_model_lists()
    {
        $lists = [];
        foreach ($this->fieldData['VENDORS'] as $vendor):
            $lists[$vendor] = $this->get_model_options($vendor);
        endforeach;
        return $lists;
    }

    /**
     * A vendor's recommended model: the model at its `recommended` index in the coded list
     * (an index, so no model ID is stored twice), or the first of its filtered list when the
     * filter removed that model or the index doesn't point at one
     *
     * @param string $vendor a VENDORS value
     * @return string the model ID ('' for an unknown vendor)
     */
    public function recommended_model($vendor)
    {
        $MODEL_UI = $this->fieldData['OPTIONS']['model']['ui'];
        $coded = array_values((array) ($MODEL_UI['options'][$vendor] ?? []));
        $index = $MODEL_UI['recommended'][$vendor] ?? null;
        $recommended = is_int($index) ? $coded[$index] ?? null : null;

        $options = $this->get_model_options($vendor);
        if (in_array($recommended, $options, true)):
            return $recommended;
        endif;
        return $options[0] ?? '';
    }

    /**
     * Every vendor's recommended model, keyed by VENDORS value
     */
    public function get_recommended_models()
    {
        $recommended = [];
        foreach ($this->fieldData['VENDORS'] as $vendor):
            $recommended[$vendor] = $this->recommended_model($vendor);
        endforeach;
        return $recommended;
    }

    public function perform_action_ajax()
    {
        $OPTIONS = $this->fieldData['OPTIONS'];
        if (!current_user_can($this->fieldData['CAPABILITIES'])) {
            return;
        }

        $gotten_options = \Bushww\EngageMuse\Data\Lookups::instance()->get_configured_vendor();

        wp_send_json_success($gotten_options);
    }

    /**
     * The key route, in Settings' REST namespace and version
     */
    public function register_rest()
    {
        $NAMESPACE = Settings::instance()->fieldData['REST'];
        register_rest_route(
            "{$NAMESPACE['namespace']}/{$NAMESPACE['version']}",
            $this->fieldData['REST']['route'],
            [
                [
                    'methods' => \WP_REST_Server::DELETABLE,
                    'callback' => [$this, 'rest_remove_key'],
                    'permission_callback' => [$this, 'rest_permission_callback'],
                    'show_in_index' => false,
                ],
            ],
        );
    }

    public function rest_permission_callback()
    {
        return current_user_can($this->fieldData['CAPABILITIES']);
    }

    /**
     * Whether the key is set by ENGAGEMUSE_API_KEY in wp-config.php
     */
    public function key_in_wp_config()
    {
        return defined('ENGAGEMUSE_API_KEY');
    }

    /**
     * REST: deletes the stored API key. Returns the key flags get_configured_vendor returns,
     * or an error when a key is still stored afterwards. A key set in wp-config.php stays (only
     * the stored one is deleted), so it can't be checked.
     */
    public function rest_remove_key()
    {
        $KEY_UI = $this->fieldData['OPTIONS']['key']['ui'];
        $table = \Bushww\EngageMuse\Data\Table::instance();
        $table->key = '';

        $in_wp_config = $this->key_in_wp_config();
        if (!$in_wp_config && $table->has_key):
            return new \WP_Error('engagemuse_key_not_removed', $KEY_UI['remove']['failed'], [
                'status' => 500,
            ]);
        endif;
        return [
            $KEY_UI['booleanHardcodedKey'] => $in_wp_config,
            $KEY_UI['booleanKey'] => $in_wp_config,
            $KEY_UI['booleanUnreadableKey'] => false,
        ];
    }

    public function save_configs()
    {
        if (!current_user_can($this->fieldData['CAPABILITIES'])) {
            return false;
        }
        if (
            !\wp_verify_nonce(
                \sanitize_text_field(\wp_unslash($_POST[self::NONCENAME] ?? '')),
                $this->nonceval,
            )
        ):
            return false;
        endif;
        $OPTIONS = $this->fieldData['OPTIONS'];

        $posted = [];
        foreach ($OPTIONS as $key => $opt):
            if (isset($_POST[$opt['slug']])):
                $posted[$opt['slug']] = call_user_func(
                    [$this, $opt['sanitize_callback']],
                    \sanitize_text_field(\wp_unslash($_POST[$opt['slug']] ?? '')),
                );
            endif;
        endforeach;

        if (!$this->posted_model_is_listed($posted)):
            // nothing is saved: a new vendor stored with the old vendor's model would mismatch
            return self::SAVE_INVALID_MODEL;
        endif;

        foreach ($posted as $key => $value):
            switch ($key):
                case $OPTIONS['key']['slug']:
                    \Bushww\EngageMuse\Data\Table::instance()->key =
                        $posted[$OPTIONS['key']['slug']];
                    break;
                default:
                    \Bushww\EngageMuse\Data\Table::instance()->insert_or_update_config(
                        $key,
                        $value,
                    );
                    break;
            endswitch;
        endforeach;
        return true;
    }

    /**
     * Whether the posted model is in the vendor's (filtered) list: the posted vendor, or the
     * saved one when none is posted. A posted vendor needs a posted model. A save with neither
     * (e.g. only the API key) has nothing to check.
     *
     * @param array $posted sanitized values, keyed by option slug
     */
    public function posted_model_is_listed($posted)
    {
        $OPTIONS = $this->fieldData['OPTIONS'];
        $vendor_slug = $OPTIONS['vendor']['slug'];
        $model_slug = $OPTIONS['model']['slug'];
        if (!isset($posted[$vendor_slug]) && !isset($posted[$model_slug])):
            return true;
        endif;
        $vendor =
            $posted[$vendor_slug] ??
            \Bushww\EngageMuse\Data\Table::instance()->get_config(
                $vendor_slug,
                $OPTIONS['vendor']['default'] ?? null,
            );
        $model = $posted[$model_slug] ?? null;
        return is_string($vendor) &&
            is_string($model) &&
            in_array($model, $this->get_model_options($vendor), true);
    }

    public function sanitize_apikey($value)
    {
        return htmlspecialchars($value);
    }
    public function sanitize_textinput($value)
    {
        return sanitize_text_field($value);
    }
}
