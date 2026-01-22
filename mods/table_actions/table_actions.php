<?php

namespace Bushww\EngageMuse\Mods;
use function Bushww\EngageMuse\Common\getBuildPathUrl as getBuildPathUrl;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

include_once 'actions_table.php';

class TableActions extends \Bushww\EngageMuse\Common\SingletonAbstract
{
    protected static $_instance = null;
    public $fieldData = null;
    public $termTree = [];
    public $assetFile = null;
    public $assetName = null;
    const SLUG = 'table_actions';
    const NONCENAME = 'bwwpsa7f2';
    public $nonceval = null;

    public function __construct()
    {
        $this->nonceval = __FILE__ . get_current_user_id();
        add_action('init', [$this, 'initialize_assets'], 8);
        add_action('admin_menu', [$this, 'register_submenu'], 30);
        add_action('init', [$this, 'getTermTree']);
    }

    public function initialize_assets()
    {
        $this->fieldData = json_decode(
            include plugin_dir_path(__FILE__) . 'Constants/fieldData.php',
            true,
        );
        $this->fieldData['OPTIONS']['key'] = \Bushww\EngageMuse\Data\table::instance()->fieldData[
            'OPTIONS'
        ]['key'];

        $assetFilePath = getBuildPathUrl(self::SLUG . '.asset.php')[0];
        if (file_exists($assetFilePath)):
            $this->assetFile = include $assetFilePath;
            $this->assetName = $this->fieldData['SLUG'] . '-asset';
            add_action('admin_enqueue_scripts', [$this, 'q_assets']);
        endif;
    }

    public function getTermTree()
    {
        $dimensions = get_terms([
            'taxonomy' => \Bushww\EngageMuse\CPT\AudienceDimensions\Registry::instance()->fieldData[
                'TAXONOMY'
            ],
            'hide_empty' => false,
            'parent' => 0,
            'orderby' => 'name',
            'order' => 'desc',
        ]);

        $usedTerms = get_terms([
            'taxonomy' => \Bushww\EngageMuse\CPT\AudienceDimensions\Registry::instance()->fieldData[
                'TAXONOMY'
            ],
            'hide_empty' => false,
            'orderby' => 'name',
            'order' => 'asc',
        ]);

        $idTree = [];
        foreach ($usedTerms as $term):
            if (!isset($idTree[$term->parent])) {
                $idTree[$term->parent] = [];
            }
            $idTree[$term->parent][$term->name] = $term->term_id;
        endforeach;
        foreach (array_keys($idTree) as $key):
            $determ = array_find($dimensions, function ($term) use ($key) {
                return $term->term_id === $key;
            });
            if ($determ) {
                $this->termTree[$determ->name] = $idTree[$key];
            }
        endforeach;
        ksort($this->termTree);
    }

    public function register_submenu()
    {
        add_submenu_page(
            Dashboard::instance()->fieldData['SLUG'],
            $this->fieldData['PAGE_TITLE'],
            $this->fieldData['MENU_TITLE'],
            $this->fieldData['CAPABILITIES'],
            $this->fieldData['SLUG'],
            [$this, 'submenu_panel'],
        );
    }

