<?php
namespace Bushww\EngageMuse\Mods\Aiquery\Vendors;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

/**
 * Anthropic's Messages API. The API version and auth headers are in LLMConfig
 * (contract_headers, AUTH_HEADER).
 */
class Anthropic extends VendorAbstract
{
    // stop reasons whose content isn't trusted, even when it decodes
    const STOPPED_REASONS = ['refusal', 'max_tokens', 'schema_enforcement_failed'];

    protected $paths = [
        'model' => ['model'],
        'instructions' => ['system'],
        'content' => ['messages', 0, 'content'],
        'schema' => ['output_config', 'format', 'schema'],
    ];

    protected function load_template()
    {
        return include __DIR__ . '/anthropic_template.php';
    }

    /**
     * Each `text` block of the response's content (thinking blocks come before it). None when
     * the response was refused, cut at the token limit or failed the schema: its text may be
     * partial or off the schema.
     */
    protected function output_texts($body)
    {
        if (in_array($this->stop_reason($body), self::STOPPED_REASONS, true)):
            return [];
        endif;
        $texts = [];
        foreach ((array) ($body['content'] ?? []) as $ix => $block):
            if (($block['type'] ?? '') === 'text' && isset($block['text'])):
                $texts["content/$ix/text"] = $block['text'];
            endif;
        endforeach;
        return $texts;
    }

    /**
     * Claude's `input_tokens` leaves out cached input, which is reported beside it: cache
     * writes and reads are added back, so input includes cached input as for the other
     * vendors. Only reads count as cached (writes are billed above the input rate).
     * `output_tokens` already includes thinking, also reported on its own.
     */
    protected function reported_usage($body)
    {
        $FIELDS = $this->log['FIELDS'];
        $usage = (array) ($body['usage'] ?? []);
        $input = $usage['input_tokens'] ?? null;
        return [
            $FIELDS['model'] => $body['model'] ?? null,
            $FIELDS['input_tokens'] => is_numeric($input)
                ? intval($input) +
                    intval($usage['cache_creation_input_tokens'] ?? 0) +
                    intval($usage['cache_read_input_tokens'] ?? 0)
                : null,
            $FIELDS['output_tokens'] => $usage['output_tokens'] ?? null,
            $FIELDS['cached_input_tokens'] => $usage['cache_read_input_tokens'] ?? null,
            $FIELDS['reasoning_tokens'] => $this->at_path($body, [
                'usage',
                'output_tokens_details',
                'thinking_tokens',
            ]),
        ];
    }

    /**
     * The response's `stop_reason`, or '' when there's none
     */
    protected function stop_reason($body)
    {
        return is_array($body) ? (string) ($body['stop_reason'] ?? '') : '';
    }

    public function stop_status($body)
    {
        if (!is_array($body)):
            return null;
        endif;
        switch ($this->stop_reason($body)):
            case 'end_turn':
                return $this->status('completed');
            case 'max_tokens':
                return $this->status('max_tokens');
            case 'refusal':
                return $this->status('refusal');
        endswitch;
        return null;
    }

    /**
     * A refusal (a generic message: its `stop_details` aren't shown), the output token limit,
     * or another stop. Null when it ended normally (then a missing JSON is a format error).
     */
    public function incomplete_error($body)
    {
        $reason = $this->stop_reason($body);
        if ($reason === 'refusal'):
            return $this->stopped('declined');
        elseif ($reason === 'max_tokens'):
            return $this->stopped('output_limit');
        elseif (strlen($reason) && $reason !== 'end_turn'):
            return $this->stopped('response_stopped', $reason);
        endif;
        return null;
    }
}
