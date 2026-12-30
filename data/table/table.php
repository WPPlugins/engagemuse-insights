<?php

namespace Bushww\EngageMuse\Data;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

class Table extends \Bushww\EngageMuse\Common\SingletonAbstract
{
    protected static $_instance = null;
    private $key = null;
    private $has_key = false;
    // null until a stored key has been opened (or found missing) in this request
    private $key_unreadable = null;
    public $fieldData = null;
    const TABLE_NAME = 'engagemuse_config';
    const CACHE_EXPIRY = 14400; // 4 hours
    // HKDF context for the API key's encryption key; changing it makes stored keys unreadable
    const KDF_INFO = 'engagemuse-insights api key';
    // length of the random per-install salt (bytes)
    const KEY_SALT_BYTES = 32;
    // developer notice (WP_DEBUG) for a declined query; not in fieldData, which uses translation
    // functions and can't load before init, when queries already run
    const DECLINED_QUERY_NOTICE = 'EngageMuse Insights declined this query: only the plugin itself may use its %s table. The query was not run.';

    public function __construct()
    {
        add_action('init', [$this, 'initialize_assets'], 4);
        // before anything reads the config (8 and later)
        add_action('init', [$this, 'maybe_create'], 5);
        add_filter('query', [$this, 'strip_table_from_query'], 50);
    }

    public function initialize_assets()
    {
        if (!is_null($this->fieldData)):
            return;
        endif;
        $this->fieldData = json_decode(
            include plugin_dir_path(__FILE__) . 'Constants/fieldData.php',
            true,
        );
    }

    /**
     * The current site's table: TABLE_NAME with the site's table prefix. Read on each call,
     * since switch_to_blog() changes the prefix.
     */
    public function table_name()
    {
        global $wpdb;
        return $wpdb->prefix . self::TABLE_NAME;
    }

    protected function create()
    {
        $this->initialize_assets();

        global $wpdb;
        $TABLE = $this->fieldData['TABLE'];

        $query = sprintf(
            'CREATE TABLE IF NOT EXISTS `%s` ( %s ) %s',
            esc_sql($this->table_name()),
            implode(
                ',',
                array_map(function ($ob) {
                    $name = esc_sql($ob['name']);
                    $schema = esc_sql($ob['schema']);
                    return "`{$name}` {$schema} ";
                }, array_values($TABLE['columns'])),
            ),
            esc_sql($TABLE['create_suffix']),
        );
        // Ignoring checks:
        //      NoCaching: caching inappropriate here as query is performed once over lifetime
        //      DirectQuery: plugin maintains proprietary configs table
        //      NotPrepared: nothing to prepare
        //      UnescapedDBParameter: strings are escaped above
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $result = $wpdb->query($query);
        return $result ? true : new \WP_Error('db_create', 'Database table creation failed.');
    }

    /**
     * Drops the current site's table (uninstall). As the table's own query, it passes the query
     * filter. IF EXISTS: a network site that never loaded the plugin has no table. Flushes the
     * table's cache group, so a persistent object cache can't serve its old values after a
     * reinstall.
     */
    public function drop()
    {
        global $wpdb;
        $name = esc_sql($this->table_name());
        $query = "DROP TABLE IF EXISTS {$name}";
        // Ignoring checks:
        //      NoCaching: caching inappropriate here as query is performed once over lifetime
        //      DirectQuery: plugin maintains proprietary configs table
        //      NotPrepared: nothing to prepare
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared
        $result = $wpdb->query($query);
        if (function_exists('wp_cache_supports') && wp_cache_supports('flush_group')):
            wp_cache_flush_group($this->table_name());
        endif;
        return $result ? true : new \WP_Error('db_drop', 'Database table drop failed.');
    }

    /**
     * Creates the table and the key salt, then sets the site's table_created flag.
     *
     * @return true|\WP_Error
     */
    public function activate()
    {
        $this->initialize_assets();
        $created = $this->create();
        if (true !== $created):
            return $created;
        endif;
        $this->get_key_salt();
        update_option($this->fieldData['SITE_OPTIONS']['table_created']['slug'], 1, true);
        return true;
    }

    /**
     * Activates when the site's table_created flag is missing. Network activation runs the
     * activation hook on the current site only, and a site added to the network later doesn't
     * run it, so each site creates its own table on its first load. The flag is autoloaded, so
     * the check costs no query.
     *
     * @return bool|\WP_Error false when the table was already created
     */
    public function maybe_create()
    {
        $this->initialize_assets();
        if (get_option($this->fieldData['SITE_OPTIONS']['table_created']['slug'])):
            return false;
        endif;
        return $this->activate();
    }

