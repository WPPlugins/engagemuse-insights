<?php
namespace Bushww\EngageMuse\Mods\LLMConfig;

if (!defined('ABSPATH')) {
    exit();
}
// Exit if accessed directly

ob_start();
?>
{
    "PAGE_TITLE": "<?php esc_html_e('EngageMuse Insights - LLM Configuration', 'engagemuse-insights'); ?>",
    "MENU_TITLE": "<?php esc_html_e('LLM Config', 'engagemuse-insights'); ?>",
    "SLUG": "engagemuse_llmconfig",
    "CAPABILITIES": "manage_options",
    "DOM_ID": {
        "app": "llm-config-app"
    },
    "QUERY_URL_NAME": "engagemuse_options_url",
    "AJAX_ACTION": "engagemuse_manage_options",
    "PANEL_UI": {
        "saveNotice": {
            "true": "<?php esc_html_e('Configuration saved.', 'engagemuse-insights'); ?>",
            "false": "<?php esc_html_e(
                'Sorry, there was a glitch, and configuration was not saved. Please try again.',
                'engagemuse-insights',
            ); ?>"
        }
    },
    "AUTH_HEADER": {
        "Free": {
            "key": "Authorization",
            "value": "Bearer %s"
        },
        "Open AI": {
            "key": "Authorization",
            "value": "Bearer %s"
        },
        "Google": {
            "key": "X-goog-api-key",
            "value": "%s"
        }
    },
    "OPTIONS": {
        "vendor": {
            "slug": "engagemuse_vendor",
            "type": "string",
            "label": "Provider",
            "description": "<?php esc_html_e('LLM Provider', 'engagemuse-insights'); ?>",
            "sanitize_callback": "sanitize_textinput",
            "default": "Free",
            "ui": {
                "options": [
                    "Free",
                    "Open AI",
                    "Google"
                ],
                "description": {
                    "Free": "<?php esc_html_e(
                        '<p>This is a no-cost, limited option. Restrictions:</p><ol><li>Only a small number of requests per day are allowed.</li><li>Uses Open AI’s scaled-down gpt-5-nano LLM.</li><li>Limited to the first 500 words in each post.</li></ol>',
                        'engagemuse-insights',
                    ); ?>",
                    "Open AI": {
                        "html": "<?php esc_html_e(
                            'View models and pricing on <a>Open AI’s website</a>.',
                            'engagemuse-insights',
                        ); ?>",
                        "createElements": {
                            "a": {
                                "element": "a",
                                "props": {
                                    "href": "https://platform.openai.com/docs/pricing",
                                    "target": "_blank"
                                }
                            }
                        }
                    },
                    "Google": {
                        "html": "<?php esc_html_e(
                            'View pricing on Google’s <a>Gemini API page</a>.',
                            'engagemuse-insights',
                        ); ?>",
                        "createElements": {
                            "a": {
                                "element": "a",
                                "props": {
                                    "href": "https://ai.google.dev/gemini-api/docs/pricing",
                                    "target": "_blank"
                                }
                            }
                        }
                    }
                },
                "instructions": {
                    "Free": null,
                    "Open AI": null,
                    "Google": null
                },
                "components": {
                    "Free": "Free",
                    "Open AI": "OpenAi",
                    "Google": "Google"
                }
            },
            "constants": {
                "Free": {
                    "url": "https://api.busww.com/public/v1/ai/proxy-query"
                },
                "Open AI": {
                    "url": "https://api.openai.com/v1/responses"
                },
                "Google": {
                    "url": "https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent"
                }
            }
        },
        "model": {
            "slug": "engagemuse_model",
            "type": "string",
            "label": "Model",
            "description": {
                "Free": "<?php esc_html_e(
                    'This free option uses only the gpt-5-nano model.',
                    'engagemuse-insights',
                ); ?>",
                "Open AI": "<?php esc_html_e(
                    'Choice of model for all analysis requests.',
                    'engagemuse-insights',
                ); ?>",
                "Google": "<?php esc_html_e(
                    'Choice of model for all analysis requests.',
                    'engagemuse-insights',
                ); ?>"
            },
            "sanitize_callback": "sanitize_textinput",
            "default": "gpt-5-nano",
            "ui": {
                "options": {
                    "Free": [
                        "gpt-5-nano"
                    ],
                    "Open AI": [
                        "gpt-5",
                        "gpt-5-mini",
                        "gpt-5-nano",
                        "gpt-5-pro",
                        "gpt-4.1",
                        "gpt-4.1-mini",
                        "gpt-4.1-nano",
                        "gpt-4o",
                        "gpt-4o-2024-05-13",
                        "gpt-4o-mini"
                    ],
                    "Google": [
                        "gemini-2.5-flash",
                        "gemini-2.5-flash-lite",
                        "gemini-2.5-pro",
                        "gemini-2.0-flash",
                        "gemini-2.0-flash-lite"
                    ]
                }
            }
        }
    }
}
<?php
$EngageMuseInsightsJSON = ob_get_contents();
ob_end_clean();
return $EngageMuseInsightsJSON;

