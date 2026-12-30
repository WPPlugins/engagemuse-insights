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
    "DIMENSIONS": {
        "slug": "engagemuse_dimensions",
        "available_slug": "engagemuse_available_dimensions",
        "legacy_slug": "engagemuse_criteria",
        "type": "array",
        "label": "<?php esc_html_e('Audience Dimensions', 'engagemuse-insights'); ?>",
        "description": "<?php esc_html_e(
            'Choose the dimensions you want EngageMuse Insights to analyze for each post. The AI will infer descriptors for each selected dimension from the content, or mark it as “indeterminate” when it can’t reliably decide.',
            'engagemuse-insights',
        ); ?>",
        "default": [
            "<?php esc_html_e('Domain Familiarity', 'engagemuse-insights'); ?>",
            "<?php esc_html_e('Motivation Orientation', 'engagemuse-insights'); ?>",
            "<?php esc_html_e('Decision-Making Style', 'engagemuse-insights'); ?>"
        ],
        "ui": {
            "limit": 8,
            "placeholder": "<?php esc_html_e(
                'Select a suggestion, or create your own',
                'engagemuse-insights',
            ); ?>",
            "suggestions": [
                { "label": "<?php esc_html_e('Core Values & Beliefs', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'Values the message taps, e.g. fairness, autonomy, security, novelty',
    'engagemuse-insights',
); ?>" },
                { "label": "<?php esc_html_e('Decision-Making Style', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'How this reader tends to decide, e.g. analytical, impulsive, or consensus-seeking',
    'engagemuse-insights',
); ?>",
"descriptors": [
    "<?php esc_html_e('analytical', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('intuitive', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('emotion-driven', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('experience-based', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('rule of thumb', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('consultative', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('consensus-seeking', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('trial-and-error', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('habitual', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('impulsive', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('cost-driven', 'engagemuse-insights'); ?>"
] },
                { "label": "<?php esc_html_e(
                    'Digital Literacy or Comfort Level',
                    'engagemuse-insights',
                ); ?>", 
