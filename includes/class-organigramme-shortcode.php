<?php
/**
 * Shortcode [organigramme id="123"].
 * Sans id, le dernier organigramme publié est affiché.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Organigramme_Shortcode {

    public static function register(): void {
        add_shortcode('organigramme', [self::class, 'render']);
    }

    /**
     * @param mixed $atts
     */
    public static function render($atts = []): string {
        $atts = shortcode_atts([
            'id' => 0,
            'slug' => '',
            'print' => '0',
            'class' => '',
        ], is_array($atts) ? $atts : [], 'organigramme');

        $post_id = absint($atts['id']);
        if ($post_id <= 0 && $atts['slug'] !== '') {
            $post_id = self::id_from_slug(sanitize_title((string) $atts['slug']));
        }
        if ($post_id <= 0) {
            $post_id = self::latest_published_id();
        }

        $print = in_array(strtolower((string) $atts['print']), ['1', 'yes', 'true', 'oui'], true);

        return Organigramme_Renderer::render_post($post_id, [
            'print' => $print,
            'class' => (string) $atts['class'],
        ]);
    }

    private static function id_from_slug(string $slug): int {
        if ($slug === '') {
            return 0;
        }

        $posts = get_posts([
            'name' => $slug,
            'post_type' => Organigramme_Post_Type::TYPE,
            'post_status' => 'publish',
            'numberposts' => 1,
            'fields' => 'ids',
        ]);

        return isset($posts[0]) ? (int) $posts[0] : 0;
    }

    private static function latest_published_id(): int {
        $posts = get_posts([
            'post_type' => Organigramme_Post_Type::TYPE,
            'post_status' => 'publish',
            'numberposts' => 1,
            'orderby' => 'modified',
            'order' => 'DESC',
            'fields' => 'ids',
        ]);

        return isset($posts[0]) ? (int) $posts[0] : 0;
    }
}
