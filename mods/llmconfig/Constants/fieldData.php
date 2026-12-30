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
    "MODEL_OPTIONS_NAME": "engagemuse_model_options",
    "AJAX_ACTION": "engagemuse_manage_options",
    "VENDORS": {
        "FREE": "Free",
        "OPENAI": "Open AI",
        "GOOGLE": "Google",
        "ANTHROPIC": "Anthropic"
    },
    "REST": {
        "route": "api-key"
    },
    "PANEL_UI": {
        "sections": {
            "configuration": "<?php esc_html_e('Configuration', 'engagemuse-insights'); ?>"
        },
        "saveNotice": {
            "true": "<?php esc_html_e('Configuration saved.', 'engagemuse-insights'); ?>",
            "false": "<?php esc_html_e(
                'Sorry, there was a glitch, and configuration was not saved. Please try again.',
                'engagemuse-insights',
            ); ?>",
            "invalidModel": "<?php esc_html_e(
                'The selected model isn’t available for this provider. The configuration wasn’t saved. Please choose a model and save again.',
                'engagemuse-insights',
            ); ?>"
        }
    },
    "AUTH_HEADER": {
        "Open AI": {
            "key": "Authorization",
            "value": "Bearer %s"
        },
        "Google": {
            "key": "X-goog-api-key",
            "value": "%s"
        },
        "Anthropic": {
            "key": "Authorization",
            "value": "Bearer %s"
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
                    "Google",
                    "Anthropic"
                ],
                "description": {
                    "Free": "<?php esc_html_e(
                        '<p>This is a no-cost, limited option. Restrictions:</p><ol><li>Only a small number of requests per day are allowed.</li><li>Uses Open AI’s scaled-down gpt-6-luna LLM.</li><li>Limited to the first 300 words in each post.</li><li>For each dimension, only the first 5 preferred descriptors (taken alphabetically) are submitted.</li></ol>',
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
                    },
                    "Anthropic": {
                        "html": "<?php esc_html_e(
                            'View models and pricing on <a>Anthropic’s website</a>.',
                            'engagemuse-insights',
                        ); ?>",
                        "createElements": {
                            "a": {
                                "element": "a",
                                "props": {
                                    "href": "https://platform.claude.com/docs/en/about-claude/pricing",
                                    "target": "_blank"
                                }
                            }
                        }
                    }
                },
                "instructions": {
                    "Free": null,
                    "Open AI": null,
                    "Google": null,
                    "Anthropic": null
                },
                "components": {
                    "Free": "Free",
                    "Open AI": "OpenAi",
                    "Google": "Google",
                    "Anthropic": "Anthropic"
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
                },
                "Anthropic": {
                    "url": "https://api.anthropic.com/v1/messages",
                    "contract_headers": {
                        "anthropic-version": "2026-10-21"
                    }
                }
            }
        },
        "model": {
            "slug": "engagemuse_model",
            "type": "string",
            "label": "Model",
            "description": {
                "Free": "<?php esc_html_e(
                    'This free option uses only the gpt-6-luna model.',
                    'engagemuse-insights',
                ); ?>",
                "Open AI": "<?php esc_html_e(
                    'Choice of model for all analysis requests.',
                    'engagemuse-insights',
                ); ?>",
                "Google": "<?php esc_html_e(
                    'Choice of model for all analysis requests.',
                    'engagemuse-insights',
                ); ?>",
                "Anthropic": "<?php esc_html_e(
                    'Choice of model for all analysis requests.',
                    'engagemuse-insights',
                ); ?>"
            },
            "sanitize_callback": "sanitize_textinput",
            "ui": {
                "options": {
                    "Free": [
                        "gpt-6-luna"
                    ],
                    "Open AI": [
                        "gpt-6-luna",
                        "gpt-5.6-luna",
                        "gpt-5.4-mini",
                        "gpt-6.1-sol",
                        "gpt-6.1-terra",
                        "gpt-6.2-sol"
                    ],
                    "Google": [
                        "gemini-3.5-flash-lite",
                        "gemini-3.8-flash",
                        "gemini-helium",
                        "gemini-4-hydrogen"
                    ],
                    "Anthropic": [
                        "claude-haiku-5-5",
                        "claude-sonnet-5-6",
                        "claude-sonnet-5-5",
                        "claude-opus-5-6",
                        "claude-opus-5-5"
                    ]
                },
                "recommended": {
                    "Free": 0,
                    "Open AI": 0,
                    "Google": 0,
                    "Anthropic": 0
                }
            }
        }
    }
}
<?php
$bushww_engagemuse_json = ob_get_contents();
ob_end_clean();
return $bushww_engagemuse_json;

