<?php

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

return [
    'prompt' => [
        'Instructions' =>
            'The input segment dimensions are: %s. Following is the input content article, titled `%s`. ',

        'Input' => '%s',
    ],
    'request' => [
        'model' => 'gpt-5-mini',
        'instructions' => 'You are a market segmentation expert. We want to profile the ideal reader of the user’s input content article, and use descriptors to taxonomize the article.
                    You will evaluate based on the user’s input segment dimensions. For each of the dimensions, provide one to eight meaningful descriptors (short labels).
                    As much as possible, use universally-acknowledged descriptors, as we intend to group by common descriptors. 
                    Do not combined descriptor variants. If you must use a slash (virgule) to combine terms, then split each term into a separate descriptor.
                    Use your knowledge of these segments, and the tone of the article, to infer information where it is not directly referenced in the text.
                    If any of these descriptors cannot be determined, then only provide the descriptor `indeterminate`.
                    Do not provide descriptors if they are not supported by the text, tone, or your knowledge of these segments.
                    Do not infer values from stereotypes about race, religion, age, gender, or sexual orientation.
                    For each descriptor, provide a confidence score between 0 and 1, that indicates your confidence in your choice for the descriptor.
                    Also provide explanations for why you chose these descriptors. ',
        'input' => [],
        'text' => [
            'format' => [
                'type' => 'json_schema',
                'name' => 'content_market_segments_evaluation',
                'schema' => [
                    'type' => 'object',
                    'properties' => [
                        'metadata' => [
                            'type' => 'string',
                            'description' => 'Explanations of why the descriptors were chosen',
                        ],
                    ],
                    'required' => ['metadata'],
                    'additionalProperties' => false,
                ],
                'strict' => true,
            ],
        ],
    ],
];
