<?php
/**
 * Runs when the plugin is deleted. The plugin isn't loaded: only the classes uninstalling needs
 * are. See Data\Uninstall.
 *
 * @package engagemuse-insights
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit();
}

require_once __DIR__ . '/common/index.php';
require_once __DIR__ . '/data/table/table.php';
require_once __DIR__ . '/data/log/log.php';
require_once __DIR__ . '/data/uninstall/uninstall.php';

\Bushww\EngageMuse\Data\Uninstall::instance()->run();
