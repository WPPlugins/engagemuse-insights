<?php
namespace Bushww\EngageMuse\Mods\Aiquery\Vendors;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

/**
 * The Free option: OpenAI's request, sent through the EngageMuse proxy (Fusio)
 */
class Free extends OpenAi
{
    const WORD_LIMIT = 300;
    const PREFERRED_LIMIT = 5;

    /**
     * Always the first WORD_LIMIT words, whatever the site's limit
     */
    public function word_limit($configs)
    {
        return self::WORD_LIMIT;
    }

    public function preferred_limit()
    {
        return self::PREFERRED_LIMIT;
    }

    /**
     * The proxy expects the request as built
     */
    public function allows_prompt_filter()
    {
        return false;
    }

    /**
     * The proxy uses its own key
     */
    public function uses_stored_key()
    {
        return false;
    }

    protected function throttle_message()
    {
        return $this->errors['free_limit'];
    }

    /**
     * The proxy's own failure, reported as `success: false`
     */
    public function response_error($body, $code)
    {
        $error = parent::response_error($body, $code);
        if (!$error && isset($body['success']) && !$body['success']):
            return ['code' => $code ?? 500, 'message' => $this->errors['submit_failed']];
        endif;
        return $error;
    }
}
