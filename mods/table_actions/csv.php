<?php

namespace Bushww\EngageMuse\Mods;
use const Bushww\EngageMuse\Common\HOOK_PREFIX as HOOK_PREFIX;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

include_once 'actions_table.php';

class CSV extends \Bushww\EngageMuse\Common\SingletonAbstract
{
    protected static $_instance = null;
    public $error_message = null;
    const EMPTY_INDICATOR = '--';
    const NONCENAME = 'bwwcsva7ffec23da';
    private $nonceval = null;

    public function __construct()
    {
        $this->nonceval = __FILE__ . get_current_user_id();
        add_action('admin_menu', [$this, 'register_hidden_submenu'], 60);
        add_action('admin_init', [$this, 'output'], 60);
    }

    public function register_hidden_submenu()
    {
        add_submenu_page(
            'nobody',
            '&nbsp;',
            '&nbsp;',
            TableActions::instance()->fieldData['CAPABILITIES'],
            TableActions::instance()->fieldData['CSV']['slug'],
            [$this, 'null_page'],
        );
    }

    public function link_to_csv(array $filters)
    {
        return wp_nonce_url(
            add_query_arg(
                array_merge($filters, [
                    'page' => TableActions::instance()->fieldData['CSV']['slug'],
                ]),
                admin_url('admin.php'),
            ),
            $this->nonceval,
            self::NONCENAME,
        );
    }

    public function assemble_query()
    {
        if (!is_user_logged_in() || !isset($_GET[self::NONCENAME])):
            die();
        endif;
        if (
            !\wp_verify_nonce(
                sanitize_text_field(wp_unslash($_GET[self::NONCENAME])),
                $this->nonceval,
            )
        ):
            die();
        endif;
        $assembled_query = (new ActionsTable())->get_dimension_list_query($_GET);
        $assembled_query['posts_per_page'] = -1;
        unset($assembled_query['paged']);

        return $assembled_query;
    }

    public function output()
    {
        global $pagenow;
        $_CSV = TableActions::instance()->fieldData['CSV'];
        $_CPT = \Bushww\EngageMuse\CPT\AudienceDimensions\Registry::instance()->fieldData;
        $_TAXONOMY = $_CPT['TAXONOMY'];
        if (
            $pagenow !== 'admin.php' ||
            sanitize_text_field(
                wp_unslash(
                    // nonce inappropriate here; need to verify current page, so ignoring check warning
                    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                    $_GET['page'] ?? '',
                ),
            ) !== $_CSV['slug']
        ) {
            return;
        }

        $assembled_query = $this->assemble_query();
        $q = new \WP_Query($assembled_query);

        $posts = $q->get_posts();
        if (is_wp_error($posts)):
            $this->error_message = $posts->get_error_message();
            return;
        endif;

        $filename =
            TableActions::instance()->fieldData['CSV']['filename_prefix'] .
            gmdate('Y-m-d@H-i-s') .
            '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);

        $output = fopen('php://output', 'w');

        /**
         * Filters the column headers for the output CSV file
         *
         * @param $headers  The column header names
         */
        $csv_headers = apply_filters(
            // HOOK_PREFIX is correctly prefixed `engagemuse_`, ignoring check warning
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
            HOOK_PREFIX . 'csv_headers',
            [
                $_CSV['headers']['ID'],
                $_CSV['headers']['title'],
                $_CSV['headers']['created'],
                $_CSV['headers']['modified'],
                $_CSV['headers']['status'],
                $_CSV['headers']['dimension'],
                $_CSV['headers']['descriptor'],
                $_CSV['headers']['confidence'],
                // last, so filters that read columns by position keep working
                $_CSV['headers']['preferred'],
            ],
        );

        fputcsv($output, $csv_headers);

        foreach ($posts as $post):
            $rowdata = [
                'ID' => $post->ID,
                'title' => $post->post_title,
                'created' => $post->post_date,
                'modified' => $post->post_modified,
                'status' => $post->post_status,
            ];
            $descriptor_terms = wp_get_post_terms($post->ID, $_TAXONOMY, ['orderby' => 'parent']);
            $confidences = get_metadata(
                'post',
                $post->ID,
                \Bushww\EngageMuse\CPT\AudienceDimensions\Registry::instance()->fieldData[
                    'META_CONFIDENCE'
                ]['key'],
                true,
            );
            // prettier-ignore
            if ($descriptor_terms):
                foreach ($descriptor_terms as $term):
                    if (!$term->parent) {
                        continue;
                    }
                    $parent = get_term_by('id', $term->parent, $_TAXONOMY);
                    if (!$parent || is_wp_error($parent)) {
                        continue;
                    }
                    $confidence = $confidences["_{$term->term_id}"] ?? self::EMPTY_INDICATOR;
                    // names are stored HTML-escaped (`&amp;`); the CSV is plain text
                    $dimension_name = wp_specialchars_decode($parent->name, ENT_QUOTES);
                    $descriptor_name = wp_specialchars_decode($term->name, ENT_QUOTES);
                    $preferred = $this->preferred_value($term, $descriptor_name, $_CPT);

                    /**
                     * Filters the column values for each row in output CSV file,
                     * when profile data exists
                     *
                     * @param array $rowdata    Values to output, should correspond to headers
                     */
                    $row = apply_filters(
                        // HOOK_PREFIX is correctly prefixed `engagemuse_`, ignoring check warning
                        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
                        HOOK_PREFIX . 'csv_with_profile',
                        [
                            $rowdata['ID'],
                            $rowdata['title'],
                            $rowdata['created'],
                            $rowdata['modified'],
                            $rowdata['status'],
                            $dimension_name,
                            $descriptor_name,
                            $confidence,
                            $preferred,
                        ],
                    );
                    fputcsv($output, $row);
                endforeach;
                /**
                 * Filters the column values for each row in output CSV file,
                 * when profile data does not exist
                 *
                 * @param array $rowdata    Values to output, should correspond to headers
                 */
            else:
                $row = apply_filters(
                    // HOOK_PREFIX is correctly prefixed `engagemuse_`, ignoring check warning
                    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
                    HOOK_PREFIX . 'csv_without_profile', [
                        $rowdata['ID'],
                        $rowdata['title'],
                        $rowdata['created'],
                        $rowdata['modified'],
                        $rowdata['status'],
                        self::EMPTY_INDICATOR,
                        self::EMPTY_INDICATOR,
                        self::EMPTY_INDICATOR,
                        self::EMPTY_INDICATOR,
                    ]);
                fputcsv($output, $row);
            endif;
        endforeach;

        // No WP core equivalent to fopen('php://output'), so ignoring check error
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        fclose($output);

        die();
    }

    /**
     * The Preferred column: Yes or No, or the empty indicator for `indeterminate`,
     * which is never preferred or proposed
     */
    protected function preferred_value($term, $descriptor_name, $cpt_field_data)
    {
        if (strtolower(trim($descriptor_name)) === $cpt_field_data['INDETERMINATE']):
            return self::EMPTY_INDICATOR;
        endif;
        $values = TableActions::instance()->fieldData['CSV']['values'];
        return get_term_meta(intval($term->term_id), $cpt_field_data['META_PREFERRED']['key'], true)
            ? $values['yes']
            : $values['no'];
    }

    public function null_page()
    {
        ?>
        <div class="wrap <?php echo esc_attr(\Bushww\EngageMuse\Common\ROOT_CLASSNAME); ?>">
            <p><strong>Error: </strong><?php echo esc_html($this->error_message); ?></p>
            <p><button type="button" class="button" onclick="window.history.go(-1)">← Go back</button></p>
        </div>
        <?php
    }
}
