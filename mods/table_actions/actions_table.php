<?php

namespace Bushww\EngageMuse\Mods;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

if (!class_exists('WP_List_Table')):
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
endif;

class ActionsTable extends \WP_List_Table
{
    public $fieldData = null;
    public $activeQuery = null;

    public function __construct()
    {
        parent::__construct([
            'singular' => __('action', 'engagemuse-insights'),
            'plural' => __('actions', 'engagemuse-insights'),
            'ajax' => true,
        ]);
    }

    public function initialize_assets()
    {
        if ($this->fieldData) {
            return;
        }
        $this->fieldData = TableActions::instance()->fieldData;
        $this->do_bulk_actions();
    }

    public function get_columns()
    {
        $this->initialize_assets();
        $heads = $this->fieldData['TABLE']['heads'];
        return [
            'cb' => '<input type="checkbox" name="action[]" value="%s">',
            'post_title' => $heads['title'],
            'post_status' => $heads['post_status'],
            'segments' => $heads['profile'],
        ];
    }

    public function column_default($item, $column_name)
    {
        return $item[$column_name];
    }

    public function column_cb($item)
    {
        $ui = $this->fieldData['UI'];
        return sprintf(
            '<input type="checkbox" name="action[]" value="%s" class="%s" data-%s="%s">',
            $item['ID'],
            $ui['classNames']['checkbox'],
            $ui['dataAttributes']['postid'],
            $item['ID'],
        );
    }
    public function column_post_title($item)
    {
        $TAXONOMY = \Bushww\EngageMuse\CPT\AudienceDimensions\Registry::instance()->fieldData[
            'TAXONOMY'
        ];
        $TABLE = $this->fieldData['TABLE'];

        $actions = [
            'edit' => sprintf(
                '<a href="%s"aria-label="%s">%s</a>',
                add_query_arg(
                    [
                        'action' => 'edit',
                        'post' => $item['ID'],
                    ],
                    admin_url('post.php'),
                ),
                esc_attr($TABLE['links']['edit'] . ' ' . $item['post_title']),
                $TABLE['links']['edit'],
            ),
            'view' => sprintf(
                '<a href="%s" rel="bookmark" aria-label="%s">%s</a>',
                get_permalink($item['ID']),
                esc_attr($TABLE['links']['view'] . ' ' . $item['post_title']),
                $TABLE['links']['view'],
            ),
        ];
        if (count($item[$TAXONOMY])):
            $actions['explanation'] = sprintf(
                '<button type="button" data-postid="%s" class="button-link %s" aria-label="%s">%s</a>',
                $item['ID'],
                $TABLE['classNames']['explanation'],
                esc_attr($TABLE['links']['explanation'] . ' for ' . $item['post_title']),
                $TABLE['links']['explanation'],
            );
        endif;
        return sprintf(
            '%1$s %2$s',
            "<strong>{$item['post_title']}</strong>",
            $this->row_actions($actions),
        );
    }
    public function column_segments($item)
    {
        return sprintf(
            '<div class="%s" data-postid="%s"></div>',
            $this->fieldData['UI']['classNames']['profileCell'],
            $item['ID'],
        );
    }

    public function get_dimension_list_query($params)
    {
        $this->initialize_assets();
        $FILTERS = $this->fieldData['FILTERS'];
        $QUERY = $this->fieldData['QUERY'];
        $TAXONOMY = \Bushww\EngageMuse\CPT\AudienceDimensions\Registry::instance()->fieldData[
            'TAXONOMY'
        ];
        $assembled_query = [
            'posts_per_page' => $QUERY['per_page'],
            'post_type' => 'post',
            'post_status' => $QUERY['statuses'],
        ];
        $q_args = [$FILTERS['exists']['name'], 'paged', 's', 'cat', 'tag_id'];

        foreach ($q_args as $arg):
            $val = isset($params[$arg]) ? sanitize_text_field($params[$arg]) : '';
            if (!$val) {
                continue;
            }
            $query_part = [];
            switch ($arg):
                case $FILTERS['exists']['name']:
                    if (is_numeric($val)):
                        $query_part = [
                            'tax_query' => [
                                [
                                    'taxonomy' => $TAXONOMY,
                                    'terms' => intval($val),
                                ],
                            ],
                        ];
                    elseif (strpos($val, ',')):
                        $query_part = [
                            'tax_query' => [
                                [
                                    'taxonomy' => $TAXONOMY,
                                    'terms' => array_map('intval', explode(',', $val)),
                                ],
                            ],
                        ];
                    else:
                        $query_part = [
                            'tax_query' => [
                                [
                                    'taxonomy' => $TAXONOMY,
                                    'operator' => $val,
                                ],
                            ],
                        ];
                    endif;
                    break;
                default:
                    $query_part = [
                        $arg => $val,
                    ];
                    break;
            endswitch;
            $assembled_query = array_merge($assembled_query, $query_part);
        endforeach;

        return $assembled_query;
    }

    public function prepare_items()
    {
        $TAXONOMY = \Bushww\EngageMuse\CPT\AudienceDimensions\Registry::instance()->fieldData[
            'TAXONOMY'
        ];
        $this->_column_headers = [
            $this->get_columns(),
            [], // hidden
            [], // sortable
        ];

        if (
            wp_verify_nonce(
                sanitize_text_field(wp_unslash($_GET[TableActions::NONCENAME] ?? '')),
                TableActions::instance()->nonceval,
            )
        ):
            $assembled_query = $this->get_dimension_list_query($_GET);
        else:
            $assembled_query = $this->get_dimension_list_query([]);
        endif;

        $this->activeQuery = new \WP_Query($assembled_query);

        $this->items = [];
        foreach ((array) $this->activeQuery->get_posts() as $post):
            $this->items[] = [
                'ID' => intval($post->ID),
                'post_title' => esc_html($post->post_title),
                'post_status' => ucfirst(esc_html($post->post_status)),
                $TAXONOMY => array_map(function ($term) {
                    return $term->term_id;
                }, (array) wp_get_post_terms($post->ID, $TAXONOMY)),
            ];
        endforeach;

        $this->set_pagination_args([
            'total_items' => $this->activeQuery->found_posts,
            'per_page' => 10,
        ]);
    }

    public function get_bulk_actions()
    {
        $actions = $this->fieldData['TABLE']['actions'];
        return array_combine(
            array_map(function ($key) use ($actions) {
                return $actions[$key]['value'];
            }, array_keys($actions)),
            array_map(function ($key) use ($actions) {
                return $actions[$key]['label'];
            }, array_keys($actions)),
        );
    }

    public function do_bulk_actions()
    {
        $action = $this->current_action();
        if (!$action) {
            return;
        }
        if (
            !wp_verify_nonce(
                sanitize_text_field(wp_unslash($_POST[TableActions::NONCENAME] ?? '')),
                TableActions::instance()->nonceval,
            )
        ):
            return;
        endif;
        if (
            $this->fieldData['TABLE']['actions']['clear']['value'] ===
            sanitize_text_field(wp_unslash($_POST['action2'] ?? 'x'))
        ):
            foreach ((array) $action as $post_id):
                if (!is_numeric($post_id)) {
                    continue;
                }
                \Bushww\EngageMuse\CPT\AudienceDimensions\Management::instance()->clear_terms(
                    intval($post_id),
                );
            endforeach;
        endif;
    }
}
