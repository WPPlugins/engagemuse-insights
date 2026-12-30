<?php
namespace Bushww\EngageMuse\Blocks\DoProfile;

if (!defined('ABSPATH')) {
    exit();
}
// Exit if accessed directly

ob_start();
?>
{
    "SLUG": "doprofile",
    "ALLOWED_TYPES": ["post" ],
    "SIDEBAR": {
        "pluginName": "engagemuse-do-profile-sidebar",
        "panelTitle": "<?php esc_html_e('EngageMuse Insights Profile', 'engagemuse-insights'); ?>",
        "panelName": "EngageMuseProfileSidebar",
        "actionLabel": "<?php esc_html_e('Analyze This Post', 'engagemuse-insights'); ?>",
        "actionLabelRerun": "<?php esc_html_e('Re-Run Analysis', 'engagemuse-insights'); ?>",
        "actionLabelUnsaved": "<?php esc_html_e('Analyze Unsaved Post', 'engagemuse-insights'); ?>",
        "actionLabelUnsavedRerun": "<?php esc_html_e('Re-analyze Unsaved Post', 'engagemuse-insights'); ?>",
        "emptyState": "<?php esc_html_e(
            'Analyze to generate an Audience Profile.',
            'engagemuse-insights',
        ); ?>",
        "successToast": "<?php esc_html_e('Audience Profile ready.', 'engagemuse-insights'); ?>",
        "infoButtonLabel": "<?php esc_html_e('Explanation', 'engagemuse-insights'); ?>"
    }
}
<?php
$bushww_engagemuse_json = ob_get_contents();
ob_end_clean();
return $bushww_engagemuse_json;
