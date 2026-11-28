<?php
/**
 * Bloc Gutenberg dynamique : sélecteur d'organigramme, rendu côté serveur.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Organigramme_Block {

    public static function register(): void {
        wp_register_script(
            'organigramme-block',
            ORGANIGRAMME_URL . 'assets/js/block/chart.js',
            ['wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n', 'wp-server-side-render'],
            ORGANIGRAMME_VERSION,
            true
        );

        $args = [
            'api_version' => 3,
            'render_callback' => [self::class, 'render'],
            'attributes' => [
                'chartId' => [
                    'type' => 'number',
                    'default' => 0,
                ],
                'print' => [
                    'type' => 'boolean',
                    'default' => false,
                ],
            ],
            'supports' => [
                'align' => ['wide', 'full'],
                'html' => false,
                'multiple' => true,
            ],
        ];

        if (version_compare((string) get_bloginfo('version'), '6.1', '>=')) {
            $args['editor_script_handles'] = ['organigramme-block'];
        } else {
            $args['editor_script'] = 'organigramme-block';
        }

        register_block_type('organigramme/chart', $args);

        add_action('enqueue_block_editor_assets', [self::class, 'localize']);
    }

    public static function localize(): void {
        $charts = [];
        if (Organigramme_Plugin::can_manage()) {
            $charts = Organigramme_Chart::summaries();
        }

        wp_localize_script('organigramme-block', 'OrganigrammeBlock', [
            'charts' => $charts,
            'adminUrl' => admin_url('admin.php?page=organigramme'),
        ]);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public static function render(array $attributes, string $content = '', $block = null): string {
        unset($content, $block);

        $post_id = isset($attributes['chartId']) ? (int) $attributes['chartId'] : 0;
        $html = Organigramme_Renderer::render_post($post_id, [
            'print' => !empty($attributes['print']),
        ]);

        if ($html === '') {
            return '';
        }

        $wrapper = function_exists('get_block_wrapper_attributes')
            ? get_block_wrapper_attributes(['class' => 'orgm-block'])
            : 'class="wp-block-organigramme-chart orgm-block"';

        return '<div ' . $wrapper . '>' . $html . '</div>';
    }
}
