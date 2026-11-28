<?php
/**
 * Liste des organigrammes.
 *
 * @var array<int, array<string, mixed>> $charts
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap orga-app">
    <header class="orga-list__head">
        <div>
            <h1><?php esc_html_e('Organigrammes', 'organigramme'); ?></h1>
            <p class="orga-lead">
                <?php esc_html_e('Composez un bureau, une ligne de membres ou des groupes (diplômes, formations, équipes), puis affichez le résultat avec un shortcode ou le bloc Organigramme.', 'organigramme'); ?>
            </p>
        </div>
        <div class="orga-list__actions">
            <button type="button" class="button" data-org-example><?php esc_html_e('Insérer l’exemple du visuel', 'organigramme'); ?></button>
            <a class="button button-primary" href="<?php echo esc_url(admin_url('admin.php?page=organigramme&action=new')); ?>">
                <?php esc_html_e('Nouvel organigramme', 'organigramme'); ?>
            </a>
        </div>
    </header>

    <p class="orga-status" data-org-status role="status"></p>

    <?php if ($charts === []) : ?>
        <div class="orga-empty">
            <h2><?php esc_html_e('Aucun organigramme pour le moment', 'organigramme'); ?></h2>
            <p><?php esc_html_e('L’exemple reprend un club complet : le bureau en arbre, les membres d’honneur, puis trois groupes.', 'organigramme'); ?></p>
        </div>
    <?php else : ?>
        <div class="orga-cards">
            <?php foreach ($charts as $chart) :
                $id = (int) $chart['id'];
                $edit = admin_url('admin.php?page=organigramme&action=edit&chart=' . $id);
                $shortcode = '[organigramme id="' . $id . '"]';
                $is_draft = ($chart['status'] ?? '') === 'draft';
                ?>
                <article class="orga-list-card">
                    <header>
                        <h2><a href="<?php echo esc_url($edit); ?>"><?php echo esc_html((string) $chart['title']); ?></a></h2>
                        <span class="orga-badge<?php echo $is_draft ? ' is-draft' : ''; ?>">
                            <?php echo $is_draft ? esc_html__('Brouillon', 'organigramme') : esc_html__('Publié', 'organigramme'); ?>
                        </span>
                    </header>
                    <p class="orga-shortcode">
                        <code><?php echo esc_html($shortcode); ?></code>
                        <button type="button" class="button button-small" data-org-copy="<?php echo esc_attr($shortcode); ?>">
                            <?php esc_html_e('Copier', 'organigramme'); ?>
                        </button>
                    </p>
                    <p class="orga-list-card__links">
                        <a class="button button-primary" href="<?php echo esc_url($edit); ?>"><?php esc_html_e('Modifier', 'organigramme'); ?></a>
                        <button type="button" class="button" data-org-duplicate="<?php echo esc_attr((string) $id); ?>"><?php esc_html_e('Dupliquer', 'organigramme'); ?></button>
                        <button type="button" class="button button-link-delete" data-org-delete="<?php echo esc_attr((string) $id); ?>"><?php esc_html_e('Mettre à la corbeille', 'organigramme'); ?></button>
                    </p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <p class="orga-footnote">
        <?php
        echo esc_html(sprintf(
            /* translators: %s: version du plugin */
            __('Version %s · les mises à jour arrivent par les releases GitHub.', 'organigramme'),
            ORGANIGRAMME_VERSION
        ));
        ?>
        <a href="https://github.com/lebeaudigital/organigramme/releases" target="_blank" rel="noopener">GitHub</a>
    </p>
</div>
