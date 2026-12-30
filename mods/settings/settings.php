<?php

namespace Bushww\EngageMuse\Mods;
use function Bushww\EngageMuse\Common\getBuildPathUrl as getBuildPathUrl;
use const Bushww\EngageMuse\Common\HOOK_PREFIX as HOOK_PREFIX;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

class Settings extends \Bushww\EngageMuse\Common\SingletonAbstract
{
    protected static $_instance = null;
    public $fieldData = null;
    public $assetFile = null;
    public $assetName = null;
    private $nonceval = null;
    const SLUG = 'settings';

    public function __construct()
    {
        add_action('init', [$this, 'initialize_assets'], 8);
        add_action('admin_menu', [$this, 'register_submenu'], 40);

        $this->nonceval = __FILE__ . get_current_user_id();
        add_action('rest_api_init', [$this, 'register_rest']);
    }

    public function initialize_assets()
    {
        $this->fieldData = json_decode(
            include plugin_dir_path(__FILE__) . 'Constants/fieldData.php',
            true,
        );

        $assetFilePath = getBuildPathUrl(self::SLUG . '.asset.php')[0];
        if (file_exists($assetFilePath)):
            $this->assetFile = include $assetFilePath;
            $this->assetName = $this->fieldData['SLUG'] . '-asset';
            add_action('admin_enqueue_scripts', [$this, 'q_assets']);
        endif;
    }

    public function register_submenu()
    {
        add_submenu_page(
            Dashboard::instance()->fieldData['SLUG'],
            $this->fieldData['PAGE_TITLE'],
            $this->fieldData['MENU_TITLE'],
            $this->fieldData['CAPABILITIES'],
            $this->fieldData['SLUG'],
            [$this, 'menu_panel'],
        );
    }

    public function menu_panel()
    {
        ?>
            <div class="wrap <?php echo esc_attr(\Bushww\EngageMuse\Common\ROOT_CLASSNAME); ?>">
                <h1><?php echo esc_html($this->fieldData['PAGE_TITLE']); ?></h1>
                <div id="settings-app">
                    <span>Settings have not loaded</span>
                </div>
                <?php wp_nonce_field($this->nonceval, $this->fieldData['NONCENAME'], false); ?>
            </div>
        <?php
    }

    public function q_assets()
    {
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
            getBuildPathUrl('settings.js')[1],
            $this->assetFile['dependencies'],
            $this->assetFile['version'],
            [
                'strategy' => 'defer',
            ],
        );
        wp_enqueue_script($this->assetName);

