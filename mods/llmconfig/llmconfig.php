<?php

namespace Bushww\EngageMuse\Mods;
use function Bushww\EngageMuse\Common\getBuildPathUrl as getBuildPathUrl;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

class LLMConfig extends \Bushww\EngageMuse\Common\SingletonAbstract
{
    protected static $_instance = null;
    const SLUG = 'llmconfig';
    const NONCENAME = 'bwwllmconfigfuwopp';
    public $fieldData = null;
    public $assetFile = null;
    public $assetName = null;
    private $nonceval = null;

    public function __construct()
    {
        add_action('init', [$this, 'initialize_assets'], 8);
        add_action('admin_menu', [$this, 'register_submenu'], 50);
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
            <div id="<?php echo esc_attr($this->fieldData['DOM_ID']['app']); ?>"<?php echo is_bool(
    $saved,
)
    ? sprintf(' data-saved="%s"', $saved ? 'true' : 'false')
    : null; ?>>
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

    public function sanitize_apikey($value)
    {
        return htmlspecialchars($value);
    }
    public function sanitize_textinput($value)
    {
        return sanitize_text_field($value);
    }
}
