<?php
namespace Bushww\EngageMuse\Mods\Aiquery\Vendors;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

/**
 * One LLM vendor's side of an analysis: the request it expects, where it's sent, and how its
 * response is read. The logic is here, once; each vendor supplies data (its request template
 * and where the values go in it) and overrides only what really differs.
 *
 * Errors are returned as ['code' => int, 'message' => string] for Aiquery to report, or null.
 * `'public' => true` marks a message the user may see (Aiquery::handle_public_error).
 */
abstract class VendorAbstract
{
    /** Seconds to wait for the vendor's response */
    const TIMEOUT = 90;
    /** HTTP codes for a service that's overloaded or briefly down (529: Anthropic's overloaded) */
    const BUSY_CODES = [502, 503, 504, 529];

    /** @var string the configured vendor (a VENDORS value), for its URL and auth header */
    protected $vendor_id;
    /** @var array Aiquery's ERRORS messages */
    protected $errors;
    /** @var array Aiquery's LOG constants: the llm_request FIELDS and STATUSES */
    protected $log;
    /** @var array the request envelope, from the vendor's template file */
    protected $template = [];
    /**
     * @var array where each value goes in the template, as a list of keys:
     * 'model', 'instructions', 'content', 'schema'. A value with no path isn't sent.
     */
    protected $paths = [];

    public function __construct($vendor_id, $errors, $log)
    {
        $this->vendor_id = $vendor_id;
        $this->errors = $errors;
        $this->log = $log;
        $this->template = $this->load_template();
    }

    /**
     * The vendor's request template: an array returned by a file in this folder
     */
    abstract protected function load_template();

    /**
     * The text of each part of the response that may hold our JSON, in order, keyed by its
     * path in the response (a list of keys, joined by "/")
     *
     * @return array path => text
     */
    abstract protected function output_texts($body);

    /**
     * The model and token counts as the vendor reported them, keyed by the llm_request FIELDS
     * 'model', 'input_tokens', 'output_tokens' (including reasoning), 'cached_input_tokens'
     * (included in input) and 'reasoning_tokens'. A value the vendor didn't report is missing
     * or null.
     */
    abstract protected function reported_usage($body);

    /**
     * How the vendor ended the response, as an llm_request status: completed, max_tokens or
     * refusal; null when it doesn't say (Aiquery decides then, e.g. a format error). Completed
     * means the vendor finished, not that its output is usable.
     *
     * @return string|null
     */
    abstract public function stop_status($body);

    /* Request */

    /**
     * Words of the article to send: the site's limit, or 0 for no limit
     */
    public function word_limit($configs)
    {
        return intval($configs['wordlimit'] ?? 0);
    }

    /**
     * Preferred descriptors to send for each dimension: the first ones by name, or 0 for all
     */
    public function preferred_limit()
    {
        return 0;
    }

    /**
     * Whether the `constructed_prompt` filter may change the request
     */
    public function allows_prompt_filter()
    {
        return true;
    }

    /**
     * Seconds to wait for the vendor's response. Web servers and proxies often end a request
     * at 60-100 seconds, so a longer wait may fail there instead.
     */
    public function timeout()
    {
        return self::TIMEOUT;
    }

    /**
     * Whether requests are sent with the site's stored API key
     */
    public function uses_stored_key()
    {
        return true;
    }

    /**
     * The request: a copy of the template with each value at its path
     */
    final public function assemble_request($model, $instructions, $content, $schema)
    {
        $request = $this->template;
        $values = [
            'model' => $model,
            'instructions' => $instructions,
            'content' => $content,
            'schema' => $schema,
        ];
        foreach ($values as $name => $value):
            if (isset($this->paths[$name])):
                $this->set_at_path($request, $this->paths[$name], $value);
            endif;
        endforeach;
        return $request;
    }

    /**
     * The endpoint, from the vendor's URL in LLMConfig; a `%s` in it is the model
     */
    public function url($model)
    {
        $url = \Bushww\EngageMuse\Mods\LLMConfig::instance()->fieldData['OPTIONS']['vendor'][
            'constants'
        ][$this->vendor_id]['url'];
        return strpos($url, '%s') > 0 ? sprintf($url, $model) : $url;
    }

