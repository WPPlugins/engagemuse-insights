<?php

namespace Bushww\EngageMuse\CPT\AudienceDimensions;
use const Bushww\EngageMuse\Common\HOOK_PREFIX as HOOK_PREFIX;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

class Management extends \Bushww\EngageMuse\Common\SingletonAbstract
{
    protected static $_instance = null;
    public $existing_parents = [];
    public $terms_to_set = [];
    public $term_confidences = [];
    protected $configs = [];

    public function __construct()
    {
        add_action('init', [$this, 'get_configs'], 35);
        add_action('init', [$this, 'get_existing_parents'], 50);
        add_action('pre_delete_term', [$this, 'delete_children_of_deleted_parent'], 50, 2);
        add_action('created_term', [$this, 'manage_inserted_hierarchy'], 50, 4);
        add_filter('wp_update_term_parent', [$this, 'manage_update_hierarchy'], 50, 3);
    }

    public function __get($name)
    {
        if ($name === 'configs'):
            /**
             * Filters the configs retrieved from the configs database
             *
             * @param array $configs    all retrieved configs
             */
            return apply_filters(
                // HOOK_PREFIX is correctly prefixed `engagemuse_`, ignoring check warning
                // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
                HOOK_PREFIX . 'get_configs',
                $this->configs,
            );
        endif;
    }

    public function get_configs()
    {
        $OPTIONS = \Bushww\EngageMuse\Mods\Settings::instance()->fieldData['OPTIONS'];
        $slug_configs = \Bushww\EngageMuse\Mods\Settings::instance()->read_settings();
        foreach ($OPTIONS as $key => $values):
            $this->configs[$key] = $slug_configs[$values['slug']];
        endforeach;
        $CONFIGS = \Bushww\EngageMuse\Mods\LLMConfig::instance()->fieldData['OPTIONS'];
        foreach ($CONFIGS as $key => $values):
            $this->configs[$key] = \Bushww\EngageMuse\Data\Table::instance()->get_config(
                $values['slug'],
                $values['default'],
            );
        endforeach;
    }

    public function set_terms_and_meta($post_id, $data)
    {
        $fieldData = Registry::instance()->fieldData;
        $this->terms_to_set = [];
        $this->term_confidences = [];
        $new_meta = null;
        foreach (array_keys($data) as $key):
            switch ($key):
                case $fieldData['RESPONSE_META_KEY']:
                    $new_meta = $data[$fieldData['RESPONSE_META_KEY']];
                    break;
                default:
                    if (in_array($key, $this->configs['dimensions'])):
                        foreach ((array) $data[$key] as $term_arr):
                            $this->add_term_to_set($term_arr, $key);
                        endforeach;
                    endif;
                    break;
            endswitch;
        endforeach;
        if (count($this->terms_to_set)):
            wp_set_object_terms(
                $post_id,
                $this->terms_to_set,
                Registry::instance()->fieldData['TAXONOMY'],
                false,
            );
            if (strlen($new_meta)):
                update_metadata('post', $post_id, $fieldData['META']['key'], $new_meta);
            endif;
            update_metadata(
                'post',
                $post_id,
                $fieldData['META_CONFIDENCE']['key'],
                $this->term_confidences ?? [],
            );
            return true;
        endif;
        return false;
    }

    /**
     * Get terms under parent (or parents only), optionally return matching term
     *
     * @param int $parent_id - ID of parent. If 0, then return top terms only
     * @param int $name - Name to match. If not null, then return the matching term if it exists
     * @return array of term objects, or array of ['term_id' => "NNN", 'term_taxonomy_id' => "NNN"] if $name is provided
     */
    public function get_existing_terms($parent_id = 0, $name = null)
    {
        $terms = (array) get_terms([
            'taxonomy' => Registry::instance()->fieldData['TAXONOMY'],
            'parent' => $parent_id,
            'hide_empty' => false,
        ]);
        if (!$name):
            return $terms;
        else:
            return term_exists($name, Registry::instance()->fieldData['TAXONOMY'], $parent_id);
        endif;
    }

    public function get_existing_parents()
    {
        $this->existing_parents = $this->get_existing_terms(0);
    }

    public function get_matching_parent($parent_name)
    {
        if (is_wp_error($this->existing_parents)) {
            return null;
        }
        $match = array_find($this->existing_parents, function ($term, $key) use ($parent_name) {
            $slug = sanitize_title($parent_name);
            return $term->slug === htmlspecialchars($slug);
        });
        if ($match && !is_wp_error($match)) {
            return $match;
        }
        $new_parent = (object) wp_insert_term(
            $parent_name,
            Registry::instance()->fieldData['TAXONOMY'],
            [
                'parent' => 0,
            ],
        );
        $this->get_existing_parents();
        return $new_parent;
    }

