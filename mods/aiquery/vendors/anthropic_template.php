<?php

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

// The Anthropic Messages API request, for API version 2026-10-21 (the `anthropic-version` in
// LLMConfig's contract_headers), which rejects `temperature`, `top_p` and `top_k`. No
// `thinking`: every listed model thinks adaptively by default.
return [
    'model' => '',
    // required; thinking counts toward it. Also caps the cost of a runaway response.
    'max_tokens' => 16000,
    // the fixed rules (prompt_template.php `instructions`)
    'system' => '',
    // the data: dimensions and article
    'messages' => [
        [
            'role' => 'user',
            'content' => '',
        ],
    ],
    'output_config' => [
        // matches OpenAI's reasoning effort and Gemini's thinking level (M11 task 12); sent
        // explicitly, since the default differs by model
        'effort' => 'medium',
        'format' => [
            'type' => 'json_schema',
            'schema' => [],
        ],
    ],
];
