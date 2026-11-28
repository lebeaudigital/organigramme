<?php
/**
 * Mise à jour automatique via les releases GitHub
 * (https://github.com/lebeaudigital/organigramme).
 *
 * Dès qu'une release est publiée avec un tag supérieur (ex. v1.0.1),
 * WordPress la propose dans Extensions → Mises à jour disponibles.
 * L'archive GitHub est renommée selon le dossier déjà installé.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Organigramme_Updater {

    public const TRANSIENT = 'organigramme_github_release';

    private static ?Organigramme_Updater $instance = null;

    private string $slug;
    private string $plugin_file;
    private string $github_username;
    private string $github_repo;

    /** @var array<string, mixed> */
    private array $plugin_data;

    private ?object $github_response = null;
    private string $last_error = '';

    public static function get_instance(): Organigramme_Updater {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->slug = ORGANIGRAMME_SLUG;
        $this->plugin_file = ORGANIGRAMME_BASENAME;
        $this->github_username = ORGANIGRAMME_GITHUB_USER;
        $this->github_repo = ORGANIGRAMME_GITHUB_REPO;

        if (!function_exists('get_plugin_data')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        // Sans traduction : ce constructeur tourne avant que le text domain soit prêt.
        $this->plugin_data = get_plugin_data(ORGANIGRAMME_FILE, false, false);
        $this->init_hooks();
    }

    private function init_hooks(): void {
        add_filter('pre_set_site_transient_update_plugins', [$this, 'check_update']);
        add_filter('plugins_api', [$this, 'plugin_info'], 20, 3);
        add_filter('upgrader_source_selection', [$this, 'source_selection'], 10, 4);
        add_filter('upgrader_post_install', [$this, 'post_install'], 10, 3);
        add_filter('plugin_row_meta', [$this, 'plugin_row_meta'], 10, 2);
        add_filter('plugin_action_links_' . ORGANIGRAMME_BASENAME, [$this, 'plugin_action_links']);
        add_action('admin_init', [$this, 'handle_force_check']);
    }

    /**
     * WordPress peut passer false, null ou un tableau à ce filtre.
     *
     * @param mixed $transient
     * @return mixed
     */
    public function check_update($transient) {
        if (!is_object($transient) || empty($transient->checked) || !is_array($transient->checked)) {
            return $transient;
        }

        $release = $this->get_github_release();
        if ($release === null || !isset($release->tag_name)) {
            return $transient;
        }

        $github_version = ltrim((string) $release->tag_name, 'vV');
        $current_version = (string) ($this->plugin_data['Version'] ?? ORGANIGRAMME_VERSION);

        if (!isset($transient->response) || !is_array($transient->response)) {
            $transient->response = [];
        }

        if (version_compare($github_version, $current_version, '>')) {
            $transient->response[$this->plugin_file] = (object) [
                'id' => $this->plugin_file,
                'slug' => $this->slug,
                'plugin' => $this->plugin_file,
                'new_version' => $github_version,
                'url' => $this->github_url(),
                'package' => $this->download_url($release),
                'tested' => '6.9',
                'requires' => '6.0',
                'requires_php' => '8.0',
                'icons' => [],
                'banners' => [],
                'banners_rtl' => [],
                'compatibility' => new stdClass(),
            ];
        }

        return $transient;
    }

    /**
     * @param mixed $result
     * @param mixed $action
     * @param mixed $args
     * @return mixed
     */
    public function plugin_info($result, $action, $args) {
        if ($action !== 'plugin_information') {
            return $result;
        }
        if (is_array($args)) {
            $args = (object) $args;
        }
        if (!is_object($args) || ($args->slug ?? '') !== $this->slug) {
            return $result;
        }

        $release = $this->get_github_release();
        if ($release === null) {
            return $result;
        }

        return (object) [
            'name' => $this->plugin_data['Name'] ?? 'Organigramme',
            'slug' => $this->slug,
            'version' => ltrim((string) ($release->tag_name ?? ''), 'vV'),
            'author' => $this->plugin_data['Author'] ?? 'Le Beau Digital',
            'author_profile' => 'https://github.com/' . $this->github_username,
            'homepage' => $this->github_url(),
            'requires' => '6.0',
            'tested' => '6.9',
            'requires_php' => '8.0',
            'last_updated' => $release->published_at ?? '',
            'sections' => [
                'description' => $this->plugin_data['Description'] ?? '',
                'changelog' => $this->format_changelog($release),
                'installation' => $this->installation_instructions(),
            ],
            'download_link' => $this->download_url($release),
        ];
    }

    /**
     * Le zip GitHub s'extrait dans un dossier du type
     * lebeaudigital-organigramme-<hash>. On le renomme avant la copie
     * pour que WordPress remplace le dossier déjà installé.
     *
     * @param mixed $source
     * @param mixed $remote_source
     * @param mixed $upgrader
     * @param mixed $hook_extra
     * @return mixed
     */
    public function source_selection($source, $remote_source = '', $upgrader = null, $hook_extra = []) {
        unset($upgrader);

        if (is_wp_error($source) || !is_string($source)) {
            return $source;
        }
        if (!is_array($hook_extra) || ($hook_extra['plugin'] ?? '') !== $this->plugin_file) {
            return $source;
        }

        $folder = dirname($this->plugin_file);
        if ($folder === '.' || $folder === '') {
            return $source;
        }

        global $wp_filesystem;
        if (!$wp_filesystem || !is_string($remote_source) || $remote_source === '') {
            return $source;
        }

        $from = trailingslashit($source);
        $to = trailingslashit($remote_source) . $folder . '/';
        if (untrailingslashit($from) === untrailingslashit($to)) {
            return $to;
        }

        if ($wp_filesystem->exists($to)) {
            $wp_filesystem->delete($to, true);
        }
        if (!$wp_filesystem->move($from, $to)) {
            return new WP_Error(
                'organigramme_rename_failed',
                __('Impossible de préparer le dossier de la mise à jour GitHub.', 'organigramme')
            );
        }

        return $to;
    }

    /**
     * @param mixed $response
     * @param mixed $hook_extra
     * @param mixed $result
     * @return mixed
     */
    public function post_install($response, $hook_extra, $result) {
        unset($response);

        if (!is_array($result)) {
            return $result;
        }
        if (!is_array($hook_extra) || ($hook_extra['plugin'] ?? '') !== $this->plugin_file) {
            return $result;
        }

        global $wp_filesystem;
        $folder = dirname($this->plugin_file);
        if ($folder !== '.' && $folder !== '' && $wp_filesystem && !empty($result['destination'])) {
            $plugin_folder = wp_normalize_path(untrailingslashit(WP_PLUGIN_DIR . '/' . $folder));
            $installed_to = wp_normalize_path(untrailingslashit((string) $result['destination']));
            if ($installed_to !== $plugin_folder) {
                if ($wp_filesystem->exists($plugin_folder)) {
                    $wp_filesystem->delete($plugin_folder, true);
                }
                if ($wp_filesystem->move($result['destination'], $plugin_folder)) {
                    $result['destination'] = $plugin_folder;
                }
            }
        }

        if (!function_exists('is_plugin_active')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        if (!is_plugin_active($this->plugin_file)) {
            activate_plugin($this->plugin_file);
        }

        delete_transient(self::TRANSIENT);
        $this->github_response = null;
        return $result;
    }

    /**
     * @param mixed $links
     * @param mixed $file
     * @return mixed
     */
    public function plugin_row_meta($links, $file) {
        if (!is_array($links) || !is_string($file) || $file !== $this->plugin_file) {
            return $links;
        }

        $links[] = '<a href="' . esc_url($this->github_url()) . '" target="_blank" rel="noopener">GitHub</a>';
        $links[] = '<a href="' . esc_url($this->github_url('/releases')) . '" target="_blank" rel="noopener">'
            . esc_html__('Releases', 'organigramme') . '</a>';
        $links[] = '<a href="' . esc_url($this->github_url('/issues')) . '" target="_blank" rel="noopener">'
            . esc_html__('Signaler un bug', 'organigramme') . '</a>';
        return $links;
    }

    /**
     * @param mixed $links
     * @return mixed
     */
    public function plugin_action_links($links) {
        if (!is_array($links)) {
            return $links;
        }

        array_unshift(
            $links,
            '<a href="' . esc_url(admin_url('admin.php?page=organigramme')) . '">'
            . esc_html__('Organigrammes', 'organigramme') . '</a>'
        );

        $url = wp_nonce_url(
            add_query_arg('organigramme_force_update', '1', admin_url('plugins.php')),
            'organigramme_force_update'
        );
        $links[] = '<a href="' . esc_url($url) . '">' . esc_html__('Vérifier la MàJ', 'organigramme') . '</a>';
        return $links;
    }

    public function handle_force_check(): void {
        if (!isset($_GET['organigramme_force_update'])) {
            return;
        }
        if (!wp_verify_nonce(
            sanitize_text_field(wp_unslash((string) ($_GET['_wpnonce'] ?? ''))),
            'organigramme_force_update'
        )) {
            return;
        }
        if (!current_user_can('update_plugins')) {
            return;
        }

        delete_transient(self::TRANSIENT);
        delete_site_transient('update_plugins');
        $this->github_response = null;
        $this->last_error = '';

        $release = $this->get_github_release();
        $current_version = (string) ($this->plugin_data['Version'] ?? ORGANIGRAMME_VERSION);

        if ($release === null) {
            $error = $this->last_error;
            add_action('admin_notices', static function () use ($error): void {
                $message = __('Organigramme : impossible de lire la dernière release GitHub.', 'organigramme');
                if ($error !== '') {
                    $message .= ' ' . $error;
                }
                echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html($message) . '</p></div>';
            });
            return;
        }

        $github_version = ltrim((string) $release->tag_name, 'vV');

        if (version_compare($github_version, $current_version, '>')) {
            add_action('admin_notices', static function () use ($github_version, $current_version): void {
                echo '<div class="notice notice-success is-dismissible"><p>';
                echo esc_html(sprintf(
                    /* translators: 1: version installée, 2: version GitHub */
                    __('Organigramme : mise à jour disponible, version %1$s → %2$s.', 'organigramme'),
                    $current_version,
                    $github_version
                ));
                echo ' <a href="' . esc_url(admin_url('update-core.php')) . '">'
                    . esc_html__('Mettre à jour maintenant', 'organigramme') . '</a>';
                echo '</p></div>';
            });
            return;
        }

        add_action('admin_notices', static function () use ($current_version, $github_version): void {
            echo '<div class="notice notice-success is-dismissible"><p>'
                . esc_html(sprintf(
                    /* translators: 1: version installée, 2: version GitHub */
                    __('Organigramme est à jour (version %1$s). Dernière release GitHub : %2$s.', 'organigramme'),
                    $current_version,
                    $github_version
                ))
                . '</p></div>';
        });
    }

    private function get_github_release(): ?object {
        if ($this->github_response !== null) {
            return $this->github_response;
        }

        $cached = get_transient(self::TRANSIENT);
        if (is_object($cached) && isset($cached->tag_name)) {
            $this->github_response = $cached;
            return $this->github_response;
        }

        $result = (new Organigramme_API_GitHub())->latest_release();
        if (!is_object($result['release'] ?? null)) {
            $this->last_error = (string) ($result['error'] ?? '');
            return null;
        }

        set_transient(self::TRANSIENT, $result['release'], 6 * HOUR_IN_SECONDS);
        $this->github_response = $result['release'];
        return $this->github_response;
    }

    private function download_url(object $release): string {
        if (!empty($release->assets) && (is_array($release->assets) || $release->assets instanceof Traversable)) {
            foreach ($release->assets as $asset) {
                if (!is_object($asset)) {
                    continue;
                }
                $name = (string) ($asset->name ?? '');
                if ($name !== '' && substr($name, -4) === '.zip') {
                    return (string) ($asset->browser_download_url ?? '');
                }
            }
        }

        return (string) ($release->zipball_url ?? '');
    }

    private function format_changelog(object $release): string {
        $out = '<h4>' . esc_html((string) ($release->tag_name ?? '')) . '</h4>';
        if (!empty($release->body)) {
            $body = esc_html((string) $release->body);
            $body = preg_replace('/^### (.+)$/m', '<h5>$1</h5>', $body);
            $body = preg_replace('/^## (.+)$/m', '<h4>$1</h4>', $body);
            $body = preg_replace('/^[\*\-] (.+)$/m', '<li>$1</li>', $body);
            $out .= '<p>' . nl2br((string) $body) . '</p>';
        }

        if (!empty($release->html_url)) {
            $out .= '<p><a href="' . esc_url((string) $release->html_url) . '" target="_blank" rel="noopener">'
                . esc_html__('Voir la release sur GitHub', 'organigramme') . '</a></p>';
        }

        return $out;
    }

    private function installation_instructions(): string {
        return '<ol>'
            . '<li>' . esc_html__('Téléversez le dossier du plugin dans wp-content/plugins, ou mettez-le à jour depuis WordPress.', 'organigramme') . '</li>'
            . '<li>' . esc_html__('Activez Organigramme dans le menu Extensions.', 'organigramme') . '</li>'
            . '<li>' . esc_html__('Ouvrez le menu Organigrammes, composez le bureau, les membres et les groupes, puis collez le shortcode dans une page.', 'organigramme') . '</li>'
            . '</ol>';
    }

    private function github_url(string $path = ''): string {
        return 'https://github.com/' . $this->github_username . '/' . $this->github_repo . $path;
    }
}
