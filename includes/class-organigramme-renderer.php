<?php
/**
 * HTML public d'un organigramme.
 * Le même rendu sert le shortcode, le bloc et l'aperçu de l'éditeur.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Organigramme_Renderer {

    /**
     * @param array<string, mixed> $args {
     *     @type bool   $print
     *     @type string $class
     *     @type bool   $preview
     * }
     */
    public static function render_post(int $post_id, array $args = []): string {
        $chart = $post_id > 0 ? Organigramme_Chart::present($post_id) : null;
        if ($chart === null) {
            return self::missing(__('Cet organigramme est introuvable.', 'organigramme'));
        }

        $public_status = ($chart['status'] ?? '') === 'publish';
        if (!$public_status && !Organigramme_Plugin::can_manage()) {
            return '';
        }

        Organigramme_Frontend::enqueue(!empty($args['print']));

        if (!$public_status) {
            $args['class'] = trim((string) ($args['class'] ?? '') . ' orgm--draft');
        }

        return self::render($chart, $args);
    }

    /**
     * @param array<string, mixed> $chart Données déjà nettoyées.
     * @param array<string, mixed> $args
     */
    public static function render(array $chart, array $args = []): string {
        $chart = Organigramme_Chart::sanitize($chart);
        $preview = !empty($args['preview']);
        $print = !empty($args['print']);
        $extra = self::extra_classes((string) ($args['class'] ?? ''));

        $colors = is_array($chart['colors'] ?? null) ? $chart['colors'] : Organigramme_Chart::default_colors();
        $style = sprintf(
            '--orgm-navy:%1$s;--orgm-blue:%2$s;--orgm-gold:%3$s;',
            $colors['navy'],
            $colors['blue'],
            $colors['gold']
        );

        $sections = '';
        foreach ($chart['sections'] as $section) {
            if (!is_array($section)) {
                continue;
            }
            $sections .= self::section($section, $preview);
        }

        if ($sections === '' && !$preview) {
            $sections = '';
        }

        $html = '<div class="orgm' . $extra . '" style="' . esc_attr($style) . '">';
        if (str_contains($extra, 'orgm--draft')) {
            $html .= '<p class="orgm-draft">' . esc_html__('Brouillon : visible uniquement par les éditeurs.', 'organigramme') . '</p>';
        }
        if ($print) {
            $html .= '<div class="orgm-toolbar"><button type="button" class="orgm-print" data-orgm-print>'
                . esc_html__('Imprimer', 'organigramme') . '</button></div>';
        }
        $html .= self::hero($chart, $preview);
        $html .= '<div class="orgm-body">' . $sections . '</div>';
        $html .= '</div>';

        return $html;
    }

    /**
     * @param array<string, mixed> $chart
     */
    private static function hero(array $chart, bool $preview): string {
        $organization = (string) $chart['organization'];
        $headline = (string) $chart['headline'];
        $accent = (string) $chart['headline_accent'];
        $season = (string) $chart['season'];
        $logo_id = (int) $chart['logo_id'];
        $decor_id = (int) $chart['decor_id'];

        $has_text = $organization !== '' || $headline !== '' || $accent !== '' || $season !== '';
        if (!$has_text && $logo_id === 0 && $decor_id === 0) {
            if (!$preview) {
                return '';
            }
            $headline = __('Organigramme', 'organigramme');
        }

        $html = '<header class="orgm-hero">';
        $html .= '<div class="orgm-hero__main">';
        $html .= self::logo($logo_id, $organization);
        $html .= '<div class="orgm-hero__titles">';
        if ($organization !== '') {
            $html .= '<p class="orgm-org">' . esc_html($organization) . '</p>';
        }
        if ($headline !== '') {
            $html .= '<h2 class="orgm-headline">' . esc_html($headline) . '</h2>';
        }
        if ($accent !== '') {
            $html .= '<p class="orgm-accent">' . esc_html($accent) . '</p>';
        }
        $html .= '</div></div>';

        if ($season !== '') {
            $html .= '<p class="orgm-season">' . esc_html($season) . '</p>';
        }

        if ($decor_id > 0) {
            $image = wp_get_attachment_image($decor_id, 'large', false, [
                'class' => 'orgm-hero__photo-img',
                'alt' => '',
            ]);
            if (is_string($image) && $image !== '') {
                $html .= '<div class="orgm-hero__photo" aria-hidden="true">' . $image . '</div>';
            }
        }

        $html .= '</header>';
        return $html;
    }

    private static function logo(int $id, string $organization): string {
        if ($id > 0) {
            $image = wp_get_attachment_image($id, 'medium', false, [
                'class' => 'orgm-logo__img',
                'alt' => $organization !== '' ? $organization : __('Logo', 'organigramme'),
            ]);
            if (is_string($image) && $image !== '') {
                return '<div class="orgm-logo">' . $image . '</div>';
            }
        }

        return '<div class="orgm-logo" aria-hidden="true"><span class="orgm-logo__fallback">'
            . esc_html(self::monogram($organization))
            . '</span></div>';
    }

    /**
     * @param array<string, mixed> $section
     */
    private static function section(array $section, bool $preview): string {
        $layout = (string) ($section['layout'] ?? 'hierarchy');
        $body = '';

        if ($layout === 'groups') {
            $body = self::groups_layout($section, $preview);
        } elseif ($layout === 'row') {
            $body = self::row_layout($section, $preview);
        } else {
            $body = self::hierarchy_layout($section, $preview);
        }

        if ($body === '') {
            return '';
        }

        $label = (string) ($section['label'] ?? '');
        if ($label === '' && $preview) {
            $label = __('Section', 'organigramme');
        }

        $html = '<section class="orgm-section orgm-section--' . esc_attr($layout) . '">';
        if ($label !== '') {
            $html .= '<h3 class="orgm-label"><span>' . esc_html($label) . '</span></h3>';
        }
        $html .= '<div class="orgm-section__body">' . $body . '</div>';
        $html .= '</section>';
        return $html;
    }

    /**
     * @param array<string, mixed> $section
     */
    private static function hierarchy_layout(array $section, bool $preview): string {
        $lead = self::visible_person($section['lead'] ?? null, !empty($section['show_lead']), 'orgm-card--lead');
        $aside = self::visible_person($section['aside'] ?? null, !empty($section['show_aside']), 'orgm-card--aside');
        $members = self::visible_people($section['members'] ?? null);

        if ($lead === '' && $aside === '' && $members === '' && !$preview) {
            return '';
        }

        $html = '<div class="orgm-tree' . ($lead === '' ? ' orgm-tree--no-lead' : '') . '">';
        if ($lead !== '' || $aside !== '') {
            $html .= '<div class="orgm-top">';
            if ($lead !== '' && $aside !== '') {
                $html .= '<span class="orgm-top__balance" aria-hidden="true"></span>';
            }
            if ($lead !== '') {
                $html .= $lead;
            }
            if ($aside !== '') {
                $html .= '<div class="orgm-aside"><span class="orgm-dots" aria-hidden="true"></span>' . $aside . '</div>';
            }
            $html .= '</div>';
        }

        if ($members !== '') {
            $html .= '<div class="orgm-tree__row">' . $members . '</div>';
        } elseif ($preview && $lead === '' && $aside === '') {
            $html .= self::placeholder(__('Ajoutez la personne principale et les personnes rattachées.', 'organigramme'));
        }

        $html .= '</div>';
        return $html;
    }

    /**
     * @param array<string, mixed> $section
     */
    private static function row_layout(array $section, bool $preview): string {
        $members = self::visible_people($section['members'] ?? null);
        if ($members === '') {
            return $preview ? self::placeholder(__('Ajoutez les personnes de cette ligne.', 'organigramme')) : '';
        }

        return '<div class="orgm-row">' . $members . '</div>';
    }

    /**
     * @param array<string, mixed> $section
     */
    private static function groups_layout(array $section, bool $preview): string {
        $lead = self::visible_person(
            $section['lead'] ?? null,
            !empty($section['show_lead']),
            'orgm-card--lead'
        );

        $groups_html = '';
        $groups = is_array($section['groups'] ?? null) ? $section['groups'] : [];
        foreach ($groups as $group) {
            if (!is_array($group)) {
                continue;
            }
            $groups_html .= self::group($group, (string) ($section['colors_navy'] ?? ''));
        }

        // La couleur d'encre des pastilles claires reprend le bleu nuit du chart,
        // passé via la variable CSS déjà posée sur la racine.
        if ($groups_html === '' && $lead === '') {
            return $preview ? self::placeholder(__('Ajoutez des groupes, par exemple Diplômés, CQP, En formation.', 'organigramme')) : '';
        }

        $html = '<div class="orgm-squad' . ($lead !== '' ? ' orgm-squad--linked' : '') . '">';
        if ($lead !== '') {
            $html .= '<div class="orgm-squad__lead">' . $lead . '</div>';
        }
        if ($groups_html !== '') {
            $html .= '<div class="orgm-panel">' . $groups_html . '</div>';
        }
        $html .= '</div>';
        return $html;
    }

    /**
     * @param array<string, mixed> $group
     */
    private static function group(array $group, string $unused_navy = ''): string {
        unset($unused_navy);
        $members = self::visible_people($group['members'] ?? null, false);
        $title = (string) ($group['title'] ?? '');
        if ($members === '' && $title === '') {
            return '';
        }

        $color = (string) ($group['color'] ?? '#F5B400');
        $ink = self::is_light($color) ? 'var(--orgm-navy)' : '#ffffff';
        $columns = (int) ($group['columns'] ?? 1) === 2 ? 2 : 1;
        $style = '--orgm-group:' . $color . ';--orgm-group-ink:' . $ink . ';';

        $html = '<div class="orgm-group orgm-group--cols-' . $columns . '" style="' . esc_attr($style) . '">';
        if ($title !== '') {
            $html .= '<h4 class="orgm-group__title"><span class="orgm-group__dot" aria-hidden="true"></span><span>'
                . esc_html($title) . '</span></h4>';
        }
        if ($members !== '') {
            $html .= '<div class="orgm-group__list">' . $members . '</div>';
        }
        $html .= '</div>';
        return $html;
    }

    /**
     * @param mixed $people
     */
    private static function visible_people($people, bool $lead_style = false): string {
        unset($lead_style);
        if (!is_array($people)) {
            return '';
        }

        $html = '';
        foreach ($people as $person) {
            $html .= self::visible_person($person, true);
        }
        return $html;
    }

    /**
     * @param mixed $person
     */
    private static function visible_person($person, bool $enabled, string $modifier = ''): string {
        if (!$enabled || !is_array($person)) {
            return '';
        }

        $name = (string) ($person['name'] ?? '');
        $role = (string) ($person['role'] ?? '');
        if ($name === '' && $role === '') {
            return '';
        }

        $initials = (string) ($person['initials'] ?? '');
        if ($initials === '') {
            $initials = self::initials_from_name($name);
        }

        $is_lead = $modifier === 'orgm-card--lead';
        $variant = $is_lead && (($person['variant'] ?? '') === 'dark') ? 'dark' : 'light';
        $classes = 'orgm-card orgm-card--' . $variant;
        if ($modifier !== '') {
            $classes .= ' ' . $modifier;
        }

        $html = '<article class="' . esc_attr($classes) . '">';
        $html .= '<span class="orgm-card__avatar" aria-hidden="true">' . esc_html($initials) . '</span>';
        $html .= '<span class="orgm-card__text">';
        if ($name !== '') {
            $html .= '<span class="orgm-card__name">' . esc_html($name) . '</span>';
        }
        if ($role !== '') {
            $html .= '<span class="orgm-card__role">' . esc_html($role) . '</span>';
        }
        $html .= '</span></article>';
        return $html;
    }

    private static function placeholder(string $message): string {
        return '<p class="orgm-placeholder">' . esc_html($message) . '</p>';
    }

    private static function missing(string $message): string {
        if (!Organigramme_Plugin::can_manage()) {
            return '';
        }

        return '<p class="orgm-missing">' . esc_html($message) . '</p>';
    }

    private static function extra_classes(string $class): string {
        $parts = preg_split('/\s+/', trim($class)) ?: [];
        $safe = [];
        foreach ($parts as $part) {
            $clean = sanitize_html_class($part);
            if ($clean !== '') {
                $safe[] = $clean;
            }
        }
        if ($safe === []) {
            return '';
        }
        return ' ' . implode(' ', $safe);
    }

    private static function monogram(string $text): string {
        $skip = ['de', 'du', 'des', 'le', 'la', 'les', 'et', 'of', 'the', 'and', 'd'];
        $chunks = preg_split('/[\s-]+/u', trim($text)) ?: [];
        $letters = '';
        foreach ($chunks as $chunk) {
            $clean = preg_replace('/[^\p{L}\p{N}]/u', '', $chunk) ?? '';
            if ($clean === '' || in_array(mb_strtolower($clean), $skip, true)) {
                continue;
            }
            $letters .= mb_strtoupper(mb_substr($clean, 0, 1));
            if (mb_strlen($letters) >= 4) {
                break;
            }
        }

        return $letters !== '' ? $letters : 'ORG';
    }

    private static function initials_from_name(string $name): string {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        $parts = array_values(array_filter($parts, static function (string $part): bool {
            return $part !== '';
        }));
        if ($parts === []) {
            return '';
        }
        if (count($parts) === 1) {
            return mb_strtoupper(mb_substr($parts[0], 0, 2));
        }

        return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1));
    }

    private static function is_light(string $hex): bool {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
            return false;
        }

        $red = hexdec(substr($hex, 0, 2));
        $green = hexdec(substr($hex, 2, 2));
        $blue = hexdec(substr($hex, 4, 2));
        $luminance = (0.299 * $red) + (0.587 * $green) + (0.114 * $blue);

        return $luminance > 170;
    }
}