    public function submenu_panel()
    {
        $FILTERS = $this->fieldData['FILTERS'];
        $classNames = \Bushww\EngageMuse\CPT\AudienceDimensions\Registry::instance()->fieldData[
            'UI'
        ]['classNames'];
        $mainActionsTable = new ActionsTable();
        $mainActionsTable->prepare_items();

        $filtered = [];

        if (
            wp_verify_nonce(
                sanitize_text_field(wp_unslash($_GET[self::NONCENAME] ?? '')),
                $this->nonceval,
            )
        ):
            $filtered = [
                $FILTERS['exists']['name'] => sanitize_text_field(
                    wp_unslash($_GET[$FILTERS['exists']['name']] ?? null),
                ),
                $FILTERS['categories']['name'] => sanitize_text_field(
                    wp_unslash($_GET[$FILTERS['categories']['name']] ?? null),
                ),
                $FILTERS['tags']['name'] => sanitize_text_field(
                    wp_unslash($_GET[$FILTERS['tags']['name']] ?? null),
                ),
                's' => sanitize_text_field(wp_unslash($_GET['s'] ?? null)),
            ];
        endif;
        ?>
        <div class="wrap <?php echo esc_attr(\Bushww\EngageMuse\Common\ROOT_CLASSNAME); ?>">
            <h1><?php echo esc_html($this->fieldData['PAGE_TITLE']); ?></h1>
            <div id="<?php echo esc_attr($this->fieldData['UI']['ids']['scaffold']); ?>">
                <form id="<?php echo esc_attr($FILTERS['id']); ?>">
                    <input type="hidden" name="page" value="<?php echo esc_attr(
                        $this->fieldData['SLUG'],
                    ); ?>" />
                    <?php wp_nonce_field(
                        esc_html($this->nonceval),
                        esc_html(self::NONCENAME),
                        false,
                        true,
                    ); ?>
                    <section id="<?php echo esc_attr(
                        $this->fieldData['UI']['ids']['filters'],
                    ); ?>" class="<?php echo esc_attr($classNames['StyledSection']); ?>">
                        <h2 class="<?php echo esc_attr($classNames['StyledH2']); ?>">
                            <span><?php esc_html_e('Filters', 'engagemuse-insights'); ?></span>
                            <a 
                                class="button button-secondary"
                                href="<?php echo esc_url(
                                    add_query_arg(
                                        [
                                            'page' => $this->fieldData['SLUG'],
                                        ],
                                        admin_url('admin.php'),
                                    ),
                                ); ?>"><?php esc_html_e('Clear', 'engagemuse-insights'); ?>
                            </a>
                        </h2>
                        <div class="<?php echo esc_attr($classNames['StyledSectionBody']); ?>">
                            <table class="<?php echo esc_attr($classNames['StyledTable']); ?>">
                            <tbody>
                            <tr>
                            <td>
                                <label for="<?php echo esc_attr($FILTERS['exists']['name']); ?>">
                                    <?php echo esc_html($FILTERS['label']); ?></label>
                            </td>
                            <td>
                                <select 
                                    name="<?php echo esc_attr($FILTERS['exists']['name']); ?>" 
                                    id="<?php echo esc_attr($FILTERS['exists']['name']); ?>" 
                                    onchange="document.querySelector('form#<?php echo esc_attr(
                                        $FILTERS['id'],
                                    ); ?>').submit()">
                                    <?php
                                    foreach ($FILTERS['exists']['options'] as $val => $label):
                                        printf(
                                            '<option %s value="%s">%s</option>',
                                            isset($filtered[$FILTERS['exists']['name']]) &&
                                            $filtered[$FILTERS['exists']['name']] === $val
                                                ? 'selected'
                                                : '',
                                            esc_html($val),
                                            esc_html($label),
                                        );
                                    endforeach;
                                    foreach ($this->termTree as $determName => $values):
                                        printf(
                                            '<optgroup label="%s">' . PHP_EOL,
                                            esc_attr($determName),
                                        );
                                        foreach ($values as $key => $val):
                                            printf(
                                                '<option %s value="%s">%s</option>' . PHP_EOL,
                                                isset($filtered[$FILTERS['exists']['name']]) &&
                                                $filtered[$FILTERS['exists']['name']] === "$val"
                                                    ? 'selected'
                                                    : '',
                                                esc_attr($val),
                                                '&nbsp;&nbsp;' . esc_html($key),
                                            );
                                        endforeach;
                                        echo '</optgroup>' . PHP_EOL;
                                    endforeach;
                                    ?>
                                </select>
                            </td>
                            <td rowspan="2" style="vertical-align: middle">
                                <?php $mainActionsTable->search_box(
                                    esc_html($FILTERS['search']['label']),
                                    $FILTERS['search']['id'],
                                ); ?>
                            </td>

                            </tr>

                            <tr>
                            <td>
                                <label for="<?php echo esc_attr(
                                    $FILTERS['categories']['name'],
                                ); ?>">
                                <?php echo esc_html($FILTERS['categories']['label']); ?></label>
                            </td>
                            <td>
                                <?php wp_dropdown_categories([
                                    'show_option_all' => 'All Categories',
                                    'hide_if_empty' => false,
                                    'hide_empty' => false,
                                    'orderby' => 'name',
                                    'hierarchical' => true,
                                    'echo' => true,
                                    'name' => $FILTERS['categories']['name'],
                                    'id' => $FILTERS['categories']['name'],
                                    'selected' => $filtered[$FILTERS['categories']['name']] ?? null,
                                ]); ?>
                            </td>
                            </tr>

                            <tr>
                            <td>
                                <label for="<?php echo esc_attr($FILTERS['tags']['name']); ?>">
                                <?php echo esc_html($FILTERS['tags']['label']); ?></label>
                            </td>
                            <td>
                                <?php wp_dropdown_categories([
                                    'taxonomy' => 'post_tag',
                                    'show_option_all' => 'All Tags',
                                    'hide_if_empty' => false,
                                    'hide_empty' => false,
                                    'orderby' => 'name',
                                    'echo' => true,
                                    'name' => $FILTERS['tags']['name'],
                                    'id' => $FILTERS['tags']['name'],
                                    'selected' => $filtered[$FILTERS['tags']['name']] ?? null,
                                ]); ?>
                            </td>
                            <td>
                                <span id="<?php echo esc_attr(
                                    $this->fieldData['UI']['ids']['csv'],
                                ); ?>">
                                    <a class="button" href="<?php echo esc_url(
                                        CSV::instance()->link_to_csv($filtered),
                                    ); ?>" style="width:100%"><?php echo esc_html(
    $this->fieldData['CSV']['label'],
); ?></a>
                                </span>
                            </td>
                            </tr>

                            </tbody>
                            </table>
                        </div>
                    </section>
                </form>

                <div id="<?php echo esc_attr($this->fieldData['UI']['ids']['app']); ?>"></div>

                <form method="POST" id="<?php echo esc_attr(
                    $this->fieldData['UI']['ids']['bulk'],
                ); ?>"><?php $mainActionsTable->display(); ?>
                    <?php wp_nonce_field(
                        esc_html($this->nonceval),
                        esc_html(self::NONCENAME),
                        false,
                        true,
                    ); ?>                
                </form>
            </div>
        </div>
        <?php \Bushww\EngageMuse\Mods\Aiquery::instance()->emit_nonce();
    }
    public function q_assets()
    {
        if (!current_user_can($this->fieldData['CAPABILITIES'])) {
            return false;
        }
        $self_id =
            sanitize_title(Dashboard::instance()->fieldData['MENU_TITLE']) .
            '_page_' .
            $this->fieldData['SLUG'];
        $current_screen = get_current_screen();
        if ($current_screen->id !== $self_id):
            return;
        endif;

        wp_enqueue_style('wp-components');
        wp_register_script(
            $this->assetName,
            getBuildPathUrl('table_actions.js')[1],
            $this->assetFile['dependencies'],
            $this->assetFile['version'],
            [
                'strategy' => 'defer',
                'in_footer' => true,
            ],
        );
        wp_enqueue_script($this->assetName);
        if (!file_exists(getBuildPathUrl('style-table_actions.css')[0])) {
            return;
        }
        wp_register_style(
            $this->assetName,
            getBuildPathUrl('style-table_actions.css')[1],
            [],
            $this->assetFile['version'],
        );
        wp_enqueue_style($this->assetName);
    }
}
