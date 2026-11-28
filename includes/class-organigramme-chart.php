<?php
/**
 * Modèle d'un organigramme : forme des données, nettoyage, lecture et écriture.
 *
 * Un organigramme est un post de type `organigramme`.
 * Le dessin (en-tête, couleurs, sections, groupes, personnes) est stocké
 * dans la meta `_organigramme_chart`.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Organigramme_Chart {

    public const META = '_organigramme_chart';

    /**
     * Organigramme vide, prêt à éditer.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array {
        return [
            'organization' => '',
            'headline' => __('Organigramme', 'organigramme'),
            'headline_accent' => '',
            'season' => '',
            'logo_id' => 0,
            'decor_id' => 0,
            'colors' => self::default_colors(),
            'sections' => [
                self::empty_section('hierarchy', __('Le bureau', 'organigramme')),
            ],
        ];
    }

    /**
     * Exemple calqué sur l'organigramme d'un club (bureau, membres d'honneur, groupes).
     *
     * @return array<string, mixed>
     */
    public static function example(): array {
        return [
            'organization' => 'Association Tennis de Noisy-le-Grand',
            'headline' => 'Organigramme',
            'headline_accent' => 'du club',
            'season' => 'Saison 2026 – 2027',
            'logo_id' => 0,
            'decor_id' => 0,
            'colors' => self::default_colors(),
            'sections' => [
                [
                    'id' => 'sec_bureau',
                    'label' => 'Le bureau',
                    'layout' => 'hierarchy',
                    'show_lead' => true,
                    'show_aside' => true,
                    'lead' => self::person('p_ilan', 'IL', 'Ilan Lachkar', 'Président', 'light'),
                    'aside' => self::person('p_nicolas', 'NL', 'Nicolas Loumé', 'Alternant · Sponsoring & communication'),
                    'members' => [
                        self::person('p_veronique', 'VL', 'Véronique Lachkar', 'Responsable RH'),
                        self::person('p_gerard', 'GP', 'Gérard Philipot', 'Secrétaire général'),
                        self::person('p_sylvie', 'SC', 'Sylvie Constantin', 'Trésorière'),
                        self::person('p_thomas', 'TP', 'Thomas Peigneux', 'Co-responsable communication'),
                        self::person('p_mickael', 'MH', 'Mickaël Heilikman', 'Co-responsable communication'),
                    ],
                    'groups' => [],
                ],
                [
                    'id' => 'sec_honneur',
                    'label' => "Membres d'honneur",
                    'layout' => 'row',
                    'show_lead' => false,
                    'show_aside' => false,
                    'lead' => self::empty_person(),
                    'aside' => self::empty_person(),
                    'members' => [
                        self::person('p_sandra', 'SR', 'Sandra Runacher', "Présidente d'honneur"),
                        self::person('p_laurence', 'LB', 'Laurence Barthe', 'Membre honoraire'),
                        self::person('p_isabelle', 'IT', 'Isabelle Tetart', 'Membre honoraire'),
                    ],
                    'groups' => [],
                ],
                [
                    'id' => 'sec_sport',
                    'label' => "L'équipe sportive",
                    'layout' => 'groups',
                    'show_lead' => true,
                    'show_aside' => false,
                    'lead' => self::person('p_kevin', 'KL', 'Kevin Lebon', 'Directeur sportif', 'dark'),
                    'aside' => self::empty_person(),
                    'members' => [],
                    'groups' => [
                        [
                            'id' => 'grp_de',
                            'title' => "Diplômés d'État",
                            'color' => '#F5B400',
                            'columns' => 1,
                            'members' => [
                                self::person('p_nicolas_j', 'NJ', 'Nicolas Jarie', 'Enseignant DE'),
                                self::person('p_flavien', 'FC', 'Flavien Colle', 'Enseignant DE'),
                                self::person('p_evgueni', 'EB', 'Evguéni Barraud', 'Enseignant DE'),
                                self::person('p_cedric', 'CC', 'Cédric Cazaly', 'En formation DE'),
                            ],
                        ],
                        [
                            'id' => 'grp_cqp',
                            'title' => 'Éducateurs diplômés CQP',
                            'color' => '#1D4ED8',
                            'columns' => 2,
                            'members' => [
                                self::person('p_barbara', 'BT', 'Barbara Tordjman', 'Éducatrice CQP'),
                                self::person('p_jeanmichel', 'JB', 'Jean-Michel Bussière', 'Éducateur CQP'),
                                self::person('p_alvin', 'AG', 'Alvin Gnoinski', 'Éducateur CQP'),
                                self::person('p_axel', 'AD', 'Axel Deprez', 'Éducateur CQP'),
                            ],
                        ],
                        [
                            'id' => 'grp_formation',
                            'title' => 'En formation',
                            'color' => '#22B8CF',
                            'columns' => 1,
                            'members' => [
                                self::person('p_steven', 'SB', 'Steven Birac', 'En formation CQP'),
                                self::person('p_elizio', 'EL', 'Elizio Lezandron', 'Stagiaire STAPS'),
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function default_colors(): array {
        return [
            'navy' => '#0C2461',
            'blue' => '#1D4ED8',
            'gold' => '#F5B400',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function empty_person(): array {
        return self::person('', '', '', '');
    }

    /**
     * @return array<string, mixed>
     */
    public static function empty_section(string $layout = 'hierarchy', string $label = ''): array {
        $layouts = ['hierarchy', 'row', 'groups'];
        if (!in_array($layout, $layouts, true)) {
            $layout = 'hierarchy';
        }

        return [
            'id' => self::clean_id('', 'sec'),
            'label' => $label,
            'layout' => $layout,
            'show_lead' => $layout !== 'row',
            'show_aside' => false,
            'lead' => self::empty_person(),
            'aside' => self::empty_person(),
            'members' => [],
            'groups' => $layout === 'groups' ? [self::empty_group()] : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function empty_group(): array {
        return [
            'id' => self::clean_id('', 'grp'),
            'title' => '',
            'color' => '#F5B400',
            'columns' => 1,
            'members' => [],
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function sanitize(array $input): array {
        $colors_in = is_array($input['colors'] ?? null) ? $input['colors'] : [];
        $colors = [];
        foreach (self::default_colors() as $key => $fallback) {
            $colors[$key] = self::color($colors_in[$key] ?? '', $fallback);
        }

        $sections = [];
        $raw_sections = is_array($input['sections'] ?? null) ? $input['sections'] : [];
        foreach (array_slice($raw_sections, 0, 20) as $raw) {
            if (!is_array($raw)) {
                continue;
            }
            $sections[] = self::sanitize_section($raw);
        }

        return [
            'organization' => self::text($input['organization'] ?? '', 180),
            'headline' => self::text($input['headline'] ?? '', 80),
            'headline_accent' => self::text($input['headline_accent'] ?? '', 80),
            'season' => self::text($input['season'] ?? '', 80),
            'logo_id' => self::image_id($input['logo_id'] ?? 0),
            'decor_id' => self::image_id($input['decor_id'] ?? 0),
            'colors' => $colors,
            'sections' => $sections,
        ];
    }

    /**
     * Données complètes pour l'éditeur et l'API, ou null si le post n'existe pas.
     *
     * @return array<string, mixed>|null
     */
    public static function present(int $post_id): ?array {
        $post = get_post($post_id);
        if (!$post instanceof WP_Post || $post->post_type !== Organigramme_Post_Type::TYPE) {
            return null;
        }

        $stored = get_post_meta($post_id, self::META, true);
        $data = self::sanitize(is_array($stored) ? $stored : self::defaults());

        return array_merge($data, [
            'id' => (int) $post->ID,
            'title' => $post->post_title,
            'status' => $post->post_status === 'draft' ? 'draft' : 'publish',
            'modified' => $post->post_modified_gmt,
            'logo_url' => self::image_url($data['logo_id']),
            'decor_url' => self::image_url($data['decor_id']),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function summaries(): array {
        $posts = get_posts([
            'post_type' => Organigramme_Post_Type::TYPE,
            'post_status' => ['publish', 'draft'],
            'numberposts' => 100,
            'orderby' => 'modified',
            'order' => 'DESC',
        ]);

        $items = [];
        foreach ($posts as $post) {
            if (!$post instanceof WP_Post) {
                continue;
            }
            $items[] = [
                'id' => (int) $post->ID,
                'title' => $post->post_title,
                'status' => $post->post_status === 'draft' ? 'draft' : 'publish',
                'modified' => $post->post_modified_gmt,
            ];
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $data
     * @return int|WP_Error
     */
    public static function create(string $title, string $status, array $data) {
        $post_id = wp_insert_post(self::post_args(0, $title, $status, $data), true);
        if (is_wp_error($post_id)) {
            return $post_id;
        }

        update_post_meta((int) $post_id, self::META, self::sanitize($data));
        return (int) $post_id;
    }

    /**
     * @param array<string, mixed> $data
     * @return int|WP_Error
     */
    public static function update(int $post_id, string $title, string $status, array $data) {
        $existing = get_post($post_id);
        if (!$existing instanceof WP_Post || $existing->post_type !== Organigramme_Post_Type::TYPE) {
            return new WP_Error('organigramme_not_found', __('Organigramme introuvable.', 'organigramme'), ['status' => 404]);
        }

        $result = wp_update_post(self::post_args($post_id, $title, $status, $data), true);
        if (is_wp_error($result)) {
            return $result;
        }

        update_post_meta($post_id, self::META, self::sanitize($data));
        return $post_id;
    }

    /**
     * @return int|WP_Error
     */
    public static function duplicate(int $post_id) {
        $chart = self::present($post_id);
        if ($chart === null) {
            return new WP_Error('organigramme_not_found', __('Organigramme introuvable.', 'organigramme'), ['status' => 404]);
        }

        $title = trim((string) $chart['title']);
        if ($title === '') {
            $title = __('Organigramme', 'organigramme');
        }

        return self::create($title . ' ' . __('(copie)', 'organigramme'), 'draft', $chart);
    }

    public static function trash(int $post_id): bool {
        $post = get_post($post_id);
        if (!$post instanceof WP_Post || $post->post_type !== Organigramme_Post_Type::TYPE) {
            return false;
        }

        return (bool) wp_trash_post($post_id);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private static function post_args(int $post_id, string $title, string $status, array $data): array {
        $title = self::text($title, 180);
        if ($title === '') {
            $title = self::text($data['headline'] ?? '', 180);
        }
        if ($title === '') {
            $title = __('Organigramme', 'organigramme');
        }

        $args = [
            'post_type' => Organigramme_Post_Type::TYPE,
            'post_status' => $status === 'draft' ? 'draft' : 'publish',
            'post_title' => $title,
        ];
        if ($post_id > 0) {
            $args['ID'] = $post_id;
        }

        return $args;
    }

    /**
     * @param array<string, mixed> $raw
     * @return array<string, mixed>
     */
    private static function sanitize_section(array $raw): array {
        $layout = (string) ($raw['layout'] ?? 'hierarchy');
        if (!in_array($layout, ['hierarchy', 'row', 'groups'], true)) {
            $layout = 'hierarchy';
        }

        $members = [];
        foreach (array_slice(self::list_of($raw['members'] ?? null), 0, 40) as $person) {
            $members[] = self::sanitize_person($person);
        }

        $groups = [];
        foreach (array_slice(self::list_of($raw['groups'] ?? null), 0, 12) as $group) {
            $groups[] = self::sanitize_group($group);
        }

        return [
            'id' => self::clean_id($raw['id'] ?? '', 'sec'),
            'label' => self::text($raw['label'] ?? '', 80),
            'layout' => $layout,
            'show_lead' => self::flag($raw['show_lead'] ?? ($layout !== 'row')),
            'show_aside' => self::flag($raw['show_aside'] ?? false),
            'lead' => self::sanitize_person(is_array($raw['lead'] ?? null) ? $raw['lead'] : []),
            'aside' => self::sanitize_person(is_array($raw['aside'] ?? null) ? $raw['aside'] : []),
            'members' => $members,
            'groups' => $groups,
        ];
    }

    /**
     * @param array<string, mixed> $raw
     * @return array<string, mixed>
     */
    private static function sanitize_group(array $raw): array {
        $members = [];
        foreach (array_slice(self::list_of($raw['members'] ?? null), 0, 30) as $person) {
            $members[] = self::sanitize_person($person);
        }

        $columns = (int) ($raw['columns'] ?? 1);

        return [
            'id' => self::clean_id($raw['id'] ?? '', 'grp'),
            'title' => self::text($raw['title'] ?? '', 80),
            'color' => self::color($raw['color'] ?? '', '#F5B400'),
            'columns' => $columns === 2 ? 2 : 1,
            'members' => $members,
        ];
    }

    /**
     * @param array<string, mixed> $raw
     * @return array<string, mixed>
     */
    private static function sanitize_person(array $raw): array {
        $variant = (string) ($raw['variant'] ?? 'light');

        return [
            'id' => self::clean_id($raw['id'] ?? '', 'p'),
            'initials' => self::initials($raw['initials'] ?? ''),
            'name' => self::text($raw['name'] ?? '', 120),
            'role' => self::text($raw['role'] ?? '', 160),
            'variant' => $variant === 'dark' ? 'dark' : 'light',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function person(string $id, string $initials, string $name, string $role, string $variant = 'light'): array {
        return self::sanitize_person([
            'id' => $id,
            'initials' => $initials,
            'name' => $name,
            'role' => $role,
            'variant' => $variant,
        ]);
    }

    /**
     * @param mixed $value
     * @return array<int, array<string, mixed>>
     */
    private static function list_of($value): array {
        if (!is_array($value)) {
            return [];
        }

        $items = [];
        foreach ($value as $item) {
            if (is_array($item)) {
                $items[] = $item;
            }
        }
        return $items;
    }

    /**
     * @param mixed $value
     */
    private static function text($value, int $max): string {
        $text = sanitize_text_field(is_scalar($value) ? (string) $value : '');
        if (mb_strlen($text) > $max) {
            $text = mb_substr($text, 0, $max);
        }
        return $text;
    }

    /**
     * @param mixed $value
     */
    private static function initials($value): string {
        return mb_strtoupper(self::text($value, 4));
    }

    /**
     * @param mixed $value
     */
    private static function color($value, string $fallback): string {
        $color = sanitize_hex_color(is_string($value) ? $value : '');
        return is_string($color) && $color !== '' ? $color : $fallback;
    }

    /**
     * @param mixed $value
     */
    private static function flag($value): bool {
        return $value === true || $value === 1 || $value === '1' || $value === 'true';
    }

    /**
     * @param mixed $value
     */
    private static function image_id($value): int {
        $id = absint($value);
        if ($id <= 0) {
            return 0;
        }
        return get_post_type($id) === 'attachment' ? $id : 0;
    }

    private static function image_url(int $id): string {
        if ($id <= 0) {
            return '';
        }
        $url = wp_get_attachment_image_url($id, 'large');
        return is_string($url) ? $url : '';
    }

    /**
     * @param mixed $value
     */
    private static function clean_id($value, string $prefix): string {
        $id = is_scalar($value) ? (string) $value : '';
        $id = preg_replace('/[^a-zA-Z0-9_-]/', '', $id) ?? '';
        if ($id === '') {
            $id = $prefix . substr(bin2hex(random_bytes(4)), 0, 8);
        }
        return substr($id, 0, 40);
    }
}
