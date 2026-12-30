<?php

namespace Bushww\EngageMuse\CPT\AudienceDimensions;
use const Bushww\EngageMuse\Common\HOOK_PREFIX as HOOK_PREFIX;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

class Management extends \Bushww\EngageMuse\Common\SingletonAbstract
{
    protected static $_instance = null;
    public $terms_to_set = [];
    public $term_confidences = [];
    protected $configs = [];
    // preferred descriptors per dimension term_id, loaded once per request
    protected $preferred_descriptors = [];
    // a descriptor moved next to one with the same name: ['kept' => term_id, 'duplicate' => term_id]
    protected $pending_merge = null;
    // true while merge_duplicate_descriptor() runs its own term updates
    protected $merging = false;

    public function __construct()
    {
        // after the taxonomy is registered (10), before configs are read (35)
        add_action('init', [$this, 'maybe_upgrade_data'], 20);
        add_action('init', [$this, 'get_configs'], 35);
        add_action('pre_delete_term', [$this, 'delete_children_of_deleted_parent'], 50, 2);
        add_action('created_term', [$this, 'manage_inserted_hierarchy'], 50, 4);
        add_filter('wp_update_term_parent', [$this, 'manage_update_hierarchy'], 50, 5);
        // after the term update and its `edited_{taxonomy}` hooks
        add_action('saved_term', [$this, 'merge_duplicate_descriptor'], 50, 3);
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
                $values['default'] ?? null,
            );
        endforeach;
        // no model saved (e.g. before the LLM Config page is first saved): the vendor's recommended
        if (isset($CONFIGS['model']) && !$this->configs['model']):
            $this->configs[
                'model'
            ] = \Bushww\EngageMuse\Mods\LLMConfig::instance()->recommended_model(
                $this->configs['vendor'] ?? '',
            );
        endif;
        // the taxonomy is the only store for dimensions
        $this->configs['dimensions'] = $this->get_selected_dimensions();
    }

    /**
     * Dimensions (top-level terms) selected for analysis, sorted by name
     *
     * @return array of ['term_id', 'name', 'submit_preferred_only', 'display_preferred_only', 'confidence_threshold']
     */
    public function get_selected_dimensions()
    {
        $fieldData = Registry::instance()->fieldData;
        return $this->get_dimension_records([
            [
                'key' => $fieldData['META_DIMENSION_SELECTED']['key'],
                'value' => '1',
            ],
        ]);
    }

    /**
     * Dimensions (top-level terms) not selected for analysis, sorted by name.
     * Settings uses them to recall a dimension's saved values when it's selected again.
     *
     * @return array of records as in get_selected_dimensions()
     */
    public function get_unselected_dimensions()
    {
        $SELECTED_KEY = Registry::instance()->fieldData['META_DIMENSION_SELECTED']['key'];
        return array_values(
            array_filter($this->get_dimension_records(), function ($dimension) use ($SELECTED_KEY) {
                return !get_term_meta($dimension['term_id'], $SELECTED_KEY, true);
            }),
        );
    }

    /**
     * All dimensions (top-level terms), selected for analysis or not, sorted by name.
     * The public output uses them: a post keeps its descriptors after their dimension
     * is deselected, until it's analyzed again.
     *
     * @return array of records as in get_selected_dimensions()
     */
    public function get_dimensions()
    {
        return $this->get_dimension_records();
    }

    /**
     * Top-level terms sorted by name, as dimension records with their flags
     *
     * @param array|null $meta_query optional get_terms meta_query
     */
    protected function get_dimension_records($meta_query = null)
    {
        $fieldData = Registry::instance()->fieldData;
        $args = [
            'taxonomy' => $fieldData['TAXONOMY'],
            'parent' => 0,
            'hide_empty' => false,
            'orderby' => 'name',
            'order' => 'ASC',
        ];
        if ($meta_query):
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- a site has few dimensions and descriptors, and the result is needed whole
            $args['meta_query'] = $meta_query;
        endif;
        $terms = get_terms($args);
        if (is_wp_error($terms) || !is_array($terms)):
            return [];
        endif;
        return array_values(
            array_map(function ($term) use ($fieldData) {
                $term_id = intval($term->term_id);
                return [
                    'term_id' => $term_id,
                    'name' => wp_specialchars_decode($term->name, ENT_QUOTES),
                    'submit_preferred_only' => (bool) get_term_meta(
                        $term_id,
                        $fieldData['META_SUBMIT_PREFERRED_ONLY']['key'],
                        true,
                    ),
                    'display_preferred_only' => (bool) get_term_meta(
                        $term_id,
                        $fieldData['META_DISPLAY_PREFERRED_ONLY']['key'],
                        true,
                    ),
                    'confidence_threshold' => floatval(
                        get_term_meta(
                            $term_id,
                            $fieldData['META_CONFIDENCE_THRESHOLD']['key'],
                            true,
                        ),
                    ),
                ];
            }, $terms),
        );
    }

    /**
     * Preferred descriptors (child terms with META_PREFERRED true) of a dimension, sorted by name.
     * `indeterminate` is left out: it's always allowed, by its own rule in the prompt
     * and response handling, so it is never part of the admin's preferred list.
     * Cached per request; see clear_preferred_descriptors().
     *
     * @param int $dimension_term_id
     * @return array of ['term_id', 'name']
     */
    public function get_preferred_descriptors($dimension_term_id)
    {
        $dimension_term_id = intval($dimension_term_id);
        if (isset($this->preferred_descriptors[$dimension_term_id])):
            return $this->preferred_descriptors[$dimension_term_id];
        endif;
        $fieldData = Registry::instance()->fieldData;
        $terms = $dimension_term_id
            ? get_terms([
                'taxonomy' => $fieldData['TAXONOMY'],
                'parent' => $dimension_term_id,
                'hide_empty' => false,
                'orderby' => 'name',
                'order' => 'ASC',
                // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- a site has few dimensions and descriptors, and the result is needed whole
                'meta_query' => [
                    [
                        'key' => $fieldData['META_PREFERRED']['key'],
                        'value' => '1',
                    ],
                ],
            ])
            : [];
        $descriptors = [];
        if (!is_wp_error($terms) && is_array($terms)):
            foreach ($terms as $term):
                $name = wp_specialchars_decode($term->name, ENT_QUOTES);
                if (strtolower($name) === $fieldData['INDETERMINATE']):
                    continue;
                endif;
                $descriptors[] = ['term_id' => intval($term->term_id), 'name' => $name];
            endforeach;
        endif;
        $this->preferred_descriptors[$dimension_term_id] = $descriptors;
        return $descriptors;
    }

    public function clear_preferred_descriptors()
    {
        $this->preferred_descriptors = [];
    }

    /**
     * Dimensions with their flags and preferred descriptor names, for Settings
     *
     * @param bool $selected true for the selected dimensions, false for the others
     * @return array of dimension records, each with 'preferred' => [names]
     */
    public function get_dimension_settings($selected = true)
    {
        $dimensions = $selected
            ? $this->get_selected_dimensions()
            : $this->get_unselected_dimensions();
        return array_map(function ($dimension) {
            $dimension['preferred'] = array_column(
                $this->get_preferred_descriptors($dimension['term_id']),
                'name',
            );
            return $dimension;
        }, $dimensions);
    }

    /**
     * Saves the dimensions chosen in Settings (already sanitized and validated).
     * Each one is found by its ID (whatever its name is now; saving never renames it), or else
     * found or created by name as a top-level term, marked selected, and given the fields
     * present in its entry; a missing field leaves that meta unchanged.
     * Dimensions no longer in the list are only deselected; their terms and other meta are kept.
     *
     * @param array $dimensions entries of
     *     { name, term_id?, submit_preferred_only?, display_preferred_only?, confidence_threshold?, preferred? }
     * @return bool false if any term or descriptor could not be saved
     */
    public function save_dimensions($dimensions)
    {
        $fieldData = Registry::instance()->fieldData;
        $previous_ids = array_column($this->get_selected_dimensions(), 'term_id');
        $meta_keys = [
            'submit_preferred_only' => $fieldData['META_SUBMIT_PREFERRED_ONLY']['key'],
            'display_preferred_only' => $fieldData['META_DISPLAY_PREFERRED_ONLY']['key'],
            'confidence_threshold' => $fieldData['META_CONFIDENCE_THRESHOLD']['key'],
        ];

        $ok = true;
        $selected_ids = [];
        foreach ($dimensions as $dimension):
            $term_id =
                $this->existing_dimension_id($dimension['term_id'] ?? 0) ?:
                $this->find_or_create_dimension($dimension['name']);
            if (!$term_id):
                $ok = false;
                continue;
            endif;
            $selected_ids[] = $term_id;
            update_term_meta($term_id, $fieldData['META_DIMENSION_SELECTED']['key'], true);
            foreach ($meta_keys as $field => $meta_key):
                if (array_key_exists($field, $dimension)):
                    update_term_meta($term_id, $meta_key, $dimension[$field]);
                endif;
            endforeach;
            if (array_key_exists('preferred', $dimension)):
                $ok = $this->save_preferred_descriptors($term_id, $dimension['preferred']) && $ok;
            endif;
        endforeach;

        // only deselect when every dimension was saved, so a failed save doesn't empty the list
        if ($ok):
            foreach (array_diff($previous_ids, $selected_ids) as $term_id):
                delete_term_meta($term_id, $fieldData['META_DIMENSION_SELECTED']['key']);
            endforeach;
        endif;
        $this->clear_preferred_descriptors();
        return $ok;
    }

    /**
     * Makes exactly these names the dimension's preferred descriptors: an existing child term
     * (matched by name or slug) is flagged, a new name becomes a child term, and a descriptor
     * left out is set back to proposed (never deleted). `indeterminate` is skipped.
     *
     * @return bool false if any descriptor could not be created
     */
    public function save_preferred_descriptors($dimension_term_id, $names)
    {
        $fieldData = Registry::instance()->fieldData;
        $META_KEY = $fieldData['META_PREFERRED']['key'];
        unset($this->preferred_descriptors[$dimension_term_id]);
        $current_ids = array_column(
            $this->get_preferred_descriptors($dimension_term_id),
            'term_id',
        );

        $ok = true;
        $kept_ids = [];
        foreach ((array) $names as $name):
            if (strtolower($name) === $fieldData['INDETERMINATE']):
                continue;
            endif;
            $term_id = $this->find_or_create_term($name, $dimension_term_id);
            if (!$term_id):
                $ok = false;
                continue;
            endif;
            $kept_ids[] = $term_id;
            update_term_meta($term_id, $META_KEY, true);
        endforeach;

        foreach (array_diff($current_ids, $kept_ids) as $term_id):
            delete_term_meta($term_id, $META_KEY);
        endforeach;
        unset($this->preferred_descriptors[$dimension_term_id]);
        return $ok;
    }

    /**
     * Activation callback, registered after Data\Table::activate (which creates the config table).
     * The plugin's `init` hooks haven't run in the activation request, so load the constants and
     * register the taxonomy before converting.
     */
    public function activate()
    {
        \Bushww\EngageMuse\Data\Table::instance()->initialize_assets();
        if (!\Bushww\EngageMuse\Mods\Settings::instance()->fieldData):
            \Bushww\EngageMuse\Mods\Settings::instance()->initialize_assets();
        endif;
        Registry::instance()->initialize_assets();
        Registry::instance()->register_taxonomy();
        return $this->maybe_upgrade_data();
    }

    /**
     * Runs each data upgrade step above the stored data version, up to DATA_VERSION, in order.
     * The version is stored after each step succeeds, so a step runs once, and a failed step
     * (and the steps after it) retries on a later load.
     *
     * @return bool true if every step needed ran and succeeded
     */
    public function maybe_upgrade_data()
    {
        $table = \Bushww\EngageMuse\Data\Table::instance();
        $TABLE_FD = $table->fieldData;
        $version_option = $TABLE_FD['OPTIONS']['data_version'];
        $stored = intval($table->get_config($version_option['slug'], $version_option['default']));
        $target = intval($TABLE_FD['DATA_VERSION']);
        if ($stored >= $target):
            return false;
        endif;
        foreach ($this->upgrade_steps() as $version => $step):
            if ($version <= $stored || $version > $target):
                continue;
            endif;
            if (true !== call_user_func($step)):
                return false;
            endif;
            $table->insert_or_update_config($version_option['slug'], $version);
            $stored = $version;
        endforeach;
        return $stored >= $target;
    }

    /**
     * Data version => the step that upgrades to it. Each returns true on success.
     */
    protected function upgrade_steps()
    {
        return [
            1 => [$this, 'convert_criteria_to_terms'],
            // the log table: plugin updates don't run the activation hook
            2 => [\Bushww\EngageMuse\Data\Log::instance(), 'create'],
        ];
    }

    /**
     * Data version 1: the taxonomy becomes the only store for dimensions.
     * Creates or finds a dimension term for each name saved in Settings (or the defaults when
     * nothing is saved), marks it selected, then deletes the saved list.
     *
     * @return bool false if any term could not be created; the saved list is then kept
     */
    protected function convert_criteria_to_terms()
    {
        $table = \Bushww\EngageMuse\Data\Table::instance();
        $DIMENSIONS = \Bushww\EngageMuse\Mods\Settings::instance()->fieldData['DIMENSIONS'] ?? null;
        if (!is_array($DIMENSIONS)):
            return false;
        endif;
        $fieldData = Registry::instance()->fieldData;

        // the retired list of names from earlier versions
        $saved = $table->get_config($DIMENSIONS['legacy_slug']);
        $names = is_null($saved) ? [] : maybe_unserialize($saved);
        if (!is_array($names) || !count($names)):
            $names = $DIMENSIONS['default'] ?? [];
        endif;

        $ok = true;
        $selected = 0;
        foreach ((array) $names as $name):
            $name = trim(wp_specialchars_decode((string) $name, ENT_QUOTES));
            if (!strlen($name)):
                continue;
            endif;
            $term_id = $this->find_or_create_dimension($name);
            if (!$term_id):
                $ok = false;
                continue;
            endif;
            update_term_meta($term_id, $fieldData['META_DIMENSION_SELECTED']['key'], true);
            $selected++;
        endforeach;
        // nothing converted (e.g. the defaults didn't load): don't report success
        if (!$selected):
            return false;
        endif;

        if ($ok && !is_null($saved)):
            $table->delete_config($DIMENSIONS['legacy_slug']);
        endif;
        return $ok;
    }

    /**
     * @param int $term_id
     * @return int the ID if it's an existing dimension (top-level term), otherwise 0
     */
    protected function existing_dimension_id($term_id)
    {
        $term_id = intval($term_id);
        $term = $term_id ? get_term($term_id, Registry::instance()->fieldData['TAXONOMY']) : null;
        return $term && !is_wp_error($term) && !intval($term->parent) ? $term_id : 0;
    }

    /**
     * Find a dimension (top-level term) by name or slug, or create it
     *
     * @return int term_id, or 0 on failure
     */
    public function find_or_create_dimension($name)
    {
        return $this->find_or_create_term($name, 0);
    }

    /**
     * Find a term under the parent (0 for dimensions) by name or slug, or create it there
     *
     * @return int term_id, or 0 on failure
     */
    protected function find_or_create_term($name, $parent_id)
    {
        $TAXONOMY = Registry::instance()->fieldData['TAXONOMY'];
        $existing = term_exists($name, $TAXONOMY, $parent_id);
        if (is_array($existing) && isset($existing['term_id'])):
            return intval($existing['term_id']);
        endif;
        $inserted = wp_insert_term($name, $TAXONOMY, ['parent' => $parent_id]);
        if (is_wp_error($inserted)):
            // created by a concurrent request: core returns the existing term_id as error data
            if ($inserted->get_error_code() === 'term_exists'):
                return intval($inserted->get_error_data());
            endif;
            return 0;
        endif;
        return intval($inserted['term_id'] ?? 0);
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
                    // response keys are the selected dimensions' names; others are ignored
                    $dimension_id = $this->get_dimension_id_for_key($key);
                    if ($dimension_id):
                        foreach ((array) $data[$key] as $term_arr):
                            $this->add_term_to_set($term_arr, $dimension_id);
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
            if (is_string($new_meta) && strlen($new_meta)):
                // update_metadata unslashes its value; slash it so backslashes are kept
                update_metadata('post', $post_id, $fieldData['META']['key'], wp_slash($new_meta));
            endif;
            update_metadata(
                'post',
                $post_id,
                $fieldData['META_CONFIDENCE']['key'],
                $this->term_confidences ?? [],
            );
            // when the profile was last saved (Unix time): orders the Dashboard's recent profiles
            update_metadata('post', $post_id, $fieldData['META_PROFILED_AT']['key'], time());
            return true;
        endif;
        return false;
    }

    /**
     * The term_id of the selected dimension a response key names: an exact match first,
     * then ignoring case
     *
     * @return int term_id, or 0 when the key isn't a selected dimension
     */
    protected function get_dimension_id_for_key($key)
    {
        $dimensions = $this->configs['dimensions'] ?? [];
        foreach ([false, true] as $ignore_case):
            foreach ($dimensions as $dimension):
                $matches = $ignore_case
                    ? strtolower($dimension['name']) === strtolower((string) $key)
                    : $dimension['name'] === $key;
                if ($matches):
                    return intval($dimension['term_id']);
                endif;
            endforeach;
        endforeach;
        return 0;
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

    /**
     * Adds one descriptor from the response to the post's terms: an existing child of the
     * dimension (name or slug), or a new child term with no meta (proposed).
     *
     * @param array|string $term_name_or_arr ['descriptor', 'confidence'] or a name
     * @param int $dimension_id the dimension's term_id
     */
    protected function add_term_to_set($term_name_or_arr, $dimension_id)
    {
        $TAXONOMY = Registry::instance()->fieldData['TAXONOMY'];
        $arg_is_array = is_array($term_name_or_arr);
        $term_name = Registry::instance()->sanitize_term_name(
            (string) ($arg_is_array ? $term_name_or_arr['descriptor'] ?? '' : $term_name_or_arr),
        );
        if (!strlen($term_name)):
            return;
        endif;

        $existing_term = $this->get_existing_terms($dimension_id, $term_name);
        $existing_term_array =
            is_array($existing_term) && isset($existing_term['term_id']) ? $existing_term : [];

        if (!$existing_term_array):
            $new_term = wp_insert_term($term_name, $TAXONOMY, ['parent' => $dimension_id]);
            $existing_term_array = is_wp_error($new_term) ? $new_term : (array) $new_term;
            \clean_taxonomy_cache($TAXONOMY);
        endif;
        if (!is_wp_error($existing_term_array) && isset($existing_term_array['term_id'])):
            $term_id = intval($existing_term_array['term_id']);
            $this->terms_to_set[] = $term_id;
            if ($arg_is_array):
                $this->term_confidences["_$term_id"] = $term_name_or_arr['confidence'] ?? null;
            endif;
        endif;
    }

    /**
     * Removes a post's profile: its descriptor terms, explanation, confidence scores and the
     * time it was saved. The meta stays when the terms can't be cleared. Log rows are usage
     * records and are kept.
     */
    public function clear_terms($post_id)
    {
        $fieldData = Registry::instance()->fieldData;
        $result = wp_set_object_terms($post_id, [], $fieldData['TAXONOMY'], false);
        if (is_wp_error($result)) {
            return $result;
        }
        // false also means there was nothing to delete, so the results aren't checked
        delete_post_meta($post_id, $fieldData['META']['key']);
        delete_post_meta($post_id, $fieldData['META_CONFIDENCE']['key']);
        delete_post_meta($post_id, $fieldData['META_PROFILED_AT']['key']);
        /**
         * Fires after a post's profile (its descriptors, explanation and confidence scores)
         * has been deleted
         *
         * @param int $post_id  the ID of the affected post
         */
        do_action(
            // HOOK_PREFIX is correctly prefixed `engagemuse_`, ignoring check warning
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
            HOOK_PREFIX . 'cleared_profile',
            $post_id,
        );
        return $result;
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

    /**
     * Filter hook for `wp_update_term_parent`, on every update path (edit form, REST, WP-CLI).
     * - A dimension (top-level term) always stays at the top level.
     * - `indeterminate` never moves.
     * - A descriptor can't move to the top level, and a grandchild moves up to the
     *   top-level term.
     * - A descriptor may move to another dimension. When that dimension already has a
     *   descriptor with the same name, the two are merged after the update (see
     *   merge_duplicate_descriptor()).
     *
     * @param int $parent_id the requested parent
     * @param int $term_id
     * @param string $taxonomy
     * @param array $parsed_args the update's arguments, including the new name
     * @return int the parent to save
     */
    public function manage_update_hierarchy(
        $parent_id,
        $term_id,
        $taxonomy,
        $parsed_args = [],
        $args = [],
    ) {
        $fieldData = Registry::instance()->fieldData;
        if ($taxonomy != $fieldData['TAXONOMY'] || $this->merging) {
            return $parent_id;
        }

        $previous_term = get_term($term_id, $fieldData['TAXONOMY']);
        if (!$previous_term || is_wp_error($previous_term)):
            return $parent_id;
        endif;
        $previous_parent = intval($previous_term->parent);

        // a dimension never becomes a descriptor
        if (!$previous_parent):
            return 0;
        endif;

        // `indeterminate` stays in its dimension
        $previous_name = wp_specialchars_decode((string) $previous_term->name, ENT_QUOTES);
        if (strtolower(trim($previous_name)) === $fieldData['INDETERMINATE']):
            return $previous_parent;
        endif;

        // does this term have children? then 0
        $children = $this->get_existing_terms($term_id);
        if (is_array($children) && count($children)) {
            return 0;
        }

        // prevent promoting child to parent
        if (!$parent_id):
            return $previous_parent;
        endif;

        // disallow grandchildren
        $parent_id = intval($parent_id);
        $ancestors = get_ancestors($parent_id, $fieldData['TAXONOMY'], 'taxonomy');
        if (is_array($ancestors) && count($ancestors)):
            $parent_id = intval(array_pop($ancestors));
        endif;

        // moving to another dimension that has a descriptor with the same name
        if ($parent_id !== $previous_parent):
            $name = (string) ($parsed_args['name'] ?? $previous_term->name);
            $existing = $this->get_existing_terms($parent_id, $name);
            if (
                is_array($existing) &&
                isset($existing['term_id']) &&
                intval($existing['term_id']) !== intval($term_id)
            ):
                $this->pending_merge = [
                    'kept' => intval($term_id),
                    'duplicate' => intval($existing['term_id']),
                ];
            endif;
        endif;
        return $parent_id;
    }

    /**
     * Action hook for `saved_term`: after a descriptor moved next to one with the same name,
     * the moved term is kept and the other one is merged into it.
     * - Posts with the other term get the kept term instead.
     * - Confidence: a post with both terms keeps the higher score; a post with only the
     *   other term keeps that term's score; a score is never added to a hand-assigned term.
     * - The kept term gets the plain slug (from its name) when either term had it,
     *   otherwise the other term's slug.
     * - The kept term is preferred when either term was.
     */
    public function merge_duplicate_descriptor($term_id, $tt_id, $taxonomy)
    {
        $fieldData = Registry::instance()->fieldData;
        $TAXONOMY = $fieldData['TAXONOMY'];
        if (
            $taxonomy != $TAXONOMY ||
            $this->merging ||
            !$this->pending_merge ||
            $this->pending_merge['kept'] !== intval($term_id)
        ):
            return;
        endif;
        $kept_id = intval($term_id);
        $duplicate_id = $this->pending_merge['duplicate'];
        $this->pending_merge = null;

        $kept = get_term($kept_id, $TAXONOMY);
        $duplicate = get_term($duplicate_id, $TAXONOMY);
        if (!$kept || is_wp_error($kept) || !$duplicate || is_wp_error($duplicate)):
            return;
        endif;

        $this->merging = true;
        $PREFERRED_KEY = $fieldData['META_PREFERRED']['key'];
        $preferred =
            (bool) get_term_meta($kept_id, $PREFERRED_KEY, true) ||
            (bool) get_term_meta($duplicate_id, $PREFERRED_KEY, true);

        $post_ids = get_objects_in_term($duplicate_id, $TAXONOMY);
        if (!is_wp_error($post_ids)):
            foreach ((array) $post_ids as $post_id):
                $this->merge_post_descriptor(intval($post_id), $kept_id, $duplicate_id);
            endforeach;
        endif;

        $duplicate_slug = (string) $duplicate->slug;
        wp_delete_term($duplicate_id, $TAXONOMY);

        $plain_slug = sanitize_title(wp_specialchars_decode((string) $kept->name, ENT_QUOTES));
        // the plain slug if the kept term has it, otherwise the duplicate's (plain or not)
        $slug = $kept->slug === $plain_slug ? $kept->slug : $duplicate_slug;
        if ($slug !== $kept->slug):
            wp_update_term($kept_id, $TAXONOMY, ['slug' => $slug]);
        endif;

        // last, so the slug update's own hooks can't reset it
        if ($preferred):
            update_term_meta($kept_id, $PREFERRED_KEY, true);
        endif;
        $this->merging = false;
    }

    /**
     * One post's part of a merge: the kept term replaces the duplicate, with the confidence
     * rule described in merge_duplicate_descriptor().
     */
    protected function merge_post_descriptor($post_id, $kept_id, $duplicate_id)
    {
        $fieldData = Registry::instance()->fieldData;
        $TAXONOMY = $fieldData['TAXONOMY'];
        $had_kept = is_object_in_term($post_id, $TAXONOMY, $kept_id) === true;
        wp_set_object_terms($post_id, [$kept_id], $TAXONOMY, true);
        wp_remove_object_terms($post_id, [$duplicate_id], $TAXONOMY);

        $CONFIDENCE_KEY = $fieldData['META_CONFIDENCE']['key'];
        $confidences = get_post_meta($post_id, $CONFIDENCE_KEY, true);
        if (!is_array($confidences) || !array_key_exists("_$duplicate_id", $confidences)):
            return;
        endif;
        $duplicate_score = $confidences["_$duplicate_id"];
        $kept_score = $confidences["_$kept_id"] ?? null;
        unset($confidences["_$duplicate_id"]);
        if (!$had_kept):
            $confidences["_$kept_id"] = $duplicate_score;
        elseif (
            is_numeric($kept_score) &&
            is_numeric($duplicate_score) &&
            floatval($duplicate_score) > floatval($kept_score)
        ):
            $confidences["_$kept_id"] = $duplicate_score;
        endif;
        update_metadata('post', $post_id, $CONFIDENCE_KEY, $confidences);
    }
}
