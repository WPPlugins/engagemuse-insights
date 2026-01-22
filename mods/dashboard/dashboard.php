<?php

namespace Bushww\EngageMuse\Mods;
use function Bushww\EngageMuse\Common\getBuildPathUrl as getBuildPathUrl;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

class Dashboard extends \Bushww\EngageMuse\Common\SingletonAbstract
{
    protected static $_instance = null;
    public $fieldData = null;
    public $assetFile = null;
    public $assetName = null;
    const NONCENAME = 'bwwdash9a36ddb18c';
    private $nonceval = null;

    public function __construct()
    {
        $this->nonceval = __FILE__ . get_current_user_id();
        add_action('init', [$this, 'initialize_assets'], 8);
        add_action('admin_menu', [$this, 'register_menu'], 20);
        add_action('admin_enqueue_scripts', [$this, 'add_inline_script'], 50);
    }

    public function initialize_assets()
    {
        $this->fieldData = json_decode(
            include plugin_dir_path(__FILE__) . 'Constants/fieldData.php',
            true,
        );

        $assetFilePath = getBuildPathUrl($this->fieldData['BUILD'] . '.asset.php')[0];
        if (file_exists($assetFilePath)):
            $this->assetFile = include $assetFilePath;
            $this->assetName = $this->fieldData['SLUG'] . '-asset';
            add_action('admin_enqueue_scripts', [$this, 'q_assets']);
        endif;
    }

    public function register_menu()
    {
        $icon =
            'data:image/svg+xml;base64,' .
            base64_encode(
                file_get_contents(
                    plugin_dir_path(dirname(__FILE__, 2)) . 'common/assets/ppa-logo-mono-icon.svg',
                ),
            );
        add_menu_page(
            $this->fieldData['PAGE_TITLE'],
            $this->fieldData['MENU_TITLE'],
            $this->fieldData['CAPABILITIES'],
            $this->fieldData['SLUG'],
            [$this, 'menu_panel'],
            $icon,
        );
    }

    public function menu_panel()
    {
        $terms_link = plugins_url('terms.html', dirname(__FILE__, 2)); ?>
            <div class="wrap <?php echo esc_attr(\Bushww\EngageMuse\Common\ROOT_CLASSNAME); ?>">
                <div id="<?php echo esc_attr($this->fieldData['UI']['ids']['app']); ?>">
                    <span>[]</span>
                </div>
                <small><?php printf(
                    /* translators: 1: hyperlink to terms page */
                    esc_html__(
                        'By using the Plugin, you acknowledge that you have read, understood, and agree to be bound by our %s.',
                        'engagemuse-insights',
                    ),
                    '<a href="' .
                        esc_attr($terms_link) .
                        '" target="_blank">' .
                        esc_html__('Terms of Use', 'engagemuse-insights') .
                        '</a>',
                ); ?></small>
            </div>
        <?php
    }

    public function q_assets()
    {
        $current_screen = get_current_screen();
        if ($current_screen->id !== "toplevel_page_{$this->fieldData['SLUG']}"):
            return;
        endif;
        wp_enqueue_style('wp-components');
        wp_register_script(
            $this->assetName,
            getBuildPathUrl($this->fieldData['BUILD'] . '.js')[1],
            $this->assetFile['dependencies'],
            $this->assetFile['version'],
            [
                'strategy' => 'defer',
            ],
        );
        wp_enqueue_script($this->assetName);
    }

    public function should_suppress_welcome()
    {
        $metaField = $this->fieldData['META']['suppress_welcome'];
        $userid = get_current_user_id();
        if (!$userid):
            return true;
        endif;
        $meta_should_suppress = get_metadata('user', $userid, $metaField['key'], true);

        if (
            wp_verify_nonce(
                sanitize_text_field(wp_unslash($_GET[self::NONCENAME] ?? '')),
                $this->nonceval,
            ) &&
            isset($_GET[$metaField['trigger']])
        ):
            $get_should_suppress = (bool) ($_GET[$metaField['trigger']] !== 'true');
            if ($get_should_suppress !== $meta_should_suppress):
                update_metadata('user', $userid, $metaField['key'], $get_should_suppress);
                $meta_should_suppress = $get_should_suppress;
            endif;
        endif;
        return $meta_should_suppress;
    }

    public function add_inline_script()
    {
        if (!current_user_can($this->fieldData['CAPABILITIES'])) {
            return;
        }
        $current_screen = get_current_screen();
        if ($current_screen->id !== "toplevel_page_{$this->fieldData['SLUG']}"):
            return;
        endif;

        $output = [
            'profileIds' => \Bushww\EngageMuse\Data\Lookups::instance()->get_recent_profile_ids(),
            'tokensReport' => \Bushww\EngageMuse\Data\Lookups::instance()->get_tokens_report(),
            'vendor' => \Bushww\EngageMuse\Data\Lookups::instance()->get_configured_vendor(),
            'suppress_welcome' => $this->should_suppress_welcome(),
            'selfUrl' => add_query_arg(
                [
                    'page' => $this->fieldData['SLUG'],
                ],
                wp_nonce_url(admin_url('admin.php'), $this->nonceval, self::NONCENAME),
            ),
        ];

        wp_add_inline_script(
            $this->assetName,
            "var {$this->fieldData['JS']['varname']} = " . wp_json_encode($output, JSON_HEX_TAG),
            'after',
        );
    }
}
