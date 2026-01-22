<?php

namespace Bushww\EngageMuse\CPT\AudienceDimensions;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

class Registry extends \Bushww\EngageMuse\Common\SingletonAbstract
{
    protected static $_instance = null;
    public $fieldData = null;

    public function __construct()
    {
        add_action('init', [$this, 'initialize_assets'], 8);
        add_action('init', [$this, 'register_taxonomy']);
        add_action('init', [$this, 'register_meta']);
        add_action('admin_menu', [$this, 'hide_menu_conditionally']);
    }

    public function initialize_assets()
    {
        if ($this->fieldData) {
            return;
        }
        $this->fieldData = json_decode(
            include plugin_dir_path(dirname(__FILE__)) . 'Constants/fieldData.php',
            true,
        );
    }

    public function register_taxonomy()
    {
        $single_label = $this->fieldData['LABEL_SINGLE'];
        $plural_label = $this->fieldData['LABEL_PLURAL'];
        register_taxonomy($this->fieldData['TAXONOMY'], $this->fieldData['POST_TYPES'], [
            'hierarchical' => true,
            'public' => true,
            'show_in_rest' => true,
            'show_admin_column' => false,
            'show_in_nav_menus' => false,
            // menu may be hidden if no posts are analyzed, see hide_menu_conditionally()
            'show_in_menu' => true,
            'meta_box_sanitize_cb' => 'sanitize_text_field',
            'labels' => [
                'name' => $plural_label,
                'singular_name' => $single_label,
                'menu_name' => $plural_label,
                'name_admin_bar' => $plural_label,
                'add_new' => 'Add New',
                'add_new_item' => "Add New $single_label",
                'new_item' => "New $single_label",
                'edit_item' => "Edit $single_label",
                'view_item' => "View $single_label",
                'all_items' => "All $plural_label",
                'search_items' => "Search $plural_label",
                'not_found' => "No $plural_label found",
                'not_found_in_trash' => "No $plural_label found in trash",
            ],
            'show_in_graphql' => true,
            'graphql_single_name' => lcfirst(
                str_replace([' ', ':'], '', ucwords($single_label, ' ')),
            ),
            'graphql_plural_name' => lcfirst(
                str_replace([' ', ':'], '', ucwords($plural_label, ' ')),
            ),
        ]);
    }

    public function register_meta()
    {
        register_meta('post', $this->fieldData['META']['key'], [
            'description' => $this->fieldData['META']['description'],
            'type' => $this->fieldData['META']['type'],
            'default' => wp_json_encode($this->fieldData['META']['default']),
            'show_in_rest' => $this->fieldData['META']['show_in_rest'],
            'sanitize_callback' => function ($value) {
                return wp_kses($value, 'post');
            },
            'single' => true,
        ]);
        register_meta('post', $this->fieldData['META_LOG']['key'], [
            'description' => $this->fieldData['META_LOG']['description'],
            'type' => $this->fieldData['META_LOG']['type'],
            'default' => wp_json_encode($this->fieldData['META_LOG']['default']),
            'show_in_rest' => $this->fieldData['META_LOG']['show_in_rest'],
            'sanitize_callback' => function ($value) {
                return map_deep($value, function ($val) {
                    return wp_kses($val, 'post');
                });
            },
            'single' => true,
        ]);
        register_meta('post', $this->fieldData['META_CONFIDENCE']['key'], [
            'description' => $this->fieldData['META_CONFIDENCE']['description'],
            'type' => $this->fieldData['META_CONFIDENCE']['type'],
            'default' => $this->fieldData['META_CONFIDENCE']['default'],
            'show_in_rest' => $this->fieldData['META_CONFIDENCE']['show_in_rest'],
            'sanitize_callback' => function ($values) {
                $sanitized = [];
                foreach ($values as $key => $value):
                    $sanitized[$key] = floatval($value);
                endforeach;
                return $sanitized;
            },
            'single' => true,
        ]);
        register_meta('user', $this->fieldData['USERMETA']['key'], [
            'description' => $this->fieldData['USERMETA']['description'],
            'type' => $this->fieldData['USERMETA']['type'],
            'default' => $this->fieldData['USERMETA']['default'],
            'show_in_rest' => is_user_logged_in(),
            'sanitize_callback' => function ($value, $name = 'null', $type = 'null') {
                return boolval($value);
            },
            'single' => true,
        ]);
    }

    public function hide_menu_conditionally()
    {
        if (!taxonomy_exists($this->fieldData['TAXONOMY'])):
            return;
        endif;
        $has_dimension = get_terms([
            'taxonomy' => $this->fieldData['TAXONOMY'],
            'hide_empty' => true,
            'number' => 1,
            'fields' => 'ids',
        ]);
        if (!is_array($has_dimension) || !count($has_dimension)):
            remove_submenu_page(
                'edit.php',
                'edit-tags.php?taxonomy=' . $this->fieldData['TAXONOMY'],
            );
        endif;
    }
}