    public function get_config($name, $default = null)
    {
        if (
            strtolower($name) === strtolower($this->fieldData['OPTIONS']['key']['slug']) &&
            !$this->caller_is_allowed(true)
        ) {
            return null;
        }

        $result = wp_cache_get($name, $this->table_name());
        if (false !== $result):
            return $result;
        endif;

        global $wpdb;
        $TABLE = $this->fieldData['TABLE'];
        $table_name = esc_sql($this->table_name());
        $value = esc_sql($TABLE['columns']['value']['name']);
        $key = esc_sql($TABLE['columns']['key']['name']);
        // Ignoring checks:
        //      DirectQuery: plugin maintains proprietary configs table
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $result = $wpdb->get_var(
            $wpdb->prepare(
                // ignoring InterpolatedNotPrepared as fields are escaped above
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                "SELECT `{$value}` FROM {$table_name} WHERE `{$key}` = %s
            ",
                $name,
            ),
        );
        if (is_null($result) && !is_null($default)) {
            $result = $default;
        }
        if (!is_wp_error($result)):
            wp_cache_set($name, $result, $this->table_name(), self::CACHE_EXPIRY);
        endif;
        return $result;
    }
    public function insert_or_update_config($name, $value)
    {
        $normalized_value = (string) $value;

        if (
            strtolower($name) === strtolower($this->fieldData['OPTIONS']['key']['slug']) &&
            !$this->caller_is_allowed(true)
        ) {
            return null;
        }

        global $wpdb;
        $TABLE = $this->fieldData['TABLE'];

        $data = [
            $TABLE['columns']['key']['name'] => esc_sql($name),
            $TABLE['columns']['value']['name'] => $normalized_value,
        ];
        // Ignoring checks:
        //      NoCaching: wp_cache_set is performed after ->replace()
        //      DirectQuery: plugin maintains proprietary configs table
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
        $result = $wpdb->replace($this->table_name(), $data);
        if (!is_wp_error($result)):
            wp_cache_set($name, $value, $this->table_name(), self::CACHE_EXPIRY);
        endif;

        return $result;
    }
    public function delete_config($name)
    {
        if (
            strtolower($name) === strtolower($this->fieldData['OPTIONS']['key']['slug']) &&
            !$this->caller_is_allowed(true)
        ) {
            return null;
        }

        global $wpdb;
        $TABLE = $this->fieldData['TABLE'];
        // Ignoring checks:
        //      DirectQuery: plugin maintains proprietary configs table
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $result = $wpdb->delete($this->table_name(), [
            $TABLE['columns']['key']['name'] => esc_sql($name),
        ]);
        if (!is_wp_error($result)):
            wp_cache_delete($name, $this->table_name());
        endif;
        return $result;
    }

    /**
     * The random per-install salt (raw bytes), created and stored when missing or invalid.
     * Replacing it makes a stored API key unreadable, so it's only created when there's none.
     */
    private function get_key_salt()
    {
        $slug = $this->fieldData['OPTIONS']['key_salt']['slug'];
        $stored = $this->get_config($slug);
        $salt = $stored ? base64_decode($stored, true) : false;
        if ($salt === false || strlen($salt) !== self::KEY_SALT_BYTES):
            $salt = random_bytes(self::KEY_SALT_BYTES);
            $this->insert_or_update_config($slug, base64_encode($salt));
        endif;
        return $salt;
    }

    /**
     * The secretbox key for the API key: HKDF over WordPress's secure-auth key and salt
     * (from wp-config.php, or generated by WordPress when they're missing), with the
     * per-install salt. A copy of the database alone doesn't reveal it.
     */
    private function get_encryption_key()
    {
        return hash_hkdf(
            'sha256',
            wp_salt('secure_auth'),
            SODIUM_CRYPTO_SECRETBOX_KEYBYTES,
            self::KDF_INFO,
            $this->get_key_salt(),
        );
    }

    /**
     * Opens a stored API key (base64 of nonce . ciphertext).
     */
    private function decrypt_key($encoded)
    {
        $decoded = (string) base64_decode($encoded);
        $encrypted = mb_substr($decoded, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES, null, '8bit');
        $nonce = mb_substr($decoded, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES, '8bit');

        try {
            return sodium_crypto_secretbox_open($encrypted, $nonce, $this->get_encryption_key());
        } catch (\SodiumException $e) {
            // a malformed value (e.g. a short nonce) can't be opened either
            return false;
        }
    }

    /**
     * Loads the stored (encrypted) API key, once per request
     */
    private function load_stored_key()
    {
        if ($this->has_key):
            return;
        endif;
        $encoded = $this->get_config($this->fieldData['OPTIONS']['key']['slug']);
        if ($encoded):
            $this->key = $encoded;
            $this->has_key = true;
        endif;
    }

    /**
     * The stored API key, opened: '' when none is stored or when it can't be opened (e.g. the
     * site's security keys or the per-install salt changed). Records which, for key_unreadable.
     */
    private function stored_key()
    {
        $this->load_stored_key();
        if (!$this->key):
            $this->key_unreadable = false;
            return '';
        endif;
        $opened = $this->decrypt_key($this->key);
        $this->key_unreadable = $opened === false;
        return $opened === false ? '' : $opened;
    }

    /**
     * Whether a key is stored but can't be opened. The value isn't deleted: it becomes
     * readable again if the security keys are restored, and saving a new key replaces it.
     */
    private function stored_key_unreadable()
    {
        if (is_null($this->key_unreadable)):
            $this->stored_key();
        endif;
        return $this->key_unreadable;
    }

