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

    public function sanitize_criteria($criteria)
    {
        return array_map(function ($criterion) {
            return sanitize_text_field($criterion);
        }, $criteria);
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
                'callback' => [$this, 'read_settings'],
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
    public function rest_update($req)
    {
        $settings = $req->get_params();
        if (
            !\wp_verify_nonce(
                \sanitize_text_field(\wp_unslash($settings[$this->fieldData['NONCENAME']])),
                $this->nonceval,
            )
        ):
            wp_send_json_error('Could not confirm request validity.', 403);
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
            if (!$res):
                wp_send_json_error('Failed to update settings: ' . $slug, 500);
            elseif (is_wp_error($res)):
                wp_send_json_error($res, 500);
            endif;
        endforeach;

        wp_send_json_success();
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