"tooltip": "<?php esc_html_e(
    'Familiarity with jargon, tools, and step-by-step complexity',
    'engagemuse-insights',
); ?>",
"descriptors": [
    "<?php esc_html_e('needs assistance', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('basic', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('self-sufficient', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('advanced', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('power user', 'engagemuse-insights'); ?>"
] },
                { "label": "<?php esc_html_e('Generational Grouping', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'Likely age cohort suggested by cultural references or context',
    'engagemuse-insights',
); ?>",
"descriptors": [
    "<?php esc_html_e('greatest generation', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('silent generation', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('baby boomers', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('generation x', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('millennials', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('generation z', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('generation alpha', 'engagemuse-insights'); ?>"
] },
                { "label": "<?php esc_html_e('Socioeconomic Class', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'Economic bracket referenced or strongly implied within the content',
    'engagemuse-insights',
); ?>",
"descriptors": [
    "<?php esc_html_e('economically disadvantaged', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('working class', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('lower middle class', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('middle class', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('upper middle class', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('upper class', 'engagemuse-insights'); ?>"
] },
                { "label": "<?php esc_html_e('Education Level', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'Highest education level referenced or clearly suggested by the text',
    'engagemuse-insights',
); ?>",
"descriptors": [
    "<?php esc_html_e('less than high school', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('high school diploma', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('some college', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('trade certificate', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('associate degree', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('bachelor’s degree', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('master’s degree', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('professional degree', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('doctoral degree', 'engagemuse-insights'); ?>"
] },
                { "label": "<?php esc_html_e('Geographic Region', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'Region or locale indicated by places, norms, or examples',
    'engagemuse-insights',
); ?>" },
                { "label": "<?php esc_html_e('Lifestyle Orientation', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'Day-to-day priorities reflected, e.g. wellness, convenience, adventure, or community',
    'engagemuse-insights',
); ?>",
"descriptors": [
    "<?php esc_html_e('family-centered', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('career-focused', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('community-oriented', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('home-centered', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('socially active', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('wellness-focused', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('fitness-focused', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('outdoors-oriented', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('travel-oriented', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('arts-oriented', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('learning-oriented', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('spiritually oriented', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('sustainability-focused', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('minimalist', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('luxury-oriented', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('technology-focused', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('convenience-oriented', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('adventure-seeking', 'engagemuse-insights'); ?>"
] },
                { "label": "<?php esc_html_e('Political or Ideological Lean', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'Political orientation directly conveyed by language, sources, or framing',
    'engagemuse-insights',
); ?>",
"descriptors": [
    "<?php esc_html_e('left-wing', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('center-left', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('centrist', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('center-right', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('right-wing', 'engagemuse-insights'); ?>"
] },
                { "label": "<?php esc_html_e('Urbanicity', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'Setting affinity indicated: urban, suburban, exurban, or rural',
    'engagemuse-insights',
); ?>",
"descriptors": [
    "<?php esc_html_e('urban', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('suburban', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('exurban', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('small town', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('rural', 'engagemuse-insights'); ?>"
] },
                { "label": "<?php esc_html_e('Intent Stage', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e('Where this reader is in their journey', 'engagemuse-insights'); ?>",
"descriptors": [
    "<?php esc_html_e('need discovery', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('solution research', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('comparison', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('decision validation', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('trial', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('purchase or sign-up', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('onboarding', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('ongoing use', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('troubleshooting', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('renewal', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('upgrade', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('switching', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('advocacy', 'engagemuse-insights'); ?>"
] },
                { "label": "<?php esc_html_e('Domain Familiarity', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'The reader’s knowledge of the subject area, e.g. beginner, intermediate, or expert',
    'engagemuse-insights',
); ?>",
"descriptors": [
    "<?php esc_html_e('unfamiliar', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('beginner', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('intermediate', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('advanced', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('expert', 'engagemuse-insights'); ?>"
] },
                { "label": "<?php esc_html_e('Product Awareness Level', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'The reader’s familiarity with the product or brand',
    'engagemuse-insights',
); ?>",
"descriptors": [
    "<?php esc_html_e('unaware', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('recognizes name', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('understands purpose', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('knows features', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('knows alternatives', 'engagemuse-insights'); ?>"
] },
                { "label": "<?php esc_html_e('Problem Awareness Level', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'How clearly the reader recognizes the stated issue or issues',
    'engagemuse-insights',
); ?>",
"descriptors": [
    "<?php esc_html_e('unaware', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('notices symptoms', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('recognizes the problem', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('understands causes', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('seeking solutions', 'engagemuse-insights'); ?>"
] },
                { "label": "<?php esc_html_e('Complexity Tolerance', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'How much detail, jargon, and nuance the reader is comfortable handling',
    'engagemuse-insights',
); ?>",
"descriptors": [
    "<?php esc_html_e('prefers simplicity', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('moderate detail', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('in-depth', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('highly technical', 'engagemuse-insights'); ?>"
] },
                { "label": "<?php esc_html_e('Motivation Orientation', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'What primarily drives the reader, e.g. security, improvement, achievement, or belonging',
    'engagemuse-insights',
); ?>",
"descriptors": [
    "<?php esc_html_e('achievement', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('loss avoidance', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('relief', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('security', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('independence', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('mastery', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('curiosity', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('recognition', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('belonging', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('care for others', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('duty', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('enjoyment', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('social impact', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('self-improvement', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('problem-solving', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('staying informed', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('saving money', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('financial gain', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('wellbeing', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('creative expression', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('legacy', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('simplicity', 'engagemuse-insights'); ?>"
] },
                { "label": "<?php esc_html_e('Value Mindset', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'How the reader defines “value”, e.g. lowest price, value for money, or premium quality',
    'engagemuse-insights',
); ?>",
"descriptors": [
    "<?php esc_html_e('lowest price', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('lowest total cost', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('value for money', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('return on investment', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('premium quality', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('performance', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('durability', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('time savings', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('convenience', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('personalization', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('prestige', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('ethical sourcing', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('service and support', 'engagemuse-insights'); ?>"
] },
                { "label": "<?php esc_html_e('Novelty Appetite', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e('The reader’s openness to new ideas or methods', 'engagemuse-insights'); ?>",
"descriptors": [
    "<?php esc_html_e('prefers the familiar', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('cautiously open', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('open to novelty', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('seeks novelty', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('early adopter', 'engagemuse-insights'); ?>"
] },
                { "label": "<?php esc_html_e('Self-Direction Preference', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'How hands-on the reader prefers to be, e.g. self-directed, guided, or done-for-you',
    'engagemuse-insights',
); ?>",
"descriptors": [
    "<?php esc_html_e('self-directed', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('self-directed with support', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('guided', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('collaborative', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('done-for-you', 'engagemuse-insights'); ?>"
] },
                { "label": "<?php esc_html_e('Risk Posture', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'The reader’s comfort with uncertainty and trade-offs',
    'engagemuse-insights',
); ?>",
"descriptors": [
    "<?php esc_html_e('risk-averse', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('cautious', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('risk-neutral', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('risk-tolerant', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('risk-seeking', 'engagemuse-insights'); ?>"
] },
                { "label": "<?php esc_html_e('Temporal Orientation', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'The time horizon the reader optimizes for, e.g. present-focused, near-term, or long-term',
    'engagemuse-insights',
); ?>",
"descriptors": [
    "<?php esc_html_e('past-focused', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('present-focused', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('near-term', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('long-term', 'engagemuse-insights'); ?>"
] },
                { "label": "<?php esc_html_e('Trust Heuristics', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'The kinds of proof that persuade the reader most',
    'engagemuse-insights',
); ?>",
"descriptors": [
    "<?php esc_html_e('expert endorsement', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('professional credentials', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('institutional authority', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('peer recommendations', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('customer reviews', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('popularity', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('brand familiarity', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('track record', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('case studies', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('scientific evidence', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('independent testing', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('firsthand experience', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('product demonstration', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('transparency', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('shared values', 'engagemuse-insights'); ?>",
    "<?php esc_html_e('guarantees', 'engagemuse-insights'); ?>"
] },
                { "label": "<?php esc_html_e('Emotional State', 'engagemuse-insights'); ?>", 
"tooltip": "<?php esc_html_e(
    'The reader’s likely current feelings toward the topic',
    'engagemuse-insights',
); ?>" }
            ],
            "edit_dimension": "<?php
            /* translators: %s: the audience dimension's name */
            esc_html_e('Edit “%s” (opens in a new tab)', 'engagemuse-insights'); ?>",
            "terms_link": "<?php esc_html_e(
                'Edit names and preferences in the <link>Audience Dimensions</link> screen.',
                'engagemuse-insights',
            ); ?>",
            "filter": "[^\\w \\.\\&\\,\\-;s]"
        },
        "controls": {
            "summary_separator": " \u00B7 ",
            "summary_default": "<?php esc_html_e(
                'No preferred descriptors or filters',
                'engagemuse-insights',
            ); ?>",
            "no_preferred_hint": "<?php esc_html_e(
                'These options have no effect until the dimension has preferred descriptors.',
                'engagemuse-insights',
            ); ?>",
            "preferred": {
                "label": "<?php esc_html_e('Preferred descriptors', 'engagemuse-insights'); ?>",
                "summary": "<?php esc_html_e('Preferred', 'engagemuse-insights'); ?>",
                "help": "<?php esc_html_e(
                    'Existing descriptors are suggested as you type. Removing one marks it as proposed; it isn’t deleted. “Indeterminate” is always allowed and isn’t listed here.',
                    'engagemuse-insights',
                ); ?>",
                "add_suggested": "<?php esc_html_e('Add suggested descriptors', 'engagemuse-insights'); ?>",
                "suggested_added": "<?php esc_html_e('Added. Save Options to keep them.', 'engagemuse-insights'); ?>",
                "suggested_present": "<?php esc_html_e('All suggestions are already in the list.', 'engagemuse-insights'); ?>",
                "indeterminate_refused": "<?php esc_html_e(
                    '“Indeterminate” is always available to the AI when it can’t decide, so it can’t be a preferred descriptor.',
                    'engagemuse-insights',
                ); ?>"
            },
            "submit_preferred_only": {
                "label": "<?php esc_html_e(
                    'Ask the AI to choose from preferred descriptors when one fits',
                    'engagemuse-insights',
                ); ?>",
                "summary": "<?php esc_html_e('Submit preferred only', 'engagemuse-insights'); ?>"
            },
            "display_preferred_only": {
                "label": "<?php esc_html_e(
                    'Show only preferred descriptors in public output (JSON-LD/JSON)',
                    'engagemuse-insights',
                ); ?>",
                "summary": "<?php esc_html_e('Display preferred only', 'engagemuse-insights'); ?>"
            },
            "confidence_threshold": {
                "label": "<?php esc_html_e('Confidence Display Threshold', 'engagemuse-insights'); ?>",
                "summary": "<?php esc_html_e('Threshold', 'engagemuse-insights'); ?>",
                "help": "<?php esc_html_e(
                    'Descriptors with a lower confidence score are left out of public output; 0 shows everything. LLM confidence is a rough estimate and varies by model.',
                    'engagemuse-insights',
                ); ?>",
                "min": 0,
                "max": 1,
                "step": 0.1
            }
        }
    },
    "OPTIONS": {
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
    "BUTTONS": {
        "save": "<?php esc_html_e('Save Options', 'engagemuse-insights'); ?>",
        "reset": "<?php esc_html_e('Reset', 'engagemuse-insights'); ?>"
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
    "ERRORS": {
        "invalid_nonce": "<?php esc_html_e(
            'Could not confirm request validity. Reload the page and try again.',
            'engagemuse-insights',
        ); ?>",
        "dimensions_required": "<?php esc_html_e(
            'Choose at least one audience dimension. Settings were not saved.',
            'engagemuse-insights',
        ); ?>",
        "dimensions_limit": "<?php esc_html_e(
            'Too many audience dimensions were submitted. Settings were not saved.',
            'engagemuse-insights',
        ); ?>",
        "option_save_failed": "<?php esc_html_e(
            'A setting could not be saved. Please try again.',
            'engagemuse-insights',
        ); ?>",
        "dimensions_save_failed": "<?php esc_html_e(
            'Some audience dimensions or preferred descriptors could not be saved. Please try again.',
            'engagemuse-insights',
        ); ?>"
    },
    "REST": {
        "namespace": "engagemuse-insights",
        "version": "v1",
        "route": "settings"
    }
}
<?php
$bushww_engagemuse_json = ob_get_contents();
ob_end_clean();
return $bushww_engagemuse_json;

