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
    public $fieldData = null;
    public $saltSecure = false;
    const TABLE_NAME = 'engagemuse_config';
    const CACHE_EXPIRY = 14400; // 4 hours

    public function __construct()
    {
        add_action('init', [$this, 'initialize_assets'], 4);
        $this->saltSecure =
            defined(AUTH_SALT) &&
            defined(NONCE_SALT) &&
            stripos(AUTH_SALT, 'unique') === false &&
            stripos(NONCE_SALT, 'unique') === false;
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
        $this->fieldData['TABLE']['name'] = self::TABLE_NAME;
    }

    protected function create()
    {
        $this->initialize_assets();

        global $wpdb;
        $TABLE = $this->fieldData['TABLE'];

        $query = sprintf(
            'CREATE TABLE IF NOT EXISTS `%s` ( %s ) %s',
            esc_sql($TABLE['name']),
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

    protected function drop()
    {
        global $wpdb;
        $TABLE = $this->fieldData['TABLE'];
        $name = esc_sql($TABLE['name']);
        $query = "DROP TABLE {$name}";
        // Ignoring checks:
        //      NoCaching: caching inappropriate here as query is performed once over lifetime
        //      DirectQuery: plugin maintains proprietary configs table
        //      NotPrepared: nothing to prepare
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared
        $result = $wpdb->query($query);
        return $result ? true : new \WP_Error('db_drop', 'Database table drop failed.');
    }

    public function activate()
    {
        $this->create();
        $this->set_crystals();
    }

    public function deactivate()
    {
        $this->drop();
    }

    public function get_config($name, $default = null)
    {
        if (
            strtolower($name) === strtolower($this->fieldData['OPTIONS']['key']['slug']) &&
            !$this->caller_is_allowed(true)
        ) {
            return null;
        }

        $result = wp_cache_get($name, self::TABLE_NAME);
        if (false !== $result):
            return $result;
        endif;

        global $wpdb;
        $TABLE = $this->fieldData['TABLE'];
        $table_name = self::TABLE_NAME;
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
            wp_cache_set($name, $result, self::TABLE_NAME, self::CACHE_EXPIRY);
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
        $result = $wpdb->replace($TABLE['name'], $data);
        if (!is_wp_error($result)):
            wp_cache_set($name, $value, self::TABLE_NAME, self::CACHE_EXPIRY);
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
        $result = $wpdb->delete($TABLE['name'], [
            $TABLE['columns']['key']['name'] => esc_sql($name),
        ]);
        if (!is_wp_error($result)):
            wp_cache_delete($name, self::TABLE_NAME);
        endif;
        return $result;
    }

    private function get_salt()
    {
        $default =
            '4a1f2f8f75ac7b4fff6cf61a7d46fa954c27de0f547a50285cfd35393b12c78debd692d5ce280e34';
        if ($this->saltSecure):
            $salt = AUTH_SALT . NONCE_SALT;
        else:
            $salt = $default;
        endif;
        return str_pad(substr($salt, 0, 64), 64, $default);
    }

    private function set_crystals()
    {
        $existing_crystals = $this->get_config($this->fieldData['OPTIONS']['crystals']['slug']);
        if ($existing_crystals) {
            return;
        }
        $salt = $this->get_salt();
        $indexes = '';
        for ($ix = 0; $ix < SODIUM_CRYPTO_SECRETBOX_KEYBYTES; $ix++):
            $index = wp_rand(0, strlen($salt));
            $indexes .= chr($index | 64);
        endfor;

        $crystals = base64_encode($indexes);
        $this->insert_or_update_config($this->fieldData['OPTIONS']['crystals']['slug'], $crystals);
    }

    private function get_crystals()
    {
        $converted = '';
        $salt = $this->get_salt();
        try {
            $crystals = $this->get_config($this->fieldData['OPTIONS']['crystals']['slug']);
            $decoded = base64_decode($crystals);
            $converted = '';
            for ($ix = 0; $ix < strlen($decoded); $ix++):
                $converted .= substr($salt, ord(substr($decoded, $ix, 1)) & 63, 1);
            endfor;
        } catch (Exception $e) {
            // do nothing
        }
        return $converted;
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
        if ($var !== 'key' && $var !== 'has_key') {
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
            endswitch;
        endif;

        if (!$this->has_key):
            $encoded = $this->get_config($this->fieldData['OPTIONS']['key']['slug']);
            if ($encoded):
                $this->key = $encoded;
                $this->has_key = true;
            endif;
        endif;

        switch ($var):
            case 'has_key':
                return $this->has_key;
                break;
            case 'key':
                if (!$this->key) {
                    return '';
                }
                $crystals = $this->get_crystals();
                $decoded = base64_decode($this->key);
                $encrypted = mb_substr($decoded, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES, null, '8bit');
                $nonce = mb_substr($decoded, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES, '8bit');

                return sodium_crypto_secretbox_open($encrypted, $nonce, $crystals);
                break;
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

        if (!strlen($value)):
            $this->delete_config($this->fieldData['OPTIONS']['key']['slug']);
            return;
        endif;

        $crystals = $this->get_crystals();
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $encrypted = sodium_crypto_secretbox($value, $nonce, $crystals);
        $encoded = base64_encode($nonce . $encrypted);
        return $this->insert_or_update_config($this->fieldData['OPTIONS']['key']['slug'], $encoded);
    }

    public function strip_table_from_query($query)
    {
        global $wpdb;
        if ($this->caller_is_allowed()) {
            return $query;
        }
        return str_ireplace(self::TABLE_NAME, $wpdb->options, $query);
    }
}