    private function class_is_allowed($class)
    {
        return in_array($class, [
            'Bushww\EngageMuse\Mods\Aiquery',
            'Bushww\EngageMuse\Mods\LLMConfig',
            'Bushww\EngageMuse\Mods\Dashboard',
            __CLASS__,
        ]);
    }

    private function caller_is_allowed($only_me = false)
    {
        $trace = new \Exception();
        $trace = $trace->getTrace();

        for ($ix = 2; $ix < count($trace); $ix++):
            $caller_class = $trace[$ix]['class'] ?? '';
            if (
                (!$only_me && $this->class_is_allowed($caller_class)) ||
                $caller_class === __CLASS__
            ) {
                return true;
            }
        endfor;
    }

    public function __get($var)
    {
        if (!in_array($var, ['key', 'has_key', 'key_unreadable'], true)) {
            return null;
        }
        if (!$this->caller_is_allowed()) {
            return null;
        }

        if (defined('ENGAGEMUSE_API_KEY')):
            switch ($var):
                case 'key':
                    return ENGAGEMUSE_API_KEY;
                case 'has_key':
                    return true;
                case 'key_unreadable':
                    return false;
            endswitch;
        endif;

        switch ($var):
            case 'has_key':
                $this->load_stored_key();
                return $this->has_key;
            case 'key':
                return $this->stored_key();
            case 'key_unreadable':
                return $this->stored_key_unreadable();
        endswitch;

        return null;
    }

    public function __set($var, $value)
    {
        if ($var !== 'key') {
            return;
        }
        if (gettype($value) !== 'string') {
            return null;
        }
        if (!$this->caller_is_allowed()) {
            return null;
        }

        $value = trim($value);

        // the stored key changes: read it again on next access
        $this->key = null;
        $this->has_key = false;
        $this->key_unreadable = null;

        if (!strlen($value)):
            $this->delete_config($this->fieldData['OPTIONS']['key']['slug']);
            return;
        endif;

        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $encrypted = sodium_crypto_secretbox($value, $nonce, $this->get_encryption_key());
        $encoded = base64_encode($nonce . $encrypted);
        return $this->insert_or_update_config($this->fieldData['OPTIONS']['key']['slug'], $encoded);
    }

    /**
     * Declines other code's queries that use this install's table: returns '', so wpdb::query()
     * runs nothing and returns false. (Redirecting them to another table would run a DROP,
     * DELETE or TRUNCATE there.) Matches every site's table in a network. Text in single-quoted
     * strings, such as a post that mentions the table, isn't a table reference and passes. With
     * WP_DEBUG on, a _doing_it_wrong() notice names the caller.
     */
    public function strip_table_from_query($query)
    {
        // runs on every query: skip the rest when the query doesn't contain the name at all
        if (!is_string($query) || stripos($query, self::TABLE_NAME) === false) {
            return $query;
        }
        if (!$this->query_uses_table($query)) {
            return $query;
        }
        if ($this->caller_is_allowed()) {
            return $query;
        }
        if ($this->debug_on()):
            _doing_it_wrong(
                esc_html($this->query_caller()),
                esc_html(sprintf(self::DECLINED_QUERY_NOTICE, self::TABLE_NAME)),
                '',
            );
        endif;
        return '';
    }

    /**
     * Whether the query names one of this install's tables (any site's, in a network) outside
     * single-quoted strings. Single quotes always mark a string in MySQL, and wpdb::prepare()
     * puts every %s value in them; backticks and double quotes (with ANSI_QUOTES) can mark a
     * table name, so those stay. When the strings can't be removed (the regex engine gives up
     * on a very long query), the query passes: declining it could block saving a post.
     */
    private function query_uses_table($query)
    {
        global $wpdb;
        // possessive quantifiers: no backtracking on long values; escapes are \' and ''
        $unquoted = preg_replace("/'(?:[^'\\\\]++|\\\\.|'')*+'/s", "''", $query);
        if (!is_string($unquoted)) {
            return false;
        }
        // the base prefix, then a site number on a network's other sites
        $pattern =
            '/(?<!\w)' .
            preg_quote($wpdb->base_prefix, '/') .
            '(?:\d+_)?' .
            preg_quote(self::TABLE_NAME, '/') .
            '(?!\w)/i';
        return (bool) preg_match($pattern, $unquoted);
    }

    private function debug_on()
    {
        return defined('WP_DEBUG') && WP_DEBUG;
    }

    /**
     * The function that called wpdb for the current query, as Class::function or function
     */
    private function query_caller()
    {
        $trace = (new \Exception())->getTrace();
        $caller = null;
        foreach ($trace as $ix => $frame):
            if (($frame['class'] ?? '') === 'wpdb'):
                $caller = $trace[$ix + 1] ?? null;
            endif;
        endforeach;
        if (!$caller):
            return 'unknown';
        endif;
        return isset($caller['class'])
            ? $caller['class'] . '::' . $caller['function']
            : $caller['function'];
    }
}
