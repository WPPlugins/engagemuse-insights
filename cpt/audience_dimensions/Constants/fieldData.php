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
    "POST_TYPES": ["post"],
    "REST_PROFILE_CAPABILITY": "read",
    "LABEL_SINGLE": "<?php esc_html_e('Audience Dimension', 'engagemuse-insights'); ?>",
    "LABEL_PLURAL": "<?php esc_html_e('Audience Dimensions', 'engagemuse-insights'); ?>",
    "LABELS": {
        "add_new": "<?php esc_html_e('Add New', 'engagemuse-insights'); ?>",
        "add_new_item": "<?php esc_html_e('Add New Audience Dimension', 'engagemuse-insights'); ?>",
        "new_item": "<?php esc_html_e('New Audience Dimension', 'engagemuse-insights'); ?>",
        "edit_item": "<?php esc_html_e('Edit Audience Dimension', 'engagemuse-insights'); ?>",
        "view_item": "<?php esc_html_e('View Audience Dimension', 'engagemuse-insights'); ?>",
        "all_items": "<?php esc_html_e('All Audience Dimensions', 'engagemuse-insights'); ?>",
        "search_items": "<?php esc_html_e('Search Audience Dimensions', 'engagemuse-insights'); ?>",
        "parent_item": "<?php esc_html_e('Dimension', 'engagemuse-insights'); ?>",
        "parent_item_colon": "<?php esc_html_e('Dimension:', 'engagemuse-insights'); ?>",
        "parent_field_description": "<?php esc_html_e(
            'The dimension this descriptor belongs to.',
            'engagemuse-insights',
        ); ?>",
        "not_found": "<?php esc_html_e('No audience dimensions found', 'engagemuse-insights'); ?>",
        "not_found_in_trash": "<?php esc_html_e(
            'No audience dimensions found in trash',
            'engagemuse-insights',
        ); ?>"
    },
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
    "META_PROFILED_AT": {
        "key": "_engagemuse_profiled_at"
    },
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
    "META_PREFERRED": {
        "key": "engagemuse_preferred_descriptor",
        "description": "<?php esc_html_e(
            'Whether the descriptor is preferred (true) or proposed',
            'engagemuse-insights',
        ); ?>",
        "type": "boolean",
        "default": false,
        "show_in_rest": true
    },
    "META_DIMENSION_SELECTED": {
        "key": "engagemuse_dimension_selected",
        "description": "<?php esc_html_e(
            'Whether the dimension is selected for analysis',
            'engagemuse-insights',
        ); ?>",
        "type": "boolean",
        "default": false,
        "show_in_rest": false
    },
    "META_SUBMIT_PREFERRED_ONLY": {
        "key": "engagemuse_submit_preferred_only",
        "description": "<?php esc_html_e(
            'Whether analysis asks the AI to choose from the dimension’s preferred descriptors',
            'engagemuse-insights',
        ); ?>",
        "type": "boolean",
        "default": false,
        "show_in_rest": false
    },
    "META_DISPLAY_PREFERRED_ONLY": {
        "key": "engagemuse_display_preferred_only",
        "description": "<?php esc_html_e(
            'Whether public output shows only the dimension’s preferred descriptors',
            'engagemuse-insights',
        ); ?>",
        "type": "boolean",
        "default": false,
        "show_in_rest": false
    },
    "META_CONFIDENCE_THRESHOLD": {
        "key": "engagemuse_confidence_threshold",
        "description": "<?php esc_html_e(
            'Minimum confidence (0 to 1) for a descriptor to appear in public output',
            'engagemuse-insights',
        ); ?>",
        "type": "number",
        "default": 0,
        "show_in_rest": false
    },
    "INDETERMINATE": "indeterminate",
    "JSON": {
        "variableName": "emiInferredReaderSegments",
        "audienceType": "<?php esc_html_e('Inferred reader market segments', 'engagemuse-insights'); ?>"
    },
    "UI": {
        "ids": {
            "js_foundation": "engagemuse_taxonomy_table_foundation",
            "assetName": "engagemuse_dimension_asset",
            "preferred_wrap": "engagemuse-preferred-wrap",
            "preferred_input": "engagemuse-preferred",
            "parent_help": "engagemuse-parent-help"
        },
        "preferred_column": {
            "key": "engagemuse_preferred",
            "label": "<?php esc_html_e('Preferred', 'engagemuse-insights'); ?>",
            "data_attribute": "data-engagemuse-preferred",
            "save_error": "<?php esc_html_e(
                'The preferred setting could not be saved. Please try again.',
                'engagemuse-insights',
            ); ?>"
        },
        "preferred_field": {
            "name": "engagemuse_preferred",
            "marker": "engagemuse_preferred_present",
            "label": "<?php esc_html_e('Preferred descriptor', 'engagemuse-insights'); ?>",
            "help": "<?php esc_html_e(
                'Preferred descriptors can be offered to the AI as choices for this dimension, and can be the only ones shown in public output.',
                'engagemuse-insights',
            ); ?>"
        },
        "parent_field": {
            "add_help": "<?php esc_html_e(
                'Choose “New Dimension” to add a dimension, or choose a dimension to add a descriptor to it.',
                'engagemuse-insights',
            ); ?>",
            "dimension": "<?php esc_html_e(
                'This is a dimension. A dimension can’t be placed under another dimension.',
                'engagemuse-insights',
            ); ?>",
            "indeterminate": "<?php esc_html_e(
                'Indeterminate stays in its dimension and can’t be moved.',
                'engagemuse-insights',
            ); ?>"
        },
        "labels": {
            "add_dimension": "<?php esc_html_e('Add New Dimension', 'engagemuse-insights'); ?>",
            "add_descriptor": "<?php esc_html_e('Add New Descriptor', 'engagemuse-insights'); ?>"
        },
        "summary": {
            "descriptor_header": "<?php esc_html_e('Descriptor', 'engagemuse-insights'); ?>",
            "confidence_header": "<?php esc_html_e('Confidence', 'engagemuse-insights'); ?>",
            "proposed_screen_reader": "<?php esc_html_e('(proposed)', 'engagemuse-insights'); ?>",
            "proposed_legend": "<?php esc_html_e(
                '<em>Italics:</em> proposed descriptor, not on the preferred list.',
                'engagemuse-insights',
            ); ?>",
            "proposed_legend_marked": "<?php esc_html_e(
                '<em>*Italics:</em> proposed descriptor, not on the preferred list.',
                'engagemuse-insights',
            ); ?>"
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
$bushww_engagemuse_json = ob_get_contents();
ob_end_clean();
return $bushww_engagemuse_json;