    protected function add_term_to_set($term_name_or_arr, $parent_name)
    {
        $existing_term = null;
        $parent_term = $this->get_matching_parent($parent_name);
        if (!$parent_term || is_wp_error($parent_term)) {
            return;
        }
        $arg_is_array = gettype($term_name_or_arr) === 'array';
        $term_name = $arg_is_array ? $term_name_or_arr['descriptor'] : $term_name_or_arr;
        $existing_term = $this->get_existing_terms($parent_term->term_id, $term_name);

        $existing_term_array =
            is_array($existing_term) && isset($existing_term['term_id']) ? $existing_term : [];

        if (!$existing_term_array):
            $new_term = wp_insert_term($term_name, Registry::instance()->fieldData['TAXONOMY'], [
                'parent' => $parent_term->term_id,
            ]);
            $existing_term_array = is_wp_error($new_term) ? $new_term : (array) $new_term;
            \clean_taxonomy_cache(Registry::instance()->fieldData['TAXONOMY']);
        endif;
        if (!is_wp_error($existing_term_array) && isset($existing_term_array['term_id'])):
            $term_id = intval($existing_term_array['term_id']);
            $this->terms_to_set[] = $term_id;
            if ($arg_is_array):
                $this->term_confidences["_$term_id"] = $term_name_or_arr['confidence'];
            endif;
        endif;
    }

    public function clear_terms($post_id)
    {
        return wp_set_object_terms(
            $post_id,
            [],
            Registry::instance()->fieldData['TAXONOMY'],
            false,
        );
        /**
         * Fires after profile taxonomy data has been deleted from a post
         *
         * @param int $post_id  the ID of the affected post
         */
        do_action(
            // HOOK_PREFIX is correctly prefixed `engagemuse_`, ignoring check warning
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
            HOOK_PREFIX . 'cleared_profile',
            $post_id,
        );
    }

    // action hook for 'pre_delete_term'
    public function delete_children_of_deleted_parent($term_id, $taxonomy)
    {
        if ($taxonomy != Registry::instance()->fieldData['TAXONOMY']) {
            return;
        }
        $children = $this->get_existing_terms($term_id);
        if (!is_array($children) || !count($children)) {
            return;
        }
        foreach ($children as $child):
            wp_delete_term($child->term_id, Registry::instance()->fieldData['TAXONOMY']);
        endforeach;
    }

    // action hook for 'created_term'
    public function manage_inserted_hierarchy($term_id, $tt_id, $taxonomy, $args)
    {
        if ($taxonomy != Registry::instance()->fieldData['TAXONOMY']) {
            return;
        }

        if (!($args['parent'] ?? 0)):
            return;
        endif;
        $ancestors = get_ancestors(
            intval($args['parent']),
            Registry::instance()->fieldData['TAXONOMY'],
            'taxonomy',
        );

        if (!is_array($ancestors) || !count($ancestors)):
            return;
        endif;
        $topmost_id = array_pop($ancestors);
        wp_update_term($term_id, Registry::instance()->fieldData['TAXONOMY'], [
            'parent' => $topmost_id,
        ]);
    }

    // filter hook for wp_update_term_parent
    public function manage_update_hierarchy($parent_id, $term_id, $taxonomy)
    {
        if ($taxonomy != Registry::instance()->fieldData['TAXONOMY']) {
            return $parent_id;
        }

        // does this term have children? then 0
        $children = $this->get_existing_terms($term_id);
        if (is_array($children) && count($children)) {
            return 0;
        }

        // prevent promoting child to parent
        if (!$parent_id):
            $previous_term = get_term($term_id, Registry::instance()->fieldData['TAXONOMY']);

            if (!$previous_term):
                return $parent_id;
            endif;
            if ($previous_term->parent):
                return $previous_term->parent;
            endif;
        endif;

        // disallow grandchildren
        $ancestors = get_ancestors(
            intval($parent_id),
            Registry::instance()->fieldData['TAXONOMY'],
            'taxonomy',
        );
        if (!is_array($ancestors) || !count($ancestors)):
            return $parent_id;
        endif;
        $topmost_id = array_pop($ancestors);
        return $topmost_id;
    }
}
