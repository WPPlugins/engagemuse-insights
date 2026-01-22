<?php

namespace Bushww\EngageMuse\Data;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

class Lookups extends \Bushww\EngageMuse\Common\SingletonAbstract
{
    protected static $_instance = null;
    public $fieldData = null;
    const ORDERBY_META_FLAG = 'engagemuse_order_by_meta_id';

    public function get_recent_profile_ids($count = 5)
    {
        $meta_key = \Bushww\EngageMuse\CPT\AudienceDimensions\Registry::instance()->fieldData[
            'META'
        ]['key'];

        add_filter('posts_orderby', [$this, 'orderby_meta_id'], 20, 2);
        $query = new \WP_Query([
            'posts_per_page' => $count,
            'fields' => 'ids',
            'meta_key' => $meta_key,
            'orderby' => 'placeholder',
            'order' => 'DESC',
            'no_found_rows' => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
            // custom flag to trigger order by meta_id
            self::ORDERBY_META_FLAG => true,
        ]);
        remove_filter('posts_orderby', [$this, 'orderby_meta_id'], 20);
        return $query->posts;
    }

    public function orderby_meta_id($orderby, $query)
    {
        if (!($query instanceof \WP_Query)):
            return $orderby;
        endif;
        if (!$query->get(self::ORDERBY_META_FLAG)):
            return $orderby;
        endif;
        global $wpdb;
        return " {$wpdb->postmeta}.meta_id DESC ";
    }

    public function get_configured_vendor()
    {
        $OPTIONS = \Bushww\EngageMuse\Mods\LLMConfig::instance()->fieldData['OPTIONS'];
        foreach ([$OPTIONS['vendor'], $OPTIONS['model']] as $key => $params):
            $gotten_option = \Bushww\EngageMuse\Data\Table::instance()->get_config(
                $params['slug'],
                $params['default'],
            );
            if (is_wp_error($gotten_option)) {
                wp_send_json_error($gotten_option, 500);
            }
            $gotten_options[$params['slug']] ??= $gotten_option
                ? \esc_js($gotten_option)
                : $params['default'];
        endforeach;
        $gotten_options[$OPTIONS['key']['ui']['booleanHardcodedKey']] = (bool) defined(
            'ENGAGEMUSE_API_KEY',
        );
        $gotten_options[
            $OPTIONS['key']['ui']['booleanKey']
        ] = (bool) \Bushww\EngageMuse\Data\Table::instance()->has_key;
        unset($gotten_options[$OPTIONS['key']['slug']]);
        return $gotten_options;
    }

    public function get_tokens_report($thismonth = true)
    {
        global $wpdb;
        $meta_log_key = \Bushww\EngageMuse\CPT\AudienceDimensions\Registry::instance()->fieldData[
            'META_LOG'
        ]['key'];
        $template = [
            'input_tokens' => 0,
            'input_tokens_details' => [],
            'output_tokens' => 0,
            'output_tokens_details' => [],
            'total_tokens' => 0,
        ];
        $report = [];

        $earliest_ts = $thismonth ? strtotime('first day of this month, 00:00:00') : 0;

        $logs = wp_cache_get($meta_log_key, \Bushww\EngageMuse\Data\Table::TABLE_NAME);

        if (false === $logs):
            // no WP Core equivalent for retrieving all meta values; ignoring check warning
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
            $logs = $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT `meta_value`
                    FROM {$wpdb->postmeta}
                    WHERE `meta_key` = %s
                    ORDER BY `meta_id` DESC
                ",
                    "$meta_log_key",
                ),
            );
            if (!is_wp_error($logs)):
                wp_cache_set(
                    $meta_log_key,
                    $logs,
                    \Bushww\EngageMuse\Data\Table::TABLE_NAME,
                    \Bushww\EngageMuse\Data\Table::CACHE_EXPIRY,
                );
            endif;
        endif;
        if (!is_array($logs) || !count($logs)):
            return 0;
        endif;

        foreach ($logs as $rawlog):
            $log = maybe_unserialize($rawlog);
            if (gettype($log) !== 'array'):
                continue;
            endif;

            // it's google
            if (isset($log['usageMetadata'])):
                $model = $log['modelVersion'] ?? null;
                $input_tokens = intval($log['usageMetadata']['promptTokenCount'] ?? 0);
                $output_tokens = intval($log['usageMetadata']['candidatesTokenCount'] ?? 0);
                $total_tokens = intval($log['usageMetadata']['totalTokenCount'] ?? 0);
                // it's open ai
            elseif (isset($log['usage'])):
                $model = $log['model'] ?? null;
                $input_tokens = intval($log['usage']['input_tokens'] ?? 0);
                $output_tokens = intval($log['usage']['output_tokens'] ?? 0);
                $total_tokens = intval($log['usage']['total_tokens'] ?? 0);
            else:
                continue;
            endif;
            if (!$model):
                continue;
            endif;

            if (!($log['created_at'] ?? null)):
                continue;
            endif;

            if ($log['created_at'] < $earliest_ts):
                break;
            endif;

            $report[$model] ??= $template;
            $report[$model]['input_tokens'] += $input_tokens;
            $report[$model]['output_tokens'] += $output_tokens;
            $report[$model]['total_tokens'] += $total_tokens;
        endforeach;
        return $report;
    }
}
