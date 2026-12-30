<?php

namespace Bushww\EngageMuse\Data;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

class Lookups extends \Bushww\EngageMuse\Common\SingletonAbstract
{
    protected static $_instance = null;
    public $fieldData = null;

    /**
     * The posts whose profiles were saved most recently (newest first), by META_PROFILED_AT.
     * Only posts that still have a profile (any audience_dimensions term), of the analyzed post
     * types and the batch page's statuses.
     *
     * @return int[] post IDs
     */
    public function get_recent_profile_ids($count = 5)
    {
        $fieldData = \Bushww\EngageMuse\CPT\AudienceDimensions\Registry::instance()->fieldData;
        $query = new \WP_Query([
            'post_type' => $fieldData['POST_TYPES'],
            'post_status' => \Bushww\EngageMuse\Mods\TableActions::instance()->fieldData['QUERY'][
                'statuses'
            ],
            'posts_per_page' => $count,
            'fields' => 'ids',
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            'meta_key' => $fieldData['META_PROFILED_AT']['key'],
            'orderby' => 'meta_value_num',
            'order' => 'DESC',
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
            'tax_query' => [
                [
                    'taxonomy' => $fieldData['TAXONOMY'],
                    'operator' => 'EXISTS',
                ],
            ],
            'no_found_rows' => true,
            'ignore_sticky_posts' => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ]);
        return array_map('intval', $query->posts);
    }

    public function get_configured_vendor()
    {
        $LLMConfig = \Bushww\EngageMuse\Mods\LLMConfig::instance();
        $OPTIONS = $LLMConfig->fieldData['OPTIONS'];
        $vendor = '';
        foreach ([$OPTIONS['vendor'], $OPTIONS['model']] as $key => $params):
            $gotten_option = \Bushww\EngageMuse\Data\Table::instance()->get_config(
                $params['slug'],
                $params['default'] ?? null,
            );
            if (is_wp_error($gotten_option)) {
                wp_send_json_error($gotten_option, 500);
            }
            $value = $gotten_option;
            if (!$value):
                // no model saved: the vendor's recommended
                $value =
                    $params['slug'] === $OPTIONS['model']['slug']
                        ? $LLMConfig->recommended_model($vendor)
                        : $params['default'] ?? null;
            endif;
            if ($params['slug'] === $OPTIONS['vendor']['slug'] && is_string($value)):
                $vendor = $value;
            endif;
            $gotten_options[$params['slug']] ??= $value ? \esc_js($value) : $value;
        endforeach;
        $gotten_options[$OPTIONS['key']['ui']['booleanHardcodedKey']] = (bool) defined(
            'ENGAGEMUSE_API_KEY',
        );
        $gotten_options[
            $OPTIONS['key']['ui']['booleanKey']
        ] = (bool) \Bushww\EngageMuse\Data\Table::instance()->has_key;
        $gotten_options[
            $OPTIONS['key']['ui']['booleanUnreadableKey']
        ] = (bool) \Bushww\EngageMuse\Data\Table::instance()->key_unreadable;
        unset($gotten_options[$OPTIONS['key']['slug']]);
        return $gotten_options;
    }

    /**
     * Tokens used per LLM, from the llm_request log: this month (from the 1st, in the site's
     * time zone) or all time. Grouped by vendor and the model sent, so Free and a key of one's
     * own stay apart and a model's dated snapshots count together. Calls that reported no
     * tokens (e.g. refused before the vendor counted any) are left out. Rows outlive deleted
     * posts, so those are included.
     *
     * @return array "vendor|model" => [vendor, model, input_tokens, output_tokens, total_tokens]
     */
    public function get_tokens_report($thismonth = true)
    {
        $LOG = \Bushww\EngageMuse\Mods\Aiquery::instance()->fieldData['LOG'];
        $FIELDS = $LOG['FIELDS'];
        $Log = \Bushww\EngageMuse\Data\Log::instance();

        $args = [];
        if ($thismonth):
            $args['since'] = (new \DateTimeImmutable(
                'first day of this month 00:00:00',
                wp_timezone(),
            ))->getTimestamp();
        endif;
        $records = $Log->query($LOG['key'], $args);
        if (is_wp_error($records)):
            $Log->report($records);
            return [];
        endif;

        $report = [];
        foreach ($records as $record):
            $fields = $record[$Log->fieldData['RECORD']['fields']];
            $input = $fields[$FIELDS['input_tokens']] ?? null;
            $output = $fields[$FIELDS['output_tokens']] ?? null;
            if (is_null($input) && is_null($output)):
                continue;
            endif;
            $vendor = (string) ($fields[$FIELDS['vendor']] ?? '');
            $model = (string) ($fields[$FIELDS['model_sent']] ?? ($fields[$FIELDS['model']] ?? ''));
            $key = "{$vendor}|{$model}";
            $report[$key] ??= [
                'vendor' => $vendor,
                'model' => $model,
                'input_tokens' => 0,
                'output_tokens' => 0,
                'total_tokens' => 0,
            ];
            $report[$key]['input_tokens'] += intval($input);
            $report[$key]['output_tokens'] += intval($output);
            $report[$key]['total_tokens'] += intval($input) + intval($output);
        endforeach;
        return $report;
    }
}
