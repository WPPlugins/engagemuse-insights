<?php
namespace Bushww\EngageMuse\Data\Table;

if (!defined('ABSPATH')) {
    exit();
}
// Exit if accessed directly

ob_start();
?>
{
    "TABLE": {
        "columns": {
            "id": {
                "name": "ID",
                "schema": "BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY"
            },
            "key": {
                "name": "emi_key",
                "schema": "VARCHAR(64) UNIQUE"
            },
            "value": {
                "name": "emi_value",
                "schema": "TEXT"
            }
        },
        "create_suffix": "ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1"
    },
    "OPTIONS": {
        "key": {
            "slug": "engagemuse_llm_apikey",
            "type": "string",
            "label": "<?php esc_html_e('API Key', 'engagemuse-insights'); ?>",
            "description": "<?php esc_html_e(
                'Your API Key. This key cannot be viewed again, after you save it.',
                'engagemuse-insights',
            ); ?>",
            "sanitize_callback": "sanitize_apikey",
            "default": "",
            "ui": {
                "placeholder": "<?php esc_html_e(
                    'Paste your API key into this box, or leave empty to clear.',
                    'engagemuse-insights',
                ); ?>",
                "alreadyProvided": "<?php esc_html_e(
                    'API Key has already been provided. Click to enter a new key.',
                    'engagemuse-insights',
                ); ?>",
                "unreadable": "<?php esc_html_e(
                    'Your saved API key can’t be read (the site’s security keys may have changed). Please re-enter it.',
                    'engagemuse-insights',
                ); ?>",
                "keepSaved": "<?php esc_html_e('Keep the saved key', 'engagemuse-insights'); ?>",
                "remove": {
                    "button": "<?php esc_html_e('Remove API Key', 'engagemuse-insights'); ?>",
                    "unusedOnFree": "<?php esc_html_e(
                        'An API key is still saved for another provider. The Free option doesn’t need it.',
                        'engagemuse-insights',
                    ); ?>",
                    "confirmTitle": "<?php esc_html_e('Remove the API key?', 'engagemuse-insights'); ?>",
                    "confirmMessage": "<?php esc_html_e(
                        'The saved API key will be deleted from this site. You can enter a key again at any time.',
                        'engagemuse-insights',
                    ); ?>",
                    "cancel": "<?php esc_html_e('Cancel', 'engagemuse-insights'); ?>",
                    "removed": "<?php esc_html_e('API key removed.', 'engagemuse-insights'); ?>",
                    "failed": "<?php esc_html_e(
                        'The API key couldn’t be removed. Please try again.',
                        'engagemuse-insights',
                    ); ?>"
                },
                "booleanKey": "hasKey",
                "booleanHardcodedKey": "hasWpConfigKey",
                "booleanUnreadableKey": "keyUnreadable"
            }
        },
        "key_salt": {
            "slug": "emi_key_salt"
        },
        "data_version": {
            "slug": "engagemuse_data_version",
            "default": 0
        }
    },
    "SITE_OPTIONS": {
        "table_created": {
            "slug": "engagemuse_config_table_created"
        }
    },
    "DATA_VERSION": 2
}
<?php
$bushww_engagemuse_json = ob_get_contents();
ob_end_clean();
return $bushww_engagemuse_json;
