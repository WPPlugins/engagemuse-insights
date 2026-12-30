<?php
namespace Bushww\EngageMuse\Mods\Aiquery\Vendors;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

/**
 * OpenAI's Responses API. Also any vendor without its own adapter, as before adapters.
 */
class OpenAi extends VendorAbstract
{
    protected $paths = [
        'model' => ['model'],
        'instructions' => ['instructions'],
        'content' => ['input', 0, 'content'],
        'schema' => ['text', 'format', 'schema'],
    ];

    protected function load_template()
    {
        return include __DIR__ . '/openai_template.php';
    }

    /**
     * The first `message` item's text (reasoning items come before it)
     */
    protected function output_texts($body)
    {
        foreach ((array) ($body['output'] ?? []) as $ix => $item):
            if (($item['type'] ?? '') === 'message'):
                return ["output/$ix/content/0/text" => $item['content'][0]['text'] ?? ''];
            endif;
        endforeach;
        return [];
    }

    /**
     * The model's refusal, when it declined: a `refusal` item in place of the message's text.
     * The response is otherwise complete.
     *
     * @return string|null
     */
    protected function refusal($body)
    {
        foreach ((array) ($body['output'] ?? []) as $item):
            if (($item['type'] ?? '') !== 'message'):
                continue;
            endif;
            foreach ((array) ($item['content'] ?? []) as $content):
                if (($content['type'] ?? '') === 'refusal'):
                    return (string) ($content['refusal'] ?? '');
                endif;
            endforeach;
        endforeach;
        return null;
    }

    protected function reported_usage($body)
    {
        $FIELDS = $this->log['FIELDS'];
        return [
            $FIELDS['model'] => $body['model'] ?? null,
            $FIELDS['input_tokens'] => $this->at_path($body, ['usage', 'input_tokens']),
            // already includes reasoning
            $FIELDS['output_tokens'] => $this->at_path($body, ['usage', 'output_tokens']),
            $FIELDS['cached_input_tokens'] => $this->at_path($body, [
                'usage',
                'input_tokens_details',
                'cached_tokens',
            ]),
            $FIELDS['reasoning_tokens'] => $this->at_path($body, [
                'usage',
                'output_tokens_details',
                'reasoning_tokens',
            ]),
        ];
    }

    public function stop_status($body)
    {
        if (!is_array($body)):
            return null;
        endif;
        if (!is_null($this->refusal($body))):
            return $this->status('refusal');
        endif;
        if ($body['incomplete_details'] ?? false):
            $reason = $body['incomplete_details']['reason'] ?? '';
            if ($reason === 'max_output_tokens'):
                return $this->status('max_tokens');
            elseif ($reason === 'content_filter'):
                return $this->status('refusal');
            endif;
            return null;
        endif;
        return count($this->output_texts($body)) ? $this->status('completed') : null;
    }

    public function incomplete_error($body)
    {
        $refusal = $this->refusal($body);
        if (!is_null($refusal)):
            return $this->stopped(
                'refused',
                strlen(trim($refusal)) ? $refusal : $this->errors['unknown_reason'],
            );
        endif;
        if (!($body['incomplete_details'] ?? false)):
            return null;
        endif;
        $reason = $body['incomplete_details']['reason'] ?? '';
        if ($reason === 'max_output_tokens'):
            return $this->stopped('output_limit');
        endif;
        return $this->stopped(
            'incomplete',
            strlen($reason) ? $reason : $this->errors['unknown_reason'],
        );
    }
}
