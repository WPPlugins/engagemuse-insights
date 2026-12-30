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

    /**
     * The visibility rule: whether a descriptor appears in the public outputs (the JSON-LD
     * and JSON in wp_head) on a post. Admin views are unfiltered. All must be true:
     * - it isn't `indeterminate` (dropped even beside other descriptors, which are judged
     *   on their own);
     * - it's preferred, if the dimension has `display_preferred_only`;
     * - its score in the post's confidence map is >= the dimension's `confidence_threshold`,
     *   or it has no score (assigned by hand).
     *
     * @param object $term the descriptor (a child term)
     * @param array $dimension its dimension's record (Management::get_dimensions())
     * @param array $confidences the post's confidence map, keyed `_<term_id>`
     * @return bool
     */
    public function is_public_descriptor($term, $dimension, $confidences = [])
    {
        $fieldData = Registry::instance()->fieldData;
        $name = wp_specialchars_decode((string) $term->name, ENT_QUOTES);
        if (strtolower(trim($name)) === $fieldData['INDETERMINATE']):
            return false;
        endif;
        if (
            !empty($dimension['display_preferred_only']) &&
            !get_term_meta(intval($term->term_id), $fieldData['META_PREFERRED']['key'], true)
        ):
            return false;
        endif;
        $score = $confidences['_' . intval($term->term_id)] ?? null;
        if ($score === null || $score === ''):
            return true;
        endif;
        return floatval($score) >= floatval($dimension['confidence_threshold'] ?? 0);
    }

    public function generate_json()
    {
        $fieldData = Registry::instance()->fieldData;
        $post_id = get_the_ID();
        $terms = wp_get_object_terms($post_id, $fieldData['TAXONOMY']);
        if (is_wp_error($terms) || !count($terms)) {
            return;
        }
        // every dimension with descriptors on the post, whether selected for analysis or not
        $dimensions = array_column(Management::instance()->get_dimensions(), null, 'term_id');
        $confidences = get_post_meta($post_id, $fieldData['META_CONFIDENCE']['key'], true);
        $confidences = is_array($confidences) ? $confidences : [];
        $audient = [
            '@type' => 'PeopleAudience',
            '@id' => get_permalink() . '#audience',
            'audienceType' => $fieldData['JSON']['audienceType'],
            'additionalProperty' => [],
        ];
        // a dimension with no public descriptor is left out, as `indeterminate` is
        foreach ($terms as $term):
            $dimension = $dimensions[intval($term->parent)] ?? null;
            if (!$dimension || !$this->is_public_descriptor($term, $dimension, $confidences)) {
                continue;
            }
            // plain text: wp_json_encode (with JSON_HEX_TAG) makes it safe in the script tag,
            // and term names are stored HTML-escaped (`&amp;`)
            $audient['additionalProperty'][] = [
                '@type' => 'PropertyValue',
                'name' => $dimension['name'],
                'value' => wp_specialchars_decode((string) $term->name, ENT_QUOTES),
            ];
        endforeach;
        // nothing public: no audience at all, as for a post that hasn't been analyzed
        if (!count($audient['additionalProperty'])) {
            return;
        }
        // by dimension name; descriptors of one dimension keep their order (usort is stable)
        usort($audient['additionalProperty'], function ($a, $b) {
            return strcmp($a['name'], $b['name']);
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
        // no public descriptors (or no analysis): print no empty script tags, and no
        // `var … = ` without a value, which is a JavaScript syntax error
        if (!$json) {
            return;
        }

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
