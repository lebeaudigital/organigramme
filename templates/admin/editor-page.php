<?php
/**
 * Éditeur d'organigramme. Le formulaire est rempli par les modules ES6.
 *
 * @var bool $is_new
 * @var array<string, mixed>|null $chart
 */

if (!defined('ABSPATH')) {
    exit;
}

$list_url = admin_url('admin.php?page=organigramme');
?>
<div class="wrap orga-app" id="orga-app">
    <header class="orga-top">
        <a class="orga-back" href="<?php echo esc_url($list_url); ?>"><?php esc_html_e('Organigrammes', 'organigramme'); ?></a>
        <label class="screen-reader-text" for="orga-title"><?php esc_html_e('Nom interne', 'organigramme'); ?></label>
        <input id="orga-title" class="orga-title" type="text" data-org-title placeholder="<?php esc_attr_e('Nom interne', 'organigramme'); ?>">
        <label class="screen-reader-text" for="orga-status"><?php esc_html_e('Statut', 'organigramme'); ?></label>
        <select id="orga-status" data-org-status>
            <option value="publish"><?php esc_html_e('Publié', 'organigramme'); ?></option>
            <option value="draft"><?php esc_html_e('Brouillon', 'organigramme'); ?></option>
        </select>
        <button type="button" class="button button-primary" data-org-save><?php esc_html_e('Enregistrer', 'organigramme'); ?></button>
        <span class="orga-status" data-org-status-msg role="status"></span>
    </header>

    <div class="orga-layout">
        <div class="orga-main">
            <section class="orga-card" data-org-header></section>
            <section class="orga-card">
                <header class="orga-card__head">
                    <h2><?php esc_html_e('Sections', 'organigramme'); ?></h2>
                    <button type="button" class="button" data-org-add-section><?php esc_html_e('Ajouter une section', 'organigramme'); ?></button>
                </header>
                <div data-org-sections></div>
            </section>
            <section class="orga-card" data-org-appearance></section>
        </div>
        <aside class="orga-preview">
            <div class="orga-preview__bar">
                <strong><?php esc_html_e('Aperçu', 'organigramme'); ?></strong>
                <span data-org-preview-state></span>
            </div>
            <div class="orga-preview__viewport" data-org-preview-viewport>
                <div class="orga-preview__stage" data-org-preview></div>
            </div>
            <div class="orga-shortcode-box" data-org-shortcode></div>
        </aside>
    </div>
</div>
