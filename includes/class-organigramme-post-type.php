<?php
/**
 * Type de contenu interne. L'écran d'édition est le nôtre, pas l'éditeur WordPress.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Organigramme_Post_Type {

    public const TYPE = 'organigramme';

    public static function register(): void {
        register_post_type(self::TYPE, [
            'labels' => [
                'name' => __('Organigrammes', 'organigramme'),
                'singular_name' => __('Organigramme', 'organigramme'),
            ],
            'public' => false,
            'show_ui' => false,
            'show_in_menu' => false,
            'show_in_rest' => false,
            'publicly_queryable' => false,
            'exclude_from_search' => true,
            'has_archive' => false,
            'rewrite' => false,
            'query_var' => false,
            'supports' => ['title'],
            'capability_type' => 'page',
            'map_meta_cap' => true,
        ]);
    }
}
