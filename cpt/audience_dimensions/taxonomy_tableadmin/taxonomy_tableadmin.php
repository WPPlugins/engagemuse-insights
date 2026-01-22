<?php

namespace Bushww\EngageMuse\CPT\AudienceDimensions;
use const Bushww\EngageMuse\Common\HOOK_PREFIX as HOOK_PREFIX;
use function Bushww\EngageMuse\Common\getBuildPathUrl as getBuildPathUrl;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

class TaxonomyTableAdmin extends \Bushww\EngageMuse\Common\SingletonAbstract
{
    protected static $_instance = null;
    public $assetFile = null;
    public $assetName = null;

    public function __construct()
    {
        add_action('init', [$this, 'initialize_assets'], 8);
    }

    public function initialize_assets()
    {
        $TAXONOMY = Registry::instance()->fieldData['TAXONOMY'];
        add_action("after-$TAXONOMY-table", [$this, 'add_js_foundation']);

        $assetFilePath = getBuildPathUrl('audience_dimensions.asset.php')[0];
        if (file_exists($assetFilePath)):
            $this->assetFile = include $assetFilePath;
            $this->assetName = Registry::instance()->fieldData['UI']['ids']['assetName'];
            add_action('admin_enqueue_scripts', [$this, 'q_assets']);
        endif;
    }

    public function q_assets()
    {
        global $pagenow;
        $screen = get_current_screen();

        if (
            !is_admin() ||
            $pagenow !== 'edit-tags.php' ||
            $screen->id !== 'edit-' . Registry::instance()->fieldData['TAXONOMY']
        ):
            return;
        endif;

        wp_register_script(
            $this->assetName,
            getBuildPathUrl('audience_dimensions.js')[1],
            $this->assetFile['dependencies'],
            $this->assetFile['version'],
            [
                'strategy' => 'defer',
            ],
        );
        wp_enqueue_script($this->assetName);

        if (!file_exists(getBuildPathUrl('style-audience_dimensions.css')[0])):
            return;
        endif;

        wp_register_style(
            $this->assetName,
            getBuildPathUrl('style-audience_dimensions.css')[1],
            [],
            $this->assetFile['version'],
        );
        wp_enqueue_style($this->assetName);
    }

    public function add_js_foundation()
    {
        if (!is_admin()) {
            return;
        } ?>
        <div id="<?php echo esc_attr(
            Registry::instance()->fieldData['UI']['ids']['js_foundation'],
        ); ?>"></div>
        <?php
    }
}
