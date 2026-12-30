<?php
namespace Bushww\EngageMuse\Mods\Dashboard;

if (!defined('ABSPATH')) {
    exit();
}
// Exit if accessed directly

ob_start();
?>
{
    "PAGE_TITLE": "<?php esc_html_e('EngageMuse Insights - Dashboard', 'engagemuse-insights'); ?>",
    "MENU_TITLE": "<?php esc_html_e('EngageMuse Insights', 'engagemuse-insights'); ?>",
    "SLUG": "engagemuse_dashboard",
    "CAPABILITIES": "edit_posts",
    "PARENT": "options-general.php",
    "JS": {
        "varname": "emiDashboardData"
    },
    "META": {
        "suppress_welcome": {
            "key": "engagemuse_profile_suppress_welcome",
            "description": "<?php esc_html_e(
                'Hides the welcome message for the EngageMuse Insights plugin',
                'engagemuse-insights',
            ); ?>",
            "type": "boolean",
            "default": false,
            "show_in_rest": false,
            "trigger": "show-welcome"
        }
    },
    "BUILD": "dashboard",
    "UI": {
        "ids": {
            "app": "dashboard-app"
        }
    }
}
<?php
$bushww_engagemuse_json = ob_get_contents();
ob_end_clean();
return $bushww_engagemuse_json;
