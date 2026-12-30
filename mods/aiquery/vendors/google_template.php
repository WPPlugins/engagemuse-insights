<?php

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

return [
    // the fixed rules (prompt_template.php `instructions`); no model here: it's in the URL
    'systemInstruction' => [
        'parts' => [
            [
                'text' => '',
            ],
        ],
    ],
    // the data: dimensions and article
    'contents' => [
        [
            'parts' => [
                [
                    'text' => '',
                ],
            ],
        ],
    ],
    'generationConfig' => [
        'responseMimeType' => 'application/json',
        'responseJsonSchema' => [],
        // Gemini 3 and later; every listed model accepts `medium`. Chosen in M11 task 12 to
        // match OpenAI's reasoning effort, which testing showed works better than `low`.
        'thinkingConfig' => [
            'thinkingLevel' => 'medium',
        ],
    ],
];
