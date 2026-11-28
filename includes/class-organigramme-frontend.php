<?php
/**
 * Feuilles de style et script d'impression.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Organigramme_Frontend {

    private static bool $booted = false;

    public static function register_assets(): void {
        if (self::$booted) {
            return;
        }
        self::$booted = true;

        add_action('wp_enqueue_scripts', [self::class, 'register']);
        add_action('admin_enqueue_scripts', [self::class, 'register']);
        add_action('enqueue_block_assets', [self::class, 'enqueue_for_editor_canvas']);
    }

    public static function register(): void {
        wp_register_style(
            'organigramme-montserrat',
            'https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&display=swap',
            [],
            null
        );
        wp_register_style(
            'organigramme-frontend',
            ORGANIGRAMME_URL . 'assets/css/frontend.css',
            ['organigramme-montserrat'],
            ORGANIGRAMME_VERSION
        );
        wp_register_script(
            'organigramme-print',
            ORGANIGRAMME_URL . 'assets/js/frontend/print.js',
            [],
            ORGANIGRAMME_VERSION,
            true
        );
    }

    /**
     * Le canevas du bloc (iframe) a besoin du CSS public.
     */
    public static function enqueue_for_editor_canvas(): void {
        if (!is_admin()) {
            return;
        }
        self::register();
        wp_enqueue_style('organigramme-frontend');
    }

    public static function enqueue(bool $print): void {
        self::register();
        wp_enqueue_style('organigramme-frontend');
        if ($print) {
            wp_enqueue_script('organigramme-print');
        }

        // Un shortcode rendu dans le contenu arrive après wp_head.
        if (did_action('wp_head') && !did_action('wp_footer')) {
            wp_print_styles(['organigramme-montserrat', 'organigramme-frontend']);
        }
    }
}
