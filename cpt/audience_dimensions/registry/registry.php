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
        // names go inside tags in the prompt, so no `<`, `>` or backticks (every save path)
        add_filter('pre_' . $this->fieldData['TAXONOMY'] . '_name', [$this, 'sanitize_term_name']);
        register_taxonomy($this->fieldData['TAXONOMY'], $this->fieldData['POST_TYPES'], [
            'hierarchical' => true,
            // not for public display: no archives, feeds, query vars or sitemaps.
            // The terms exist for the JSON/structured data output and the admin UI.
            'public' => false,
            'publicly_queryable' => false,
            'rewrite' => false,
            'query_var' => false,
            'show_tagcloud' => false,
            'show_ui' => true,
            'show_in_rest' => true,
            'show_admin_column' => false,
            'show_in_nav_menus' => false,
            'show_in_menu' => true,
            'meta_box_sanitize_cb' => 'sanitize_text_field',
            'labels' => array_merge(
                [
                    'name' => $plural_label,
                    'singular_name' => $single_label,
                    'menu_name' => $plural_label,
                    'name_admin_bar' => $plural_label,
                ],
                $this->fieldData['LABELS'],
            ),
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
            'sanitize_callback' => [$this, 'sanitize_explanation'],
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
        $this->register_term_meta();
        // REST readers without the capability don't see the explanation or the confidences
        foreach ($this->fieldData['POST_TYPES'] as $post_type):
            add_filter("rest_prepare_{$post_type}", [$this, 'hide_profile_meta'], 10, 1);
        endforeach;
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

    /**
     * Removes the explanation and the confidence scores from a post's REST response for users
     * without REST_PROFILE_CAPABILITY (e.g. visitors). The post's descriptor terms stay public
     * in REST; only these two aren't.
     *
     * @param \WP_REST_Response $response
     * @return \WP_REST_Response
     */
    public function hide_profile_meta($response)
    {
        if (current_user_can($this->fieldData['REST_PROFILE_CAPABILITY'])):
            return $response;
        endif;
        if (!($response instanceof \WP_REST_Response)):
            return $response;
        endif;
        $data = $response->get_data();
        if (!isset($data['meta']) || !is_array($data['meta'])):
            return $response;
        endif;
        unset(
            $data['meta'][$this->fieldData['META']['key']],
            $data['meta'][$this->fieldData['META_CONFIDENCE']['key']],
        );
        $response->set_data($data);
        return $response;
    }

    /**
     * Term meta for dimensions (top-level terms) and descriptors (child terms)
     */
    public function register_term_meta()
    {
        $taxonomy = $this->fieldData['TAXONOMY'];

        // descriptors: only `true` counts as preferred
        $preferred = $this->fieldData['META_PREFERRED'];
        register_term_meta($taxonomy, $preferred['key'], [
            'description' => $preferred['description'],
            'type' => $preferred['type'],
            'default' => $preferred['default'],
            'show_in_rest' => $preferred['show_in_rest'],
            'sanitize_callback' => 'rest_sanitize_boolean',
            'auth_callback' => [$this, 'auth_descriptor_meta'],
            'single' => true,
        ]);

        // dimensions: read and written by Settings through its own route
        foreach (
            ['META_DIMENSION_SELECTED', 'META_SUBMIT_PREFERRED_ONLY', 'META_DISPLAY_PREFERRED_ONLY']
            as $name
        ):
            $meta = $this->fieldData[$name];
            register_term_meta($taxonomy, $meta['key'], [
                'description' => $meta['description'],
                'type' => $meta['type'],
                'default' => $meta['default'],
                'show_in_rest' => $meta['show_in_rest'],
                'sanitize_callback' => 'rest_sanitize_boolean',
                'single' => true,
            ]);
        endforeach;

        $threshold = $this->fieldData['META_CONFIDENCE_THRESHOLD'];
        register_term_meta($taxonomy, $threshold['key'], [
            'description' => $threshold['description'],
            'type' => $threshold['type'],
            'default' => $threshold['default'],
            'show_in_rest' => $threshold['show_in_rest'],
            'sanitize_callback' => [$this, 'sanitize_confidence_threshold'],
            'single' => true,
        ]);
    }

    /**
     * Meta auth callback: descriptor meta may only be written on child terms.
     * The edit_term capability is still checked by core before this applies.
     */
    public function auth_descriptor_meta($allowed, $meta_key, $term_id)
    {
        if (!$allowed):
            return false;
        endif;
        $term = get_term(intval($term_id), $this->fieldData['TAXONOMY']);
        return $term instanceof \WP_Term && intval($term->parent) > 0;
    }

    /**
     * Plain text: tags removed, `&` kept as-is (React and the admin escape it when shown).
     */
    public function sanitize_explanation($value)
    {
        return sanitize_textarea_field((string) $value);
    }

    /**
     * Clamp to 0–1. Non-numeric values become 0 (show everything).
     */
    public function sanitize_confidence_threshold($value)
    {
        if (!is_numeric($value)):
            return 0.0;
        endif;
        return max(0.0, min(1.0, floatval($value)));
    }

    /**
     * Removes backticks, `<` and `>` from a dimension or descriptor name: the prompt puts
     * names inside XML-style tags, so `<` or `>` could form a tag. Core's `pre_term_name`
     * filters have already escaped them by the time this runs, so both forms are removed.
     */
    public function sanitize_term_name($name)
    {
        return is_string($name)
            ? trim(str_replace(['`', '<', '>', '&lt;', '&gt;'], '', $name))
            : $name;
    }
}
