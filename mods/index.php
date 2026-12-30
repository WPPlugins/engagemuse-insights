<?php

namespace Bushww\EngageMuse\Mods;
use function Bushww\EngageMuse\Common\getAssetsPathUrl as getAssetsPathUrl;
use function Bushww\EngageMuse\Common\getBuildPathUrl as getBuildPathUrl;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

class Mods extends \Bushww\EngageMuse\Common\RegistryAbstract
{
    const ROOT_ASSETS = 'engagemuse-assets';
    protected static $_instance = null;
    public $assetFile;

    function __construct()
    {
        add_action('admin_enqueue_scripts', [$this, 'embed_root_styles']);
        $assetFilePath = getBuildPathUrl('index.asset.php')[0];
        if (file_exists($assetFilePath)):
            $this->assetFile = include $assetFilePath;
        endif;
    }

    public function embed_root_styles()
    {
        $assetsPath = getAssetsPathUrl('styles.css');

        wp_register_style(
            self::ROOT_ASSETS,
            $assetsPath[1],
            [],
            $this->assetFile['version'] ?? null,
        );
        wp_enqueue_style(self::ROOT_ASSETS);
    }
}

include_once 'dashboard/dashboard.php';
Mods::instance()->add_registry(Dashboard::instance());
include_once 'aiquery/aiquery.php';
Mods::instance()->add_registry(Aiquery::instance());
include_once 'settings/settings.php';
Mods::instance()->add_registry(Settings::instance());
include_once 'table_actions/table_actions.php';
Mods::instance()->add_registry(TableActions::instance());
include_once 'table_actions/csv.php';
Mods::instance()->add_registry(CSV::instance());
include_once 'llmconfig/llmconfig.php';
Mods::instance()->add_registry(LLMConfig::instance());
// dev only: devpage.php isn't in the release zip. An absolute path: file_exists() resolves a
// relative one from the working directory, not this folder
if (file_exists(__DIR__ . '/devpage/devpage.php')):
    include_once __DIR__ . '/devpage/devpage.php';
    Mods::instance()->add_registry(DevPage::instance());
endif;