    /**
     * Fixed headers sent on every request to the vendor, as its API contract defines them,
     * other than auth (auth_headers): e.g. the API version, or a beta flag the request relies
     * on. From the vendor's `contract_headers` in LLMConfig; none when it has none.
     *
     * @return array header name => value
     */
    public function contract_headers()
    {
        $headers =
            \Bushww\EngageMuse\Mods\LLMConfig::instance()->fieldData['OPTIONS']['vendor'][
                'constants'
            ][$this->vendor_id]['contract_headers'] ?? [];
        return is_array($headers) ? $headers : [];
    }

    /**
     * The auth header, from LLMConfig's AUTH_HEADER. The key is passed in: only a few
     * classes may read it from the config table (Table::class_is_allowed). None for a vendor
     * that doesn't use the stored key.
     */
    public function auth_headers($key)
    {
        if (!$this->uses_stored_key()):
            return [];
        endif;
        $header = \Bushww\EngageMuse\Mods\LLMConfig::instance()->fieldData['AUTH_HEADER'][
            $this->vendor_id
        ];
        return [$header['key'] => sprintf($header['value'], $key)];
    }

    /* Response */

    /**
     * An error the response reports before we read it: throttling, a busy service, or the
     * vendor's own error
     */
    public function response_error($body, $code)
    {
        if ($code === 429):
            return ['code' => 429, 'message' => $this->throttle_message(), 'public' => true];
        endif;
        // before the vendor's error: Gemini's 503 also says "high demand" in it
        if (in_array($code, self::BUSY_CODES, true)):
            return ['code' => 503, 'message' => $this->errors['busy'], 'public' => true];
        endif;
        if (isset($body['error'])):
            return [
                'code' => $code ?? 500,
                'message' => sprintf($this->errors['vendor_error'], $body['error']['message']),
                'public' => true,
            ];
        endif;
        return null;
    }

    protected function throttle_message()
    {
        return $this->errors['throttled'];
    }

    /* Usage */

    /**
     * The llm_request usage fields for a response: the model as reported (the model sent when
     * none is), and the token counts, null when not reported
     *
     * @param array|mixed $body     the decoded response
     * @param string $model_sent    the model in the request
     * @return array FIELDS name => value
     */
    final public function usage($body, $model_sent)
    {
        $FIELDS = $this->log['FIELDS'];
        $reported = is_array($body) ? (array) $this->reported_usage($body) : [];

        $model = $reported[$FIELDS['model']] ?? null;
        $usage = [
            $FIELDS['model'] => is_string($model) && strlen($model) ? $model : (string) $model_sent,
        ];
        foreach (
            ['input_tokens', 'output_tokens', 'cached_input_tokens', 'reasoning_tokens']
            as $name
        ):
            $value = $reported[$FIELDS[$name]] ?? null;
            $usage[$FIELDS[$name]] = is_numeric($value) ? intval($value) : null;
        endforeach;
        return $usage;
    }

    /**
     * A value at a path in the response, or null
     */
    protected function at_path($array, $path)
    {
        foreach ($path as $key):
            if (!is_array($array) || !array_key_exists($key, $array)):
                return null;
            endif;
            $array = $array[$key];
        endforeach;
        return $array;
    }

    protected function status($name)
    {
        return $this->log['STATUSES'][$name];
    }

    /**
     * Our JSON from the response: the first output text that decodes to an array
     *
     * @return array|null
     */
    final public function parse_output($body)
    {
        if (!is_array($body)):
            return null;
        endif;
        foreach ($this->output_texts($body) as $text):
            $output = json_decode((string) $text, true);
            if (is_array($output)):
                return $output;
            endif;
        endforeach;
        return null;
    }

    /**
     * Why the response has no usable output, when it says: the output token limit, a blocked
     * prompt, or another early stop. Null falls back to the generic format error.
     */
    public function incomplete_error($body)
    {
        return null;
    }

    /**
     * Error for a stop the vendor reported: the output token limit, or another reason
     */
    protected function stopped($message_key, $reason = '')
    {
        $message = $this->errors[$message_key];
        return [
            'code' => 500,
            'message' => strlen($reason)
                ? sprintf($message, sanitize_text_field($reason))
                : $message,
            'public' => true,
        ];
    }

    protected function set_at_path(&$array, $path, $value)
    {
        $target = &$array;
        foreach ($path as $key):
            $target = &$target[$key];
        endforeach;
        $target = $value;
    }
}
