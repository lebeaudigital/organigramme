<?php
/**
 * Nettoyage à la suppression du plugin.
 * Les organigrammes (contenu) sont effacés. Une simple désactivation les conserve.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

$ids = $wpdb->get_col(
    $wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s",
        'organigramme'
    )
);

if (is_array($ids)) {
    foreach ($ids as $id) {
        wp_delete_post((int) $id, true);
    }
}

delete_transient('organigramme_github_release');
