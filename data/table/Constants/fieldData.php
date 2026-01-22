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
                "booleanKey": "hasKey",
                "booleanHardcodedKey": "hasWpConfigKey"
            }
        },
        "crystals": {
            "slug": "emi_salt_crystals"
        }
    }
}
<?php
$EngageMuseInsightsJSON = ob_get_contents();
ob_end_clean();
return $EngageMuseInsightsJSON;