        if (!file_exists(getBuildPathUrl('style-settings.css')[0])) {
            return;
        }
        wp_register_style(
            $this->assetName,
            getBuildPathUrl('style-settings.css')[1],
            [],
            $this->assetFile['version'],
        );
        wp_enqueue_style($this->assetName);
    }

    /**
     * Cleans the dimensions payload: an array of
     * { name, submit_preferred_only, display_preferred_only, confidence_threshold, preferred: [names] }.
     * Blank names are dropped and duplicate names (ignoring case) merged, keeping the first.
     * Fields missing from an entry stay missing, so the save leaves them unchanged.
     *
     * @param mixed $criteria
     * @return array of dimension entries; empty when nothing usable was sent
     */
    public function sanitize_criteria($criteria)
    {
        if (!is_array($criteria)):
            return [];
        endif;
        $sanitized = [];
        foreach (array_values($criteria) as $entry):
            if (!is_array($entry)):
                continue;
            endif;
            $name = $this->sanitize_name($entry['name'] ?? '');
            $lower = strtolower($name);
            if (!strlen($name) || isset($sanitized[$lower])):
                continue;
            endif;
            $dimension = ['name' => $name];
            // a saved dimension's ID: it may have been renamed since the page loaded
            $term_id = is_scalar($entry['term_id'] ?? null) ? intval($entry['term_id']) : 0;
            if ($term_id > 0):
                $dimension['term_id'] = $term_id;
            endif;
            foreach (['submit_preferred_only', 'display_preferred_only'] as $flag):
                if (array_key_exists($flag, $entry)):
                    $dimension[$flag] = rest_sanitize_boolean($entry[$flag]);
                endif;
            endforeach;
            if (array_key_exists('confidence_threshold', $entry)):
                $dimension[
                    'confidence_threshold'
                ] = \Bushww\EngageMuse\CPT\AudienceDimensions\Registry::instance()->sanitize_confidence_threshold(
                    $entry['confidence_threshold'],
                );
            endif;
            if (array_key_exists('preferred', $entry)):
                $preferred = [];
                foreach ((array) $entry['preferred'] as $descriptor):
                    $descriptor = $this->sanitize_name($descriptor);
                    if (strlen($descriptor)):
                        $preferred[strtolower($descriptor)] ??= $descriptor;
                    endif;
                endforeach;
                $dimension['preferred'] = array_values($preferred);
            endif;
            $sanitized[$lower] = $dimension;
        endforeach;
        return array_values($sanitized);
    }

    private function sanitize_name($name)
    {
        return is_scalar($name) ? trim(sanitize_text_field((string) $name)) : '';
    }

    public function sanitize_wordlimit($limit)
    {
        return intval($limit);
    }

    public function sanitize_string_boolean($boolstring)
    {
        return $boolstring === 'true' ? 'true' : 'false';
    }

    public function register_rest()
    {
        $REST = $this->fieldData['REST'];
        register_rest_route("{$REST['namespace']}/{$REST['version']}", $REST['route'], [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'rest_read'],
                'permission_callback' => [$this, 'rest_permission_callback'],
                'show_in_index' => false,
            ],
            [
                'methods' => \WP_REST_Server::EDITABLE,
                'callback' => [$this, 'rest_update'],
                'permission_callback' => [$this, 'rest_permission_callback'],
                'show_in_index' => false,
            ],
        ]);
    }
    public function rest_permission_callback()
    {
        return current_user_can($this->fieldData['CAPABILITIES']);
    }
    public function read_settings()
    {
        $OPTIONS = $this->fieldData['OPTIONS'];
        $settings = [];
        foreach (array_keys($OPTIONS) as $key):
            $gotten = \Bushww\EngageMuse\Data\Table::instance()->get_config(
                $OPTIONS[$key]['slug'],
                $OPTIONS[$key]['default'],
            );
            if (is_wp_error($gotten)):
                wp_send_json_error($gotten, 500);
            else:
                $settings[$OPTIONS[$key]['slug']] = $this->decode_entities(
                    maybe_unserialize($gotten),
                );
            endif;
        endforeach;
        return $settings;
    }
    /**
     * REST read: the config-table options plus the dimensions from the taxonomy: the selected
     * ones, and the others (read-only) so a dimension selected again recalls its saved values
     */
    public function rest_read()
    {
        $DIMENSIONS = $this->fieldData['DIMENSIONS'];
        $management = \Bushww\EngageMuse\CPT\AudienceDimensions\Management::instance();
        $settings = $this->read_settings();
        $settings[$DIMENSIONS['slug']] = $management->get_dimension_settings(true);
        $settings[$DIMENSIONS['available_slug']] = $management->get_dimension_settings(false);
        return $settings;
    }

    public function rest_update($req)
    {
        $settings = $req->get_params();
        $ERRORS = $this->fieldData['ERRORS'];
        $DIMENSIONS = $this->fieldData['DIMENSIONS'];
        if (
            !\wp_verify_nonce(
                \sanitize_text_field(\wp_unslash($settings[$this->fieldData['NONCENAME']] ?? '')),
                $this->nonceval,
            )
        ):
            return $this->rest_error('invalid_nonce', $ERRORS['invalid_nonce'], 403);
        endif;

        // validate before writing anything, so a refused request changes nothing
        $dimensions = null;
        if (array_key_exists($DIMENSIONS['slug'], $settings)):
            $dimensions = $this->sanitize_criteria($settings[$DIMENSIONS['slug']]);
            if (!count($dimensions)):
                return $this->rest_error(
                    'dimensions_required',
                    $ERRORS['dimensions_required'],
                    400,
                );
            endif;
            if (count($dimensions) > intval($DIMENSIONS['ui']['limit'])):
                return $this->rest_error('dimensions_limit', $ERRORS['dimensions_limit'], 400);
            endif;
        endif;

        foreach ($this->fieldData['OPTIONS'] as $key => $defs):
            $slug = $defs['slug'];
            $sanitizer = [$this, $defs['sanitize_callback']];

            if (!isset($settings[$slug])) {
                continue;
            }
            $res = \Bushww\EngageMuse\Data\Table::instance()->insert_or_update_config(
                $slug,
                maybe_serialize(call_user_func($sanitizer, $settings[$slug])),
            );
            if (!$res || is_wp_error($res)):
                return $this->rest_error('option_save_failed', $ERRORS['option_save_failed'], 500);
            endif;
        endforeach;

        if (
            !is_null($dimensions) &&
            !\Bushww\EngageMuse\CPT\AudienceDimensions\Management::instance()->save_dimensions(
                $dimensions,
            )
        ):
            return $this->rest_error(
                'dimensions_save_failed',
                $ERRORS['dimensions_save_failed'],
                500,
            );
        endif;

        return ['success' => true];
    }

    private function rest_error($code, $message, $status)
    {
        return new \WP_Error(HOOK_PREFIX . $code, $message, ['status' => $status]);
    }

    private function decode_entities($value)
    {
        if (is_array($value)) {
            return array_map([$this, 'decode_entities'], $value);
        }
        if (is_string($value)) {
            return wp_specialchars_decode($value, ENT_QUOTES);
        }
        return $value;
    }
}
