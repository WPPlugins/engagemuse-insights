<?php
namespace Bushww\EngageMuse\Mods\Settings;
if (!defined('ABSPATH')) {
    exit();
}
// Exit if accessed directly

ob_start();
?>
{
    "PAGE_TITLE": "<?php esc_html_e('EngageMuse Insights - Settings', 'engagemuse-insights'); ?>",
    "MENU_TITLE": "<?php esc_html_e('Settings', 'engagemuse-insights'); ?>",
    "SLUG": "engagemuse_settings",
    "CAPABILITIES": "manage_options",
    "PARENT": "options-general.php",
    "NONCENAME": "bwwnoncbd5jVaH5xiklk4uX",
    "OPTIONS": {
        "dimensions": {
            "slug": "engagemuse_criteria",
            "type": "array",
            "label": "<?php esc_html_e('Audience Dimensions', 'engagemuse-insights'); ?>",
            "description": "<?php esc_html_e(
                'Choose the dimensions you want EngageMuse Insights to analyze for each post. The AI will infer descriptors for each selected dimension from the content, or mark it as “indeterminate” when it can’t reliably decide.',
                'engagemuse-insights',
            ); ?>",
            "sanitize_callback": "sanitize_criteria",
            "default": [
                "<?php esc_html_e('Emotional State', 'engagemuse-insights'); ?>",
                "<?php esc_html_e('Core Values & Beliefs', 'engagemuse-insights'); ?>",
                "<?php esc_html_e('Decision-Making Style', 'engagemuse-insights'); ?>"
            ],
            "show_in_rest": {
                "name": "engagemuse_criteria",
                "schema": {
                    "type": "array",
                    "items": {
                        "type": "string"
                    }
                }
            },
            "ui": {
                "limit": 8,
                "placeholder": "<?php esc_html_e(
                    'Select a suggestion, or create your own',
                    'engagemuse-insights',
                ); ?>",
                "suggestions": [
                    { "label": "<?php esc_html_e('Emotional State', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'The reader’s likely current feelings toward the topic',
    'engagemuse-insights',
); ?>" },
                    { "label": "<?php esc_html_e('Core Values & Beliefs', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'Values the message taps, e.g. fairness, autonomy, security, novelty',
    'engagemuse-insights',
); ?>" },
                    { "label": "<?php esc_html_e('Decision-Making Style', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'How this reader tends to decide, e.g. analytical, heuristic, consensus',
    'engagemuse-insights',
); ?>" },
                    { "label": "<?php esc_html_e(
                        'Digital Literacy or Comfort Level',
                        'engagemuse-insights',
                    ); ?>", 
"tooltip": "<?php esc_html_e(
    'Familiarity with jargon, tools, and step-by-step complexity',
    'engagemuse-insights',
); ?>" },
                    { "label": "<?php esc_html_e('Generational Grouping', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'Likely age cohort suggested by cultural references or context',
    'engagemuse-insights',
); ?>" },
                    { "label": "<?php esc_html_e('Socioeconomic Class', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'Economic bracket referenced or strongly implied within the content',
    'engagemuse-insights',
); ?>" },
                    { "label": "<?php esc_html_e('Education Level', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'Highest education level referenced or clearly suggested by the text',
    'engagemuse-insights',
); ?>" },
                    { "label": "<?php esc_html_e('Geographic Region', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'Region or locale indicated by places, norms, or examples',
    'engagemuse-insights',
); ?>" },
                    { "label": "<?php esc_html_e('Lifestyle Orientation', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'Day-to-day priorities reflected, e.g. wellness, convenience, adventure, or community',
    'engagemuse-insights',
); ?>" },
                    { "label": "<?php esc_html_e(
                        'Political or Ideological Lean',
                        'engagemuse-insights',
                    ); ?>", 
"tooltip": "<?php esc_html_e(
    'Political orientation directly conveyed by language, sources, or framing',
    'engagemuse-insights',
); ?>" },
                    { "label": "<?php esc_html_e('Urbanicity', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'Setting affinity indicated: urban, suburban, exurban, or rural',
    'engagemuse-insights',
); ?>" },
                    { "label": "<?php esc_html_e('Intent Stage', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e('Where this reader is in their journey', 'engagemuse-insights'); ?>" },
                    { "label": "<?php esc_html_e('Domain Familiarity', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'The reader’s knowledge of the subject area, e.g. newcomer, informed, practitioner, enthusiast.',
    'engagemuse-insights',
); ?>" },
                    { "label": "<?php esc_html_e('Problem Awareness Level', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'How clearly the the user recognizes the stated issue or issues',
    'engagemuse-insights',
); ?>" },
                    { "label": "<?php esc_html_e('Complexity Tolerance', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'How much detail, jargon, and nuance the reader is comfortable handling',
    'engagemuse-insights',
); ?>" },
                    { "label": "<?php esc_html_e('Motivation Orientation', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'What primarily drives the reader, e.g. security, improvement, achievement, or belonging',
    'engagemuse-insights',
); ?>" },
                    { "label": "<?php esc_html_e('Value Mindset', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'How the reader defines “value”, e.g. budget-savvy, ROI-focused, premium/quality, or total-cost minded',
    'engagemuse-insights',
); ?>" },
                    { "label": "<?php esc_html_e('Novelty Appetite', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e('The reader’s openness to new ideas or methods', 'engagemuse-insights'); ?>" },
                    { "label": "<?php esc_html_e('Self-Direction Preference', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'How hands-on the reader prefers to be, e.g. DIY, guided/coach-me, or done-for-you',
    'engagemuse-insights',
); ?>" },
                    { "label": "<?php esc_html_e('Risk Posture', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'The reader’s comfort with uncertainty and trade-offs',
    'engagemuse-insights',
); ?>" },
                    { "label": "<?php esc_html_e('Temporal Orientation', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'The time horizon the reader optimizes for, e.g. immediate, near-term, or long-term',
    'engagemuse-insights',
); ?>" },
                    { "label": "<?php esc_html_e('Trust Heuristics', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'The kinds of proof that persuade the reader most',
    'engagemuse-insights',
); ?>" }
                ],
                "undefined_tooltip": "\u00A0",
                "filter": "[^\\w \\.\\&\\,\\-;s]"
            }
        },
        "wordlimit": {
            "slug": "engagemuse_wordlimit",
            "type": "integer",
            "label": "<?php esc_html_e('Limit Content Evaluation', 'engagemuse-insights'); ?>",
            "description": "<?php esc_html_e(
                'When sending content for AI analysis, you can limit the word count to reduce tokens. Toggle on to submit the entire post instead.',
                'engagemuse-insights',
            ); ?>",
            "sanitize_callback": "sanitize_wordlimit",
            "default": 0,
            "show_in_rest": {
                "schema": {
                    "type": "integer"
                }
            },
            "ui": {
                "max": 1000,
                "min": 100,
                "step": 50,
                "falsyDescription": "<?php esc_html_e(
                    'Analyze full content (higher token use)',
                    'engagemuse-insights',
                ); ?>",
                "style": "falsyToggle",
                "toggleLabel": {
                    "truthy": "<?php 
                    /* translators: 1: numeric word count */
                    esc_html_e('Analyze the first %s words only', 'engagemuse-insights'); ?>",
                    "falsy": "<?php esc_html_e('Analyze entire content', 'engagemuse-insights'); ?>"
                }
            }
        },
        "show_schema": {
            "slug": "engagemuse_show_schema",
            "type": "boolean",
            "label": "<?php esc_html_e(
                'Show schema.org structured data in blog posts.',
                'engagemuse-insights',
            ); ?>",
            "description": "<?php esc_html_e(
                'Output schema.org structured data as JSON-LD in the HTML <head> of each blog post.',
                'engagemuse-insights',
            ); ?>",
            "sanitize_callback": "sanitize_string_boolean",
            "default": "true",
            "show_in_rest": {
                "schema": {
                    "type": "string"
                }
            }
        },
        "show_json": {
            "slug": "engagemuse_show_json",
            "type": "boolean",
            "label": "<?php esc_html_e('Show profiling results as JSON', 'engagemuse-insights'); ?>",
            "description": "<?php esc_html_e(
                'Add a JSON object named `emiInferredReaderSegments` to the HTML <head> of each blog post with the profiling results.',
                'engagemuse-insights',
            ); ?>",
            "sanitize_callback": "sanitize_string_boolean",
            "default": "false",
            "show_in_rest": {
                "schema": {
                    "type": "string"
                }
            }
        }

    },
    "STATUS": {
        "save": {
            "success": "<?php esc_html_e('Settings saved successfully.', 'engagemuse-insights'); ?>",
            "pending": "<?php esc_html_e('Saving…', 'engagemuse-insights'); ?>",
            "error": "<?php esc_html_e(
                'Sorry, there was an error, and settings were not saved. Please try again.',
                'engagemuse-insights',
            ); ?>"
        }
    },
    "REST": {
        "namespace": "engagemuse-insights",
        "version": "v1",
        "route": "settings"
    }
}
<?php
$EngageMuseInsightsJSON = ob_get_contents();
ob_end_clean();
return $EngageMuseInsightsJSON;

