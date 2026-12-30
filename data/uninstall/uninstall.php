<?php

namespace Bushww\EngageMuse\Data;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

/**
 * Deletes the plugin's data when it's deleted (uninstall.php). On a network, each site's data,
 * then the user meta, which the sites share. With ENGAGEMUSE_KEEP_PROFILES_ON_UNINSTALL, the
 * profile data stays: the audience_dimensions terms with their post assignments, their term
 * meta and the post meta. The plugin isn't loaded during uninstall: uninstall.php loads only
 * Table, Log and this class.
 */
class Uninstall extends \Bushww\EngageMuse\Common\SingletonAbstract
{
    protected static $_instance = null;
    const KEEP_PROFILES_CONSTANT = 'ENGAGEMUSE_KEEP_PROFILES_ON_UNINSTALL';
    // the fieldData each part of the plugin keeps its keys in, relative to the plugin folder
    const FIELD_DATA = [
        'cpt' => 'cpt/audience_dimensions/Constants/fieldData.php',
        'aiquery' => 'mods/aiquery/Constants/fieldData.php',
        'dashboard' => 'mods/dashboard/Constants/fieldData.php',
    ];
    private $fieldData = [];

    public function run()
    {
        $keep_profiles = $this->keep_profiles();
        if (is_multisite()):
            foreach ($this->site_ids() as $site_id):
                switch_to_blog($site_id);
                $this->uninstall_site($keep_profiles);
                restore_current_blog();
            endforeach;
        else:
            $this->uninstall_site($keep_profiles);
        endif;
        $this->delete_user_meta();
    }

    public function keep_profiles()
    {
        return defined(self::KEEP_PROFILES_CONSTANT) && constant(self::KEEP_PROFILES_CONSTANT);
    }

    /**
     * Every site of the network (get_sites() returns 100 by default)
     */
    public function site_ids()
    {
        return get_sites(['number' => 0, 'fields' => 'ids']);
    }

    /**
     * The current site's data
     */
    public function uninstall_site($keep_profiles)
    {
        global $wpdb;
        $table = Table::instance();
        $table->initialize_assets();
        $table->drop();
        delete_option($table->fieldData['SITE_OPTIONS']['table_created']['slug']);

        $log = Log::instance();
        $log->deactivate();
        // Ignoring checks:
        //      DirectQuery, NoCaching: the plugin's own log table, dropped once
        //      SchemaChange: uninstall removes the table
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
        $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $log->table_name()));

        if ($keep_profiles):
            return;
        endif;
        $this->delete_terms();
        foreach ($this->term_meta_keys() as $key):
            delete_metadata('term', 0, $key, '', true);
        endforeach;
        foreach ($this->post_meta_keys() as $key):
            delete_post_meta_by_key($key);
        endforeach;
    }

    /**
     * Deletes every audience_dimensions term. The taxonomy isn't registered while the plugin
     * isn't loaded, so it's registered here for wp_delete_term(), which also removes each term's
     * post assignments and term meta.
     */
    public function delete_terms()
    {
        $taxonomy = $this->fieldData('cpt')['TAXONOMY'];
        if (!taxonomy_exists($taxonomy)):
            register_taxonomy(
                $taxonomy,
                [],
                [
                    'hierarchical' => true,
                    'public' => false,
                    'rewrite' => false,
                    'query_var' => false,
                ],
            );
        endif;
        $term_ids = get_terms([
            'taxonomy' => $taxonomy,
            'hide_empty' => false,
            'fields' => 'ids',
        ]);
        if (is_wp_error($term_ids)):
            return;
        endif;
        foreach ($term_ids as $term_id):
            wp_delete_term($term_id, $taxonomy);
        endforeach;
    }

    public function term_meta_keys()
    {
        $CPT = $this->fieldData('cpt');
        return [
            $CPT['META_PREFERRED']['key'],
            $CPT['META_DIMENSION_SELECTED']['key'],
            $CPT['META_SUBMIT_PREFERRED_ONLY']['key'],
            $CPT['META_DISPLAY_PREFERRED_ONLY']['key'],
            $CPT['META_CONFIDENCE_THRESHOLD']['key'],
        ];
    }

    public function post_meta_keys()
    {
        $CPT = $this->fieldData('cpt');
        return [
            $CPT['META']['key'],
            $CPT['META_CONFIDENCE']['key'],
            $CPT['META_PROFILED_AT']['key'],
            $this->fieldData('aiquery')['RAW_EXCHANGE']['key'],
        ];
    }

    public function user_meta_keys()
    {
        return [
            $this->fieldData('cpt')['USERMETA']['key'],
            $this->fieldData('dashboard')['META']['suppress_welcome']['key'],
        ];
    }

    /**
     * UI preferences, always deleted. Users are shared by a network's sites: deleted once.
     */
    public function delete_user_meta()
    {
        foreach ($this->user_meta_keys() as $key):
            delete_metadata('user', 0, $key, '', true);
        endforeach;
    }

    private function fieldData($part)
    {
        if (!isset($this->fieldData[$part])):
            $this->fieldData[$part] = json_decode(
                include plugin_dir_path(dirname(__DIR__)) . self::FIELD_DATA[$part],
                true,
            );
        endif;
        return $this->fieldData[$part];
    }
}
