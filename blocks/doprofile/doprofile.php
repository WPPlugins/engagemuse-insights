<?php

namespace Bushww\EngageMuse\Blocks;
use function Bushww\EngageMuse\Common\getBuildPathUrl as getBuildPathUrl;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

class DoProfile extends \Bushww\EngageMuse\Common\SingletonAbstract
{
    protected static $instance = null;
    public $fieldData = null;
    public $assetFile = null;
    public $assetName = null;

    public function __construct()
    {
        add_action('init', [$this, 'initialize_assets'], 8);
        add_action('load-post.php', [$this, 'conditionally_emit_nonce']);
        add_action('load-post-new.php', [$this, 'conditionally_emit_nonce']);
    }

    public function initialize_assets()
    {
        $this->fieldData = json_decode(
            include plugin_dir_path(__FILE__) . 'Constants/fieldData.php',
            true,
        );
        $assetFilePath = getBuildPathUrl($this->fieldData['SLUG'] . '.asset.php')[0];
        if (file_exists($assetFilePath)):
            $this->assetFile = include $assetFilePath;
            $this->assetName = $this->fieldData['SLUG'] . '-asset';
            add_action('admin_enqueue_scripts', [$this, 'q_assets']);
        endif;
    }

    public function ok_to_register($type = null)
    {
        global $typenow;
        if (is_null($type)) {
            $type = $typenow;
        }

        if (!count((array) $this->fieldData['ALLOWED_TYPES'])) {
            return true;
        }

        if (in_array($type, $this->fieldData['ALLOWED_TYPES'])) {
            return true;
        }
        return false;
    }

    public function q_assets()
    {
        if (!$this->ok_to_register()) {
            return;
        }

        wp_register_script(
            $this->assetName,
            getBuildPathUrl($this->fieldData['SLUG'] . '.js')[1],
            $this->assetFile['dependencies'],
            $this->assetFile['version'],
            [
                'strategy' => 'defer',
            ],
        );
        wp_enqueue_script($this->assetName);

        $stylePathUrl = getBuildPathUrl('style-' . $this->fieldData['SLUG'] . '.css');
        if (!file_exists($stylePathUrl[0])) {
            return;
        }
        wp_register_style($this->assetName, $stylePathUrl[1], [], $this->assetFile['version']);
        wp_enqueue_style($this->assetName);
    }

    public function conditionally_emit_nonce()
    {
        if (!$this->ok_to_register()) {
            return;
        }
        $current_screen = get_current_screen();
        if ($current_screen->base !== 'post'):
            return;
        endif;
        if (
            $current_screen->action === 'add' ||
            sanitize_text_field(
                wp_unslash(
                    // nonce inappropriate here; need to verify current page, so ignoring check warning
                    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                    $_GET['action'] ?? false,
                ),
            ) === 'edit'
        ):
            add_action('admin_footer', [\Bushww\EngageMuse\Mods\Aiquery::instance(), 'emit_nonce']);
        endif;
    }
}
