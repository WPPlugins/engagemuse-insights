<?php

namespace Bushww\EngageMuse\Data;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

/**
 * The plugin's log table: one table for every kind of log entry.
 *
 * Log maintains the table and knows no log key by name. The module that owns a kind of entry
 * defines its log key and meta_ref map in its own fieldData and registers it here (register_key)
 * early on `init`, before anything writes or reads it. Callers use field names; only this class
 * turns them into meta_ref columns, and the rest is stored as JSON in `data`.
 *
 * Entries are deleted after an age (RETENTION, overridable per key) by a daily WP-Cron event.
 */
class Log extends \Bushww\EngageMuse\Common\SingletonAbstract
{
    protected static $_instance = null;
    public $fieldData = null;
    // log_key => ['meta_refs' => [slot => field], 'retention_months' => int|null]
    protected $keys = [];
    // read from the plugin header on the first add() of a request
    protected $plugin_version = null;

    public function __construct()
    {
        add_action('init', [$this, 'initialize_assets'], 4);
        // self-healing: schedules the cleanup when it's missing (e.g. a site of a network)
        add_action('init', [$this, 'schedule_cleanup'], 20);
        add_action($this->cleanup_hook(), [$this, 'cleanup']);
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

    public function table_name()
    {
        global $wpdb;
        $this->initialize_assets();
        return $wpdb->prefix . $this->fieldData['TABLE']['suffix'];
    }

    /**
     * The column name for a column role in fieldData (e.g. 'id' => 'log_id')
     */
    protected function column($role)
    {
        return $this->fieldData['TABLE']['columns'][$role]['name'];
    }

    /**
     * The CREATE TABLE statement, in the format dbDelta() expects: one definition per line,
     * two spaces after PRIMARY KEY, KEY rather than INDEX.
     */
    public function schema()
    {
        global $wpdb;
        $this->initialize_assets();
        $TABLE = $this->fieldData['TABLE'];

        $lines = [];
        foreach ($TABLE['columns'] as $column):
            $lines[] = "{$column['name']} {$column['schema']}";
        endforeach;
        $lines[] = 'PRIMARY KEY  (' . $this->column($TABLE['primary_key']) . ')';
        foreach ($TABLE['keys'] as $name => $roles):
            $lines[] = "KEY {$name} (" . implode(',', array_map([$this, 'column'], $roles)) . ')';
        endforeach;

        return 'CREATE TABLE ' .
            $this->table_name() .
            " (\n" .
            implode(",\n", $lines) .
            "\n) " .
            $wpdb->get_charset_collate() .
            ';';
    }

    /**
     * Creates the table, or updates it to the schema. Safe to repeat.
     *
     * @return true|\WP_Error
     */
    public function create()
    {
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($this->schema());
        return $this->table_exists()
            ? true
            : new \WP_Error('log_create', $this->fieldData['ERRORS']['create_failed']);
    }

    public function activate()
    {
        $created = $this->create();
        $this->schedule_cleanup();
        return $created;
    }

    /**
     * The table is kept (only uninstall drops it); the cleanup event is cleared
     */
    public function deactivate()
    {
        wp_clear_scheduled_hook($this->cleanup_hook());
    }

    public function table_exists()
    {
        global $wpdb;
        $suppress = $wpdb->suppress_errors();
        // Ignoring checks:
        //      DirectQuery: plugin maintains its own log table
        //      NoCaching: run only when creating or upgrading the table
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $columns = $wpdb->get_results($wpdb->prepare('DESCRIBE %i', $this->table_name()));
        $wpdb->suppress_errors($suppress);
        return !empty($columns);
    }

    /**
     * Registers a log key and its meta_ref map ([slot => field], slots from META_REF_SLOTS),
     * with an optional `retention_months` (a positive whole number) in place of the default.
     * Registering a key again the same way is allowed; with another map (or retention) it's
     * refused, since rows written with one map must be read with it.
     *
     * @return true|\WP_Error
     */
    public function register_key($log_key, $args = [])
    {
        $this->initialize_assets();
        $ERRORS = $this->fieldData['ERRORS'];
        if (!$this->valid_log_key($log_key)):
            return new \WP_Error('log_key', $ERRORS['invalid_key']);
        endif;

        $meta_refs = $args['meta_refs'] ?? [];
        if (!$this->valid_meta_refs($meta_refs)):
            return new \WP_Error('log_meta_refs', sprintf($ERRORS['invalid_meta_refs'], $log_key));
        endif;

        $retention = $args['retention_months'] ?? null;
        if (!is_null($retention) && !(is_int($retention) && $retention > 0)):
            return new \WP_Error('log_retention', sprintf($ERRORS['invalid_retention'], $log_key));
        endif;

        $registration = ['meta_refs' => $meta_refs, 'retention_months' => $retention];
        if (isset($this->keys[$log_key])):
            return $this->keys[$log_key] == $registration
                ? true
                : new \WP_Error(
                    'log_registration',
                    sprintf($ERRORS['conflicting_registration'], $log_key),
                );
        endif;

        $this->keys[$log_key] = $registration;
        return true;
    }

    public function is_registered($log_key)
    {
        return is_string($log_key) && isset($this->keys[$log_key]);
    }

    protected function valid_log_key($log_key)
    {
        return is_string($log_key) &&
            $log_key !== '' &&
            strlen($log_key) <= $this->fieldData['LIMITS']['log_key'];
    }

    protected function valid_meta_refs($meta_refs)
    {
        if (!is_array($meta_refs)):
            return false;
        endif;
        foreach ($meta_refs as $slot => $field):
            if (!in_array($slot, $this->fieldData['META_REF_SLOTS'], true)):
                return false;
            endif;
            if (!is_string($field) || $field === ''):
                return false;
            endif;
        endforeach;
        return count(array_unique($meta_refs)) === count($meta_refs);
    }

    /**
     * Adds an entry. Fields named in the key's meta_ref map go to their columns; the rest are
     * stored as JSON in `data`. A failure is returned, never thrown: callers report it (report())
     * and carry on.
     *
     * @param string $log_key       a registered log key
     * @param array $fields         field name => value
     * @param string|null $object_type  what the entry is about (e.g. 'post'), or null
     * @param int|null $object_id   its ID; 0 is stored as null
     * @return int|\WP_Error        the new log_id
     */
    public function add($log_key, $fields = [], $object_type = null, $object_id = null)
    {
        global $wpdb;
        $this->initialize_assets();
        $ERRORS = $this->fieldData['ERRORS'];

        if (!$this->is_registered($log_key)):
            return new \WP_Error('log_key', sprintf($ERRORS['unregistered_key'], $log_key));
        endif;
        $object = $this->normalize_object($object_type, $object_id);
        if (is_wp_error($object)):
            return $object;
        endif;
        if (!is_array($fields)):
            $fields = [];
        endif;

        $row = [
            $this->column('log_key') => $log_key,
            $this->column('plugin_version') => $this->plugin_version(),
            $this->column('logged_at') => gmdate('Y-m-d H:i:s'),
            $this->column('object_type') => $object[0],
            $this->column('object_id') => $object[1],
        ];
        $formats = ['%s', '%s', '%s', '%s', '%d'];

        foreach ($this->keys[$log_key]['meta_refs'] as $slot => $field):
            $value = null;
            if (array_key_exists($field, $fields)):
                $value = $fields[$field];
                // each value is stored once
                unset($fields[$field]);
            endif;
            if (!is_null($value)):
                if (
                    !(is_string($value) || is_int($value) || is_float($value)) ||
                    mb_strlen((string) $value) > $this->fieldData['LIMITS']['meta_ref']
                ):
                    return new \WP_Error(
                        'log_meta_ref',
                        sprintf(
                            $ERRORS['invalid_meta_ref_value'],
                            $field,
                            $log_key,
                            $this->fieldData['LIMITS']['meta_ref'],
                        ),
                    );
                endif;
                $value = (string) $value;
            endif;
            $row[$this->column($slot)] = $value;
            $formats[] = '%s';
        endforeach;

        $data = null;
        if (count($fields)):
            $data = wp_json_encode($fields);
            if (false === $data):
                return new \WP_Error('log_encode', $ERRORS['encode_failed']);
            endif;
        endif;
        $row[$this->column('data')] = $data;
        $formats[] = '%s';

        // Ignoring checks:
        //      DirectQuery: plugin maintains its own log table
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $inserted = $wpdb->insert($this->table_name(), $row, $formats);
        if (false === $inserted):
            return new \WP_Error('log_insert', $ERRORS['insert_failed'], $wpdb->last_error);
        endif;
        return (int) $wpdb->insert_id;
    }

    /**
     * [type, id] for the columns: no type means no ID, and ID 0 (e.g. the Dev Page) is null
     */
    protected function normalize_object($object_type, $object_id)
    {
        $invalid = new \WP_Error('log_object', $this->fieldData['ERRORS']['invalid_object']);
        if (is_null($object_type)):
            return is_null($object_id) || 0 === intval($object_id) ? [null, null] : $invalid;
        endif;
        if (
            !is_string($object_type) ||
            $object_type === '' ||
            strlen($object_type) > $this->fieldData['LIMITS']['object_type']
        ):
            return $invalid;
        endif;
        if (is_null($object_id)):
            return [$object_type, null];
        endif;
        if (!is_numeric($object_id) || intval($object_id) < 0):
            return $invalid;
        endif;
        return [$object_type, intval($object_id) ?: null];
    }

    /**
     * Entries of a log key, oldest first unless `order` is 'DESC'.
     *
     * @param string $log_key   a registered log key
     * @param array $args {
     *     @type int|string $since      logged at or after (Unix time, or UTC 'Y-m-d H:i:s')
     *     @type int|string $until      logged before (same forms)
     *     @type string $object_type
     *     @type int $object_id
     *     @type array $refs            meta_ref field => value, or a list of values (any of them)
     *     @type string $order          'ASC' (default) or 'DESC', by log_id
     *     @type int $limit             none by default
     * }
     * @return array|\WP_Error  records: the columns, with `fields` holding every field by name
     */
    public function query($log_key, $args = [])
    {
        global $wpdb;
        $this->initialize_assets();
        $ERRORS = $this->fieldData['ERRORS'];

        if (!$this->is_registered($log_key)):
            return new \WP_Error('log_key', sprintf($ERRORS['unregistered_key'], $log_key));
        endif;

        $where = ['%i = %s'];
        $values = [$this->column('log_key'), $log_key];

        foreach (['since' => '>=', 'until' => '<'] as $arg => $operator):
            if (isset($args[$arg])):
                $where[] = "%i {$operator} %s";
                array_push($values, $this->column('logged_at'), $this->to_datetime($args[$arg]));
            endif;
        endforeach;
        if (isset($args['object_type'])):
            $where[] = '%i = %s';
            array_push($values, $this->column('object_type'), (string) $args['object_type']);
        endif;
        if (isset($args['object_id'])):
            $where[] = '%i = %d';
            array_push($values, $this->column('object_id'), intval($args['object_id']));
        endif;

        $meta_refs = $this->keys[$log_key]['meta_refs'];
        foreach ($args['refs'] ?? [] as $field => $value):
            $slot = array_search($field, $meta_refs, true);
            if (false === $slot):
                return new \WP_Error(
                    'log_field',
                    sprintf($ERRORS['unknown_field'], $log_key, $field),
                );
            endif;
            if (is_null($value)):
                $where[] = '%i IS NULL';
                $values[] = $this->column($slot);
                // matches nothing
            elseif (is_array($value)):
                if (!count($value)):
                    return [];
                endif;
                $where[] = '%i IN (' . implode(',', array_fill(0, count($value), '%s')) . ')';
                array_push($values, $this->column($slot), ...array_map('strval', $value));
            else:
                $where[] = '%i = %s';
                array_push($values, $this->column($slot), (string) $value);
            endif;
        endforeach;

        $order = strtoupper($args['order'] ?? '') === 'DESC' ? 'DESC' : 'ASC';
        $sql = 'SELECT * FROM %i WHERE ' . implode(' AND ', $where) . " ORDER BY %i {$order}";
        array_unshift($values, $this->table_name());
        $values[] = $this->column('id');
        if (isset($args['limit']) && intval($args['limit']) > 0):
            $sql .= ' LIMIT %d';
            $values[] = intval($args['limit']);
        endif;

        // Ignoring checks:
        //      DirectQuery: plugin maintains its own log table
        //      NoCaching: callers cache their results where it helps (e.g. a report)
        //      NotPrepared, UnescapedDBParameter: $sql holds only placeholders and fixed SQL
        //          (the ORDER BY direction is one of two literals); every identifier and value
        //          is passed to prepare()
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $rows = $wpdb->get_results($wpdb->prepare($sql, ...$values), ARRAY_A);
        if (!is_array($rows) || $wpdb->last_error):
            return new \WP_Error('log_query', $ERRORS['query_failed'], $wpdb->last_error);
        endif;

        return array_map(function ($row) use ($meta_refs) {
            return $this->to_record($row, $meta_refs);
        }, $rows);
    }

    /**
     * The newest entry of a log key for an object, or null
     *
     * @return array|null|\WP_Error
     */
    public function latest($log_key, $object_type, $object_id)
    {
        $records = $this->query($log_key, [
            'object_type' => $object_type,
            'object_id' => $object_id,
            'order' => 'DESC',
            'limit' => 1,
        ]);
        return is_wp_error($records) ? $records : $records[0] ?? null;
    }

    /**
     * One record from a row: the meta_ref columns and `data` merged into `fields`
     */
    protected function to_record($row, $meta_refs)
    {
        $data = $row[$this->column('data')] ?? null;
        $fields = $data ? json_decode($data, true) : [];
        if (!is_array($fields)):
            $fields = [];
        endif;
        foreach ($meta_refs as $slot => $field):
            $fields[$field] = $row[$this->column($slot)] ?? null;
        endforeach;

        $object_id = $row[$this->column('object_id')] ?? null;
        return [
            $this->column('id') => intval($row[$this->column('id')]),
            $this->column('log_key') => $row[$this->column('log_key')],
            $this->column('plugin_version') => $row[$this->column('plugin_version')],
            $this->column('logged_at') => $row[$this->column('logged_at')],
            $this->column('object_type') => $row[$this->column('object_type')] ?? null,
            $this->column('object_id') => is_null($object_id) ? null : intval($object_id),
            $this->fieldData['RECORD']['fields'] => $fields,
        ];
    }

    protected function to_datetime($time)
    {
        return is_int($time) ? gmdate('Y-m-d H:i:s', $time) : (string) $time;
    }

    /**
     * The plugin's version, from its header; read once per request
     */
    protected function plugin_version()
    {
        if (!is_null($this->plugin_version)):
            return $this->plugin_version;
        endif;
        $file = dirname(__DIR__, 2) . '/' . $this->fieldData['PLUGIN_FILE'];
        $version = is_readable($file)
            ? get_file_data($file, ['Version' => 'Version'])['Version']
            : '';
        if (!is_string($version) || $version === ''):
            $this->report(
                new \WP_Error(
                    'log_version',
                    sprintf($this->fieldData['ERRORS']['version_unknown'], $file),
                ),
            );
            $version = $this->fieldData['UNKNOWN_VERSION'];
        endif;
        $this->plugin_version = substr($version, 0, $this->fieldData['LIMITS']['plugin_version']);
        return $this->plugin_version;
    }

    /* Cleanup */

    public function cleanup_hook()
    {
        $this->initialize_assets();
        return \Bushww\EngageMuse\Common\HOOK_PREFIX . $this->fieldData['CLEANUP']['hook'];
    }

    public function schedule_cleanup()
    {
        if (!wp_next_scheduled($this->cleanup_hook())):
            wp_schedule_event(
                time(),
                $this->fieldData['CLEANUP']['recurrence'],
                $this->cleanup_hook(),
            );
        endif;
    }

    /**
     * How long a key's entries are kept, in months: its registered retention, or the default
     * (also for keys no longer registered, so no entry is kept forever by accident)
     */
    public function retention_months($log_key)
    {
        $this->initialize_assets();
        return $this->keys[$log_key]['retention_months'] ??
            intval($this->fieldData['RETENTION']['default_months']);
    }

    /**
     * Deletes entries older than their key's retention, per log key present in the table, in
     * batches (RETENTION batch_size), at most max_batches per run; the next run continues.
     *
     * @param int|null $now     Unix time to count back from (default: now)
     * @return int  the number of entries deleted
     */
    public function cleanup($now = null)
    {
        global $wpdb;
        $this->initialize_assets();
        $RETENTION = $this->fieldData['RETENTION'];
        $batches_left = intval($RETENTION['max_batches']);
        $table = $this->table_name();
        $log_key_column = $this->column('log_key');
        $logged_at_column = $this->column('logged_at');
        $now = is_int($now) ? $now : time();

        // Ignoring checks:
        //      DirectQuery: plugin maintains its own log table
        //      NoCaching: run once a day
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $log_keys = $wpdb->get_col(
            $wpdb->prepare('SELECT DISTINCT %i FROM %i', $log_key_column, $table),
        );

        $deleted = 0;
        foreach ($log_keys ?: [] as $log_key):
            $cutoff = (new \DateTimeImmutable('@' . $now))
                ->modify('-' . $this->retention_months($log_key) . ' months')
                ->format('Y-m-d H:i:s');
            do {
                if ($batches_left-- <= 0):
                    return $deleted;
                endif;
                // Ignoring checks:
                //      DirectQuery: plugin maintains its own log table
                //      NoCaching: deletes; nothing to cache
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $count = $wpdb->query(
                    $wpdb->prepare(
                        'DELETE FROM %i WHERE %i = %s AND %i < %s LIMIT %d',
                        $table,
                        $log_key_column,
                        $log_key,
                        $logged_at_column,
                        $cutoff,
                        intval($RETENTION['batch_size']),
                    ),
                );
                if (false === $count):
                    $this->report(
                        new \WP_Error(
                            'log_cleanup',
                            sprintf($this->fieldData['ERRORS']['cleanup_failed'], $log_key),
                        ),
                    );
                    break;
                endif;
                $deleted += $count;
            } while ($count >= intval($RETENTION['batch_size']));
        endforeach;
        return $deleted;
    }

    /**
     * Reports a log failure to the PHP error log when WP_DEBUG is on. A failed log write never
     * stops the caller's work, so this is the only trace of it.
     */
    public function report($error)
    {
        if (!$this->debugging() || !is_wp_error($error)):
            return;
        endif;
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- only with WP_DEBUG
        error_log(
            sprintf(
                'EngageMuse log: %s (%s)',
                $error->get_error_message(),
                $error->get_error_code(),
            ),
        );
    }

    protected function debugging()
    {
        return defined('WP_DEBUG') && WP_DEBUG;
    }
}
