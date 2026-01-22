<?php
namespace Bushww\EngageMuse\Mods\TableActions;

if (!defined('ABSPATH')) {
    exit();
}
// Exit if accessed directly

ob_start();
?>
{
    "PAGE_TITLE": "<?php esc_html_e('EngageMuse Insights - Posts', 'engagemuse-insights'); ?>",
    "MENU_TITLE": "<?php esc_html_e('Posts', 'engagemuse-insights'); ?>",
    "SLUG": "engagemuse_list",
    "CAPABILITIES": "edit_posts",
    "QUERY": {
        "statuses": [
            "publish", "draft", "private", "future"
        ],
        "per_page": 10
    },
    "FILTERS": {
        "label": "<?php esc_html_e('Dimension', 'engagemuse-insights'); ?>",
        "id": "profile-list-filters",
        "exists": {
            "name": "filter",
            "options": {
                "": "<?php esc_html_e('All', 'engagemuse-insights'); ?>",
                "exists": "<?php esc_html_e('All Analyzed Posts', 'engagemuse-insights'); ?>",
                "not exists": "<?php esc_html_e('Not Analyzed', 'engagemuse-insights'); ?>"
            },
            "multiple": "<?php esc_html_e('Multiple Values', 'engagemuse-insights'); ?>"
        },
        "categories": {
            "name": "cat",
            "label": "<?php esc_html_e('Category', 'engagemuse-insights'); ?>"
        },
        "tags": {
            "name": "tag_id",
            "label": "<?php esc_html_e('Tag', 'engagemuse-insights'); ?>"
        },
        "search": {
            "label": "<?php esc_html_e('Search', 'engagemuse-insights'); ?>",
            "id": "search_id"
        }
    },
    "UI": {
        "ids": {
            "scaffold": "table_actions-scaffold",
            "filters": "table_actions-filters",
            "bulk": "table_actions-bulk-actions",
            "app": "table_actions-app",
            "csv": "table_actions-csv"
        },
        "classNames": {
            "profileCell": "emi-reader-profile",
            "profileResults": "emi-reader-profile-results",
            "profileUnknown": "emi-reader-profile-unknown",
            "noProfile": "emi-reader-profile-empty",
            "checkbox": "emi-do-profile"
        },
        "dataAttributes": {
            "postid": "postid"
        }
    },
    "TABLE": {
        "heads": {
            "title": "<?php esc_html_e('Title', 'engagemuse-insights'); ?>",
            "post_status": "<?php esc_html_e('Post Status', 'engagemuse-insights'); ?>",
            "profile": "<?php esc_html_e('EngageMuse Insights Reader Profile', 'engagemuse-insights'); ?>"
        },
        "actions": {
            "clear": {
                "label": "<?php esc_html_e('Clear Profile Data', 'engagemuse-insights'); ?>",
                "value": "clear"
            },
            "analyze": {
                "label": "<?php esc_html_e('Analyze Selected', 'engagemuse-insights'); ?>",
                "value": "analyze"
            }
        },
        "links": {
            "edit": "<?php esc_html_e('Edit', 'engagemuse-insights'); ?>",
            "related": "View Related",
            "explanation": "Explanation",
            "view": "View"
        },
        "classNames": {
            "explanation": "do-link-explanation"
        }
    },
    "CSV": {
        "slug": "engagemuse_csv",
        "label": "<?php esc_html_e('Download CSV', 'engagemuse-insights'); ?>",
        "filename_prefix": "EngageMuse-",
        "headers": {
            "ID": "<?php esc_html_e('Post ID', 'engagemuse-insights'); ?>",
            "title": "<?php esc_html_e('Post Title', 'engagemuse-insights'); ?>",
            "created": "<?php esc_html_e('Created Date', 'engagemuse-insights'); ?>",
            "modified": "<?php esc_html_e('Modified Date', 'engagemuse-insights'); ?>",
            "status": "<?php esc_html_e('Post Status', 'engagemuse-insights'); ?>",
            "dimension": "<?php esc_html_e('Audience Dimension', 'engagemuse-insights'); ?>",
            "descriptor": "<?php esc_html_e('Descriptor', 'engagemuse-insights'); ?>",
            "confidence": "<?php esc_html_e('Confidence Score 0-1', 'engagemuse-insights'); ?>"
        }
    }
}
<?php
$EngageMuseInsightsJSON = ob_get_contents();
ob_end_clean();
return $EngageMuseInsightsJSON;
