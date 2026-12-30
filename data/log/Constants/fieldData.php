<?php
namespace Bushww\EngageMuse\Data\Log;

if (!defined('ABSPATH')) {
    exit();
}
// Exit if accessed directly

ob_start();
?>
{
    "TABLE": {
        "suffix": "engagemuse_log",
        "columns": {
            "id": { "name": "log_id", "schema": "bigint(20) unsigned NOT NULL AUTO_INCREMENT" },
            "log_key": { "name": "log_key", "schema": "varchar(64) NOT NULL" },
            "plugin_version": { "name": "plugin_version", "schema": "varchar(20) NOT NULL" },
            "logged_at": { "name": "logged_at", "schema": "datetime NOT NULL" },
            "object_type": { "name": "object_type", "schema": "varchar(32) NULL" },
            "object_id": { "name": "object_id", "schema": "bigint(20) unsigned NULL" },
            "meta_ref_1": { "name": "meta_ref_1", "schema": "varchar(191) NULL" },
            "meta_ref_2": { "name": "meta_ref_2", "schema": "varchar(191) NULL" },
            "meta_ref_3": { "name": "meta_ref_3", "schema": "varchar(191) NULL" },
            "data": { "name": "data", "schema": "longtext NULL" }
        },
        "primary_key": "id",
        "keys": {
            "key_logged": ["log_key", "logged_at"],
            "key_ref1": ["log_key", "meta_ref_1", "logged_at"],
            "object": ["object_type", "object_id", "id"]
        }
    },
    "META_REF_SLOTS": ["meta_ref_1", "meta_ref_2", "meta_ref_3"],
    "RETENTION": {
        "default_months": 14,
        "batch_size": 1000,
        "max_batches": 20
    },
    "CLEANUP": {
        "hook": "log_cleanup",
        "recurrence": "daily"
    },
    "LIMITS": {
        "log_key": 64,
        "object_type": 32,
        "meta_ref": 191,
        "plugin_version": 20
    },
    "RECORD": { "fields": "fields" },
    "PLUGIN_FILE": "engagemuse-insights.php",
    "UNKNOWN_VERSION": "unknown",
    "ERRORS": {
        "create_failed": "The log table could not be created.",
        "invalid_key": "Invalid log key.",
        "invalid_meta_refs": "Invalid meta_ref map for log key %s.",
        "invalid_retention": "Invalid retention for log key %s: a positive whole number of months.",
        "conflicting_registration": "Log key %s is already registered with another meta_ref map or retention.",
        "unregistered_key": "Log key %s is not registered.",
        "invalid_object": "Invalid object type or ID.",
        "invalid_meta_ref_value": "Field %s of log key %s must be a scalar of at most %d characters.",
        "unknown_field": "Log key %s has no meta_ref field %s.",
        "encode_failed": "The log data could not be encoded as JSON.",
        "insert_failed": "The log entry could not be written.",
        "query_failed": "The log could not be read.",
        "cleanup_failed": "Old log entries of %s could not be deleted.",
        "version_unknown": "The plugin version could not be read from %s."
    }
}
<?php
$bushww_engagemuse_json = ob_get_contents();
ob_end_clean();
return $bushww_engagemuse_json;
