<?php
namespace Bushww\EngageMuse\Mods\Aiquery;

if (!defined('ABSPATH')) {
    exit();
}
// Exit if accessed directly

ob_start();
?>
{
    "AJAX_ACTION": "engagemuse_perform_aiquery",
    "CAPABILITY": "edit_posts",
    "PARAMETERS": {
        "post_id": "post_id",
        "post_content": "post_content",
        "post_title": "post_title",
        "source": "source"
    },
    "QUERY_URL_NAME": "engagemuse_aiquery_url",
    "NONCE_CONTAINER": "engagemuse_aiquery_nonce",
    "PUBLIC_FLAG": "public",
    "RAW_EXCHANGE": {
        "key": "_engagemuse_raw_exchange",
        "fields": {
            "mode": "mode",
            "saved_at": "saved_at",
            "vendor": "vendor",
            "http_code": "http_code",
            "request": "request",
            "response": "response"
        },
        "modes": {
            "dev": "dev",
            "mock": "mock"
        }
    },
    "LOG": {
        "key": "llm_request",
        "object_type": "post",
        "meta_refs": {
            "meta_ref_1": "model",
            "meta_ref_2": "vendor",
            "meta_ref_3": "source"
        },
        "FIELDS": {
            "model": "model",
            "vendor": "vendor",
            "source": "source",
            "model_sent": "model_sent",
            "status": "status",
            "http_code": "http_code",
            "duration_ms": "duration_ms",
            "input_tokens": "input_tokens",
            "output_tokens": "output_tokens",
            "cached_input_tokens": "cached_input_tokens",
            "reasoning_tokens": "reasoning_tokens",
            "words_sent": "words_sent",
            "dimensions": "dimensions"
        },
        "SOURCES": {
            "editor": "editor",
            "batch": "batch",
            "dev": "dev"
        },
        "STATUSES": {
            "completed": "completed",
            "max_tokens": "max_tokens",
            "refusal": "refusal",
            "format_error": "format_error",
            "http_error": "http_error",
            "timeout": "timeout"
        }
    },
    "ERRORS": {
        "unauthorized": "<?php esc_html_e('Unauthorized', 'engagemuse-insights'); ?>",
        "forbidden": "<?php esc_html_e('Forbidden', 'engagemuse-insights'); ?>",
        "no_dimensions": "<?php esc_html_e(
            'No audience dimensions are selected. Choose at least one in Settings.',
            'engagemuse-insights',
        ); ?>",
        "post_not_found": "<?php
        /* translators: 1: numeric post ID */
        esc_html_e('Post with ID %s was not found.', 'engagemuse-insights'); ?>",
        "unknown_post": "<?php
        /* translators: 1: numeric post ID */
        esc_html_e('Unknown post %s', 'engagemuse-insights'); ?>",
        "missing_post_data": "<?php esc_html_e('Missing post data', 'engagemuse-insights'); ?>",
        "submission_error": "<?php esc_html_e('Unknown submission error', 'engagemuse-insights'); ?>",
        "free_limit": "<?php esc_html_e(
            'You have reached the limits of the Free option. Please wait until tomorrow to submit more requests.',
            'engagemuse-insights',
        ); ?>",
        "throttled": "<?php esc_html_e(
            'Requests from LLM have been throttled. Please try again later.',
            'engagemuse-insights',
        ); ?>",
        "vendor_error": "<?php
        /* translators: 1: the error message from the AI service */
        esc_html_e('Error from LLM: %s', 'engagemuse-insights'); ?>",
        "busy": "<?php esc_html_e(
            'The AI service is busy. Please try again in a few minutes, or choose another model.',
            'engagemuse-insights',
        ); ?>",
        "submit_failed": "<?php esc_html_e(
            'There was an error submitting to the LLM.',
            'engagemuse-insights',
        ); ?>",
        "incomplete": "<?php
        /* translators: 1: the reason code given by the AI service */
        esc_html_e('Incomplete response: %s', 'engagemuse-insights'); ?>",
        "unknown_reason": "<?php esc_html_e('unsure why', 'engagemuse-insights'); ?>",
        "format_error": "<?php esc_html_e('Response format error', 'engagemuse-insights'); ?>",
        "terms_not_updated": "<?php esc_html_e('Error updating terms', 'engagemuse-insights'); ?>",
        "output_limit": "<?php esc_html_e(
            'Output token limit exceeded. Try reducing the LLM submission word limit, or choose another model.',
            'engagemuse-insights',
        ); ?>",
        "prompt_blocked": "<?php
        /* translators: 1: the reason code given by the AI service, e.g. SAFETY */
        esc_html_e(
            'The AI service blocked this request (%s). Try editing the post, or choose another model.',
            'engagemuse-insights',
        ); ?>",
        "response_stopped": "<?php
        /* translators: 1: the reason code given by the AI service, e.g. SAFETY */
        esc_html_e(
            'The AI service stopped its response early (%s). Try again, or choose another model.',
            'engagemuse-insights',
        ); ?>",
        "refused": "<?php
        /* translators: 1: the AI model’s own explanation for declining */
        esc_html_e('The AI declined to analyze this post: %s', 'engagemuse-insights'); ?>",
        "declined": "<?php esc_html_e(
            'The AI declined to analyze this post. Try editing the post, or choose another model.',
            'engagemuse-insights',
        ); ?>"
    },
    "MOCK": {
        "data_file": "Constants/mockData.json",
        "notice": "<?php esc_html_e(
            'EngageMuse mock mode is on: analyses are simulated, and no AI service is called.',
            'engagemuse-insights',
        ); ?>",
        "metadata": "This is a mock placeholder explanation for post %d.",
        "placeholders": ["Mock descriptor A", "Mock descriptor B", "Mock descriptor C"],
        "indeterminate_odds": 4,
        "picks": 2,
        "delay_seconds": 1
    }
}
<?php
$bushww_engagemuse_json = ob_get_contents();
ob_end_clean();
return $bushww_engagemuse_json;
