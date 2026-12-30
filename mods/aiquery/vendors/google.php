<?php
namespace Bushww\EngageMuse\Mods\Aiquery\Vendors;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

/**
 * Google's Gemini API (generateContent). The model is in the URL, not the request body.
 */
class Google extends VendorAbstract
{
    // finish reasons for content the model or its filters wouldn't produce
    const REFUSAL_FINISH_REASONS = [
        'SAFETY',
        'RECITATION',
        'PROHIBITED_CONTENT',
        'BLOCKLIST',
        'SPII',
    ];

    protected $paths = [
        'instructions' => ['systemInstruction', 'parts', 0, 'text'],
        'content' => ['contents', 0, 'parts', 0, 'text'],
        'schema' => ['generationConfig', 'responseJsonSchema'],
    ];

    protected function load_template()
    {
        return include __DIR__ . '/google_template.php';
    }

    /**
     * Each text part of the first candidate (a part may carry a `thoughtSignature` too)
     */
    protected function output_texts($body)
    {
        $texts = [];
        foreach ((array) ($body['candidates'][0]['content']['parts'] ?? []) as $ix => $part):
            if (isset($part['text'])):
                $texts["candidates/0/content/parts/$ix/text"] = $part['text'];
            endif;
        endforeach;
        return $texts;
    }

    protected function reported_usage($body)
    {
        $FIELDS = $this->log['FIELDS'];
        $usage = (array) ($body['usageMetadata'] ?? []);
        $candidates = $usage['candidatesTokenCount'] ?? null;
        $thoughts = $usage['thoughtsTokenCount'] ?? null;
        return [
            $FIELDS['model'] => $body['modelVersion'] ?? null,
            $FIELDS['input_tokens'] => $usage['promptTokenCount'] ?? null,
            // thinking is billed as output
            $FIELDS['output_tokens'] =>
                is_null($candidates) && is_null($thoughts)
                    ? null
                    : intval($candidates) + intval($thoughts),
            $FIELDS['cached_input_tokens'] => $usage['cachedContentTokenCount'] ?? null,
            $FIELDS['reasoning_tokens'] => $thoughts,
        ];
    }

    public function stop_status($body)
    {
        if (!is_array($body)):
            return null;
        endif;
        if (strlen((string) ($body['promptFeedback']['blockReason'] ?? ''))):
            return $this->status('refusal');
        endif;
        $finish_reason = (string) ($body['candidates'][0]['finishReason'] ?? '');
        if ($finish_reason === 'STOP'):
            return $this->status('completed');
        elseif ($finish_reason === 'MAX_TOKENS'):
            return $this->status('max_tokens');
        elseif (in_array($finish_reason, self::REFUSAL_FINISH_REASONS, true)):
            return $this->status('refusal');
        endif;
        return null;
    }

    /**
     * A blocked prompt (no candidates), the output token limit, or another early stop
     * (safety, recitation, ...)
     */
    public function incomplete_error($body)
    {
        $block_reason = (string) ($body['promptFeedback']['blockReason'] ?? '');
        if (strlen($block_reason)):
            return $this->stopped('prompt_blocked', $block_reason);
        endif;
        $finish_reason = (string) ($body['candidates'][0]['finishReason'] ?? '');
        if ($finish_reason === 'MAX_TOKENS'):
            return $this->stopped('output_limit');
        elseif (strlen($finish_reason) && $finish_reason !== 'STOP'):
            return $this->stopped('response_stopped', $finish_reason);
        endif;
        return null;
    }
}
