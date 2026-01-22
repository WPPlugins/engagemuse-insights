<?php

namespace Bushww\EngageMuse\CPT\AudienceDimensions;
use const Bushww\EngageMuse\Common\HOOK_PREFIX as HOOK_PREFIX;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

class Output extends \Bushww\EngageMuse\Common\SingletonAbstract
{
    protected static $_instance = null;

    public function __construct()
    {
        add_action('wp_head', [$this, 'output_scripts']);
    }

    public function generate_json()
    {
        $post_id = get_the_ID();
        $terms = wp_get_object_terms($post_id, Registry::instance()->fieldData['TAXONOMY']);
        if (is_wp_error($terms) || !count($terms)) {
            return;
        }
        $dimensions_terms = Management::instance()->get_existing_terms(0);
        $dimensions = [];
        foreach ($dimensions_terms as $term):
            $dimensions["{$term->term_id}"] = $term->name;
        endforeach;
        $audient = [
            '@type' => 'PeopleAudience',
            '@id' => get_permalink() . '#audience',
            'audienceType' => Registry::instance()->fieldData['JSON']['audienceType'],
            'additionalProperty' => [],
        ];
        foreach ($terms as $term):
            if (!$term->parent) {
                continue;
            }
            if (strtolower($term->name) === 'indeterminate') {
                continue;
            }
            $audient['additionalProperty'][] = [
                '@type' => 'PropertyValue',
                'name' => esc_js($dimensions["{$term->parent}"]),
                'value' => esc_js($term->name),
            ];
        endforeach;
        usort($audient['additionalProperty'], function ($a, $b) {
            return $a['name'] < $b['name'] ? -1 : 1;
        });

        /**
         * Filters the generated JSON
         *
         * @param string $encoded_json  The generated JSON
         * @param int $post_id          The ID of the affected post
         */
        return apply_filters(
            // HOOK_PREFIX is correctly prefixed `engagemuse_`, ignoring check warning
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
            HOOK_PREFIX . 'generated_json',
            wp_json_encode(
                [
                    '@context' => 'https://schema.org',
                    '@graph' => [
                        [
                            '@type' => 'Article',
                            '@id' => \get_the_permalink() . '#article',
                            'audience' => $audient,
                        ],
                    ],
                ],
                JSON_HEX_TAG,
            ),
            $post_id,
        );
    }

    public function output_scripts()
    {
        if (get_post_type() !== 'post' || !is_single()) {
            return;
        }

        $OPTIONS = \Bushww\EngageMuse\Mods\Settings::instance()->fieldData['OPTIONS'];
        $slug_configs = \Bushww\EngageMuse\Mods\Settings::instance()->read_settings();

        $show_schema = ($slug_configs[$OPTIONS['show_schema']['slug']] ?? 'false') === 'true';
        $show_json = ($slug_configs[$OPTIONS['show_json']['slug']] ?? 'false') === 'true';

        if (!$show_schema && !$show_json) {
            return;
        }

        $json = $this->generate_json();

        if ($show_schema):
            wp_print_inline_script_tag($json, [
                'type' => 'application/ld+json',
            ]);
        endif;
        if ($show_json):
            wp_print_inline_script_tag(
                sprintf(
                    'var %s = %s',
                    esc_js(Registry::instance()->fieldData['JSON']['variableName']),
                    $json,
                ),
            );
        endif;
    }
}
