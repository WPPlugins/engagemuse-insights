<?php

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

// The OpenAI Responses API request, also sent by Free through the Fusio proxy, which
// overwrites only `model` and `max_output_tokens`. The proxy requires the response-format
// name `content_market_segments_evaluation` and the schema's `metadata` property.
return [
    'model' => '',
    // the fixed rules (prompt_template.php `instructions`)
    'instructions' => '',
    // chosen in M11 task 12 after testing: at `low`, most models stuck to the preferred
    // list; every listed model (GPT-5 or later) accepts `medium`. Free uses it too.
    'reasoning' => [
        'effort' => 'medium',
    ],
    // the data: dimensions and article
    'input' => [
        [
            'role' => 'user',
            'content' => '',
        ],
    ],
    'text' => [
        'format' => [
            'type' => 'json_schema',
            'name' => 'content_market_segments_evaluation',
            'schema' => [],
            'strict' => true,
        ],
    ],
];
