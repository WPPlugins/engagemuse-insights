<?php

/**
 *
 * @wordpress-plugin
 * Plugin Name:       EngageMuse Insights
 * Plugin URI:        https://www.engagemuse.com
 * Description:       EngageMuse Insights uses AI to analyze each post and builds a profile of its ideal reader, based on dimensions you choose. Clarify your audience | Tighten your messaging | Inform your strategy.
 * Version:           0.9.5
 * License:           GPL-3
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Author:            Bushnell WebWorks
 * Author URI:        https://medium.com/@bushnellwebworks
 * Text Domain:       engagemuse-insights
 *
 * @link              https://www.engagemuse.com
 * @package           engagemuse-insights
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit();
}

require_once 'common/index.php';
require_once 'data/index.php';
require_once 'cpt/index.php';
require_once 'mods/index.php';
require_once 'blocks/index.php';

register_activation_hook(__FILE__, [\Bushww\EngageMuse\Data\Table::instance(), 'activate']);
register_deactivation_hook(__FILE__, [\Bushww\EngageMuse\Data\Table::instance(), 'deactivate']);
