<?php
namespace Bushww\EngageMuse\CPT\AudienceDimensions;

if (!defined('ABSPATH')) {
    exit();
}
// Exit if accessed directly

ob_start();
?>
{
    "TAXONOMY": "audience_dimensions",
    "POST_TYPES": ["post", "page"],
    "LABEL_SINGLE": "<?php esc_html_e('Audience Dimension', 'engagemuse-insights'); ?>",
    "LABEL_PLURAL": "<?php esc_html_e('Audience Dimensions', 'engagemuse-insights'); ?>",
    "META": {
        "key": "engagemuse_audience_dimension_explanation",
        "description": "<?php esc_html_e(
            'Explanation why descriptors were assigned to the audience dimensions',
            'engagemuse-insights',
        ); ?>",
        "type": "string",
        "default": "<?php esc_html_e('No explanation given', 'engagemuse-insights'); ?>",
        "show_in_rest": true
    },
    "RESPONSE_META_KEY": "metadata",
    "USERMETA": {
        "key": "engagemuse_profile_confirm_optout",
        "description": "<?php esc_html_e(
            'Whether user has opted out of profiling confirmations',
            'engagemuse-insights',
        ); ?>",
        "type": "boolean",
        "default": false,
        "show_in_rest": true
    },
    "META_LOG": {
        "key": "engagemuse_profiler_response",
        "description": "<?php esc_html_e('Log entry for data received from AI', 'engagemuse-insights'); ?>",
        "type": "array",
        "default": [],
        "show_in_rest": false
    },
    "META_CONFIDENCE": {
        "key": "engagemuse_profiler_confidence",
        "description": "<?php esc_html_e(
            'Confidence values for descriptor choices',
            'engagemuse-insights',
        ); ?>",
        "type": "object",
        "default": {},
        "show_in_rest": {
            "schema": {
                "type": "object",
                "additionalProperties": {
                    "type": "number"
                }
            }
        }
    },
    "JSON": {
        "variableName": "emiInferredReaderSegments",
        "audienceType": "<?php esc_html_e('Inferred reader market segments', 'engagemuse-insights'); ?>"
    },
    "UI": {
        "ids": {
            "js_foundation": "engagemuse_taxonomy_table_foundation",
            "assetName": "engagemuse_dimension_asset"
        },
        "labels": {
            "add_dimension": "<?php esc_html_e('Add New Dimension', 'engagemuse-insights'); ?>",
            "add_descriptor": "<?php esc_html_e('Add New Descriptor', 'engagemuse-insights'); ?>"
        },
        "takeovers": {
            "h1": "<?php esc_html_e('Audience Dimensions &amp; Descriptors', 'engagemuse-insights'); ?>",
            ".form-wrap h2": "<?php esc_html_e('Add New Dimension/Descriptor', 'engagemuse-insights'); ?>",
            "label[for=\"parent\"": "<?php esc_html_e('Add as...', 'engagemuse-insights'); ?>",
            "select#parent > option[value=\"-1\"]": "<?php esc_html_e(
                'New Dimension',
                'engagemuse-insights',
            ); ?>"
        },
        "classNames": {
            "StyledMulticol": "emiStyledMulticol",
            "StyledSection": "emiStyledSection",
            "StyledTable": "emiStyledTable",
            "StyledH1": "emiStyledH1",
            "StyledH2": "emiStyledH2",
            "StyledSectionBody": "emiStyledSectionBody",
            "StyledList": "emiStyledList"
        },
        "optionDescriptorPrefix": "<?php esc_html_e('Descriptor under ', 'engagemuse-insights'); ?>"
    }
}
<?php
$EngageMuseInsightsJSON = ob_get_contents();
ob_end_clean();
return $EngageMuseInsightsJSON;
