<?php

namespace Bushww\EngageMuse\Common;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

require_once 'singleton_abstract.php';
require_once 'registry_abstract.php';

$EngageMuseInsightsJSON = json_decode(
    file_get_contents(plugin_dir_path(__FILE__) . 'Constants/fieldData.json', false),
    true,
);

define(__NAMESPACE__ . '\HOOK_PREFIX', $EngageMuseInsightsJSON['HOOK_PREFIX']);
define(__NAMESPACE__ . '\ROOT_CLASSNAME', $EngageMuseInsightsJSON['ROOT_CLASSNAME']);

/**
 * getBuildPathUrl
 * @param string $fileName - Optional. Filename within the build folder
 * @return array [ $path, $url ] - the path and url to build folder, including filename if provided
 */
function getBuildPathUrl($fileName = null)
{
    $path = plugin_dir_path(dirname(__FILE__)) . "build/$fileName";
    $url = plugins_url("build/$fileName", dirname(__FILE__));
    return [$path, $url];
}
function getAssetsPathUrl($fileName = null)
{
    $path = plugin_dir_path(__FILE__) . "assets/$fileName";
    $url = plugins_url("assets/$fileName", __FILE__);
    return [$path, $url];
}
