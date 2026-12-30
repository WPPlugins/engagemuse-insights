<?php

namespace Bushww\EngageMuse\CPT\AudienceDimensions;
use const Bushww\EngageMuse\Common\HOOK_PREFIX as HOOK_PREFIX;
use function Bushww\EngageMuse\Common\getBuildPathUrl as getBuildPathUrl;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

class TaxonomyTableAdmin extends \Bushww\EngageMuse\Common\SingletonAbstract
{
    protected static $_instance = null;
    public $assetFile = null;
    public $assetName = null;
    // the term on the Edit screen, set before core renders its parent dropdown
    protected $editing_term = null;

    public function __construct()
    {
        add_action('init', [$this, 'initialize_assets'], 8);
    }

    public function initialize_assets()
    {
        $TAXONOMY = Registry::instance()->fieldData['TAXONOMY'];
        add_action("after-$TAXONOMY-table", [$this, 'add_js_foundation']);
        // the "Preferred" checkbox on the Add Term form and the Edit screen
        add_action("{$TAXONOMY}_add_form_fields", [$this, 'render_add_preferred_field']);
        add_action("{$TAXONOMY}_edit_form_fields", [$this, 'render_edit_preferred_field']);
        add_action("created_{$TAXONOMY}", [$this, 'save_preferred_on_create']);
        add_action("edited_{$TAXONOMY}", [$this, 'save_preferred_on_edit']);
        // the parent dropdown: dimensions and `indeterminate` can't move, descriptors only
        // move between dimensions (the server rule is Management::manage_update_hierarchy)
        add_action("{$TAXONOMY}_pre_edit_form", [$this, 'hide_fixed_parent_field']);
        add_action("{$TAXONOMY}_edit_form_fields", [$this, 'render_fixed_parent_field']);
        add_filter('taxonomy_parent_dropdown_args', [$this, 'filter_parent_dropdown_args'], 10, 3);
        // the "Preferred" column in the term list; the term screen's script saves it via REST
        add_filter("manage_edit-{$TAXONOMY}_columns", [$this, 'add_preferred_column']);
        add_filter("manage_{$TAXONOMY}_custom_column", [$this, 'render_preferred_column'], 10, 3);

        $assetFilePath = getBuildPathUrl('audience_dimensions.asset.php')[0];
        if (file_exists($assetFilePath)):
            $this->assetFile = include $assetFilePath;
            $this->assetName = Registry::instance()->fieldData['UI']['ids']['assetName'];
            add_action('admin_enqueue_scripts', [$this, 'q_assets']);
        endif;
    }

    public function q_assets()
    {
        global $pagenow;
        $screen = get_current_screen();

        if (
            !is_admin() ||
            $pagenow !== 'edit-tags.php' ||
            $screen->id !== 'edit-' . Registry::instance()->fieldData['TAXONOMY']
        ):
            return;
        endif;

        wp_register_script(
            $this->assetName,
            getBuildPathUrl('audience_dimensions.js')[1],
            $this->assetFile['dependencies'],
            $this->assetFile['version'],
            [
                'strategy' => 'defer',
            ],
        );
        wp_enqueue_script($this->assetName);

        if (!file_exists(getBuildPathUrl('style-audience_dimensions.css')[0])):
            return;
        endif;

        wp_register_style(
            $this->assetName,
            getBuildPathUrl('style-audience_dimensions.css')[1],
            [],
            $this->assetFile['version'],
        );
        wp_enqueue_style($this->assetName);
    }

    public function add_js_foundation()
    {
        if (!is_admin()) {
            return;
        } ?>
        <div id="<?php echo esc_attr(
            Registry::instance()->fieldData['UI']['ids']['js_foundation'],
        ); ?>"></div>
        <?php
    }

    /**
     * Add Term form: checked by default. The term screen's script hides it while
     * the parent is "None" (a new dimension).
     */
    public function render_add_preferred_field()
    {
        $fd = Registry::instance()->fieldData;
        $FIELD = $fd['UI']['preferred_field'];
        $IDS = $fd['UI']['ids'];
        ?>
        <div class="form-field" id="<?php echo esc_attr($IDS['preferred_wrap']); ?>">
            <input type="hidden" name="<?php echo esc_attr($FIELD['marker']); ?>" value="1" />
            <label for="<?php echo esc_attr($IDS['preferred_input']); ?>">
                <input type="checkbox" checked
                    id="<?php echo esc_attr($IDS['preferred_input']); ?>"
                    name="<?php echo esc_attr($FIELD['name']); ?>" value="1" />
                <?php echo esc_html($FIELD['label']); ?>
            </label>
            <p class="description"><?php echo esc_html($FIELD['help']); ?></p>
        </div>
        <?php
    }

    /**
     * Edit screen: the descriptor's current status. Not shown for a dimension or `indeterminate`.
     */
    public function render_edit_preferred_field($term)
    {
        if (!$this->accepts_preferred($term)):
            return;
        endif;
        $fd = Registry::instance()->fieldData;
        $FIELD = $fd['UI']['preferred_field'];
        $IDS = $fd['UI']['ids'];
        $preferred = (bool) get_term_meta($term->term_id, $fd['META_PREFERRED']['key'], true);
        ?>
        <tr class="form-field" id="<?php echo esc_attr($IDS['preferred_wrap']); ?>">
            <th scope="row">
                <label for="<?php echo esc_attr($IDS['preferred_input']); ?>">
                    <?php echo esc_html($FIELD['label']); ?>
                </label>
            </th>
            <td>
                <input type="hidden" name="<?php echo esc_attr($FIELD['marker']); ?>" value="1" />
                <input type="checkbox" <?php checked($preferred); ?>
                    id="<?php echo esc_attr($IDS['preferred_input']); ?>"
                    name="<?php echo esc_attr($FIELD['name']); ?>" value="1" />
                <p class="description"><?php echo esc_html($FIELD['help']); ?></p>
            </td>
        </tr>
        <?php
    }

    // `created_{taxonomy}`: only for the Add Term form (core's add-tag nonce)
    public function save_preferred_on_create($term_id)
    {
        if (!$this->verify_form_nonce('_wpnonce_add-tag', 'add-tag')):
            return;
        endif;
        $this->save_preferred($term_id);
    }

    // `edited_{taxonomy}`: only for the Edit screen (core's update-tag nonce)
    public function save_preferred_on_edit($term_id)
    {
        if (!$this->verify_form_nonce('_wpnonce', 'update-tag_' . intval($term_id))):
            return;
        endif;
        $this->save_preferred($term_id);
    }

    /**
     * Writes the checkbox when our field was on the submitted form: checked sets
     * the descriptor preferred, unchecked sets it back to proposed. Other paths
     * (Quick Edit, REST, WP-CLI) don't send the marker and change nothing.
     */
    protected function save_preferred($term_id)
    {
        $fd = Registry::instance()->fieldData;
        $FIELD = $fd['UI']['preferred_field'];
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- verified by the callers
        if (!isset($_POST[$FIELD['marker']])):
            return;
        endif;
        $checked = !empty($_POST[$FIELD['name']]);
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        if (!current_user_can('edit_term', $term_id)):
            return;
        endif;
        $term = get_term($term_id, $fd['TAXONOMY']);
        if (!$this->accepts_preferred($term)):
            return;
        endif;
        if ($checked):
            update_term_meta($term_id, $fd['META_PREFERRED']['key'], true);
        else:
            delete_term_meta($term_id, $fd['META_PREFERRED']['key']);
        endif;
    }

    protected function verify_form_nonce($field, $action)
    {
        if (!isset($_POST[$field])):
            return false;
        endif;
        return (bool) wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[$field])), $action);
    }

    // a descriptor (child term) other than `indeterminate`, which is exempt
    protected function accepts_preferred($term)
    {
        if (!$term instanceof \WP_Term || intval($term->parent) < 1):
            return false;
        endif;
        $name = wp_specialchars_decode($term->name, ENT_QUOTES);
        return strtolower(trim($name)) !== Registry::instance()->fieldData['INDETERMINATE'];
    }

    // a dimension or `indeterminate`, whose parent never changes
    protected function has_fixed_parent($term)
    {
        if (!$term instanceof \WP_Term):
            return false;
        endif;
        if (intval($term->parent) < 1):
            return true;
        endif;
        $name = wp_specialchars_decode($term->name, ENT_QUOTES);
        return strtolower(trim($name)) === Registry::instance()->fieldData['INDETERMINATE'];
    }

    /**
     * `{taxonomy}_pre_edit_form`: remembers the term for the dropdown filter, and hides
     * core's parent row for a dimension or `indeterminate` (core has no filter to remove it).
     */
    public function hide_fixed_parent_field($term)
    {
        $this->editing_term = $term instanceof \WP_Term ? $term : null;
        if (!$this->has_fixed_parent($term)):
            return;
        endif;?>
        <style>.term-parent-wrap { display: none; }</style>
        <?php
    }

    // `{taxonomy}_edit_form_fields`: a read-only line in place of the hidden parent row
    public function render_fixed_parent_field($term)
    {
        if (!$this->has_fixed_parent($term)):
            return;
        endif;
        $fd = Registry::instance()->fieldData;
        $MESSAGES = $fd['UI']['parent_field'];
        $message = intval($term->parent) < 1 ? $MESSAGES['dimension'] : $MESSAGES['indeterminate'];
        ?>
        <tr class="form-field">
            <th scope="row"><?php echo esc_html($fd['LABELS']['parent_item']); ?></th>
            <td><p class="description"><?php echo esc_html($message); ?></p></td>
        </tr>
        <?php
    }

    /**
     * `taxonomy_parent_dropdown_args`: top-level terms (dimensions) only. The Add Term form
     * keeps "None", for adding a dimension; a descriptor's Edit screen has no "None".
     * A dimension's or `indeterminate`'s (hidden) dropdown is left as core builds it.
     */
    public function filter_parent_dropdown_args($args, $taxonomy, $context = 'new')
    {
        if ($taxonomy !== Registry::instance()->fieldData['TAXONOMY']):
            return $args;
        endif;
        if ($context === 'edit' && $this->has_fixed_parent($this->editing_term)):
            return $args;
        endif;
        $args['depth'] = 1;
        if ($context === 'edit'):
            $args['show_option_none'] = '';
        endif;
        return $args;
    }

    // after the Slug column, before Count
    public function add_preferred_column($columns)
    {
        $COLUMN = Registry::instance()->fieldData['UI']['preferred_column'];
        $added = [];
        foreach ((array) $columns as $key => $label):
            $added[$key] = $label;
            if ($key === 'slug'):
                $added[$COLUMN['key']] = esc_html($COLUMN['label']);
            endif;
        endforeach;
        if (!isset($added[$COLUMN['key']])):
            $added[$COLUMN['key']] = esc_html($COLUMN['label']);
        endif;
        return $added;
    }

    /**
     * A checkbox on descriptor rows (not dimensions or `indeterminate`), disabled
     * when the user can't edit the term.
     */
    public function render_preferred_column($content, $column, $term_id)
    {
        $fd = Registry::instance()->fieldData;
        $COLUMN = $fd['UI']['preferred_column'];
        if ($column !== $COLUMN['key']):
            return $content;
        endif;
        $term = get_term($term_id, $fd['TAXONOMY']);
        if (!$this->accepts_preferred($term)):
            return $content;
        endif;
        $preferred = (bool) get_term_meta($term->term_id, $fd['META_PREFERRED']['key'], true);
        return sprintf(
            '<input type="checkbox" %s="%d" aria-label="%s" %s %s />',
            esc_attr($COLUMN['data_attribute']),
            intval($term->term_id),
            esc_attr($COLUMN['label'] . ': ' . wp_specialchars_decode($term->name, ENT_QUOTES)),
            checked($preferred, true, false),
            disabled(!current_user_can('edit_term', $term->term_id), true, false),
        );
    }
}
