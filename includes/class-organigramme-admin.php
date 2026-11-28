<?php
/**
 * Écrans d'administration : liste et éditeur.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Organigramme_Admin {

    private static ?Organigramme_Admin $instance = null;

    public static function get_instance(): Organigramme_Admin {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_enqueue_scripts', [$this, 'assets']);
        add_filter('script_loader_tag', [$this, 'mark_module_scripts'], 10, 3);
    }

    public function menu(): void {
        add_menu_page(
            __('Organigrammes', 'organigramme'),
            __('Organigrammes', 'organigramme'),
            'edit_pages',
            'organigramme',
            [$this, 'render_page'],
            'dashicons-networking',
            58
        );
    }

    public function render_page(): void {
        if (!Organigramme_Plugin::can_manage()) {
            wp_die(esc_html__('Vous ne pouvez pas gérer les organigrammes.', 'organigramme'));
        }

        $action = isset($_GET['action']) ? sanitize_key(wp_unslash((string) $_GET['action'])) : 'list';
        if ($action === 'new' || $action === 'edit') {
            $this->render_editor($action);
            return;
        }

        $charts = Organigramme_Chart::summaries();
        include ORGANIGRAMME_DIR . 'templates/admin/list-page.php';
    }

    private function render_editor(string $action): void {
        $is_new = $action === 'new';
        $post_id = $is_new ? 0 : absint($_GET['chart'] ?? 0);
        $chart = $is_new ? null : Organigramme_Chart::present($post_id);

        if (!$is_new && $chart === null) {
            echo '<div class="wrap"><h1>' . esc_html__('Organigramme', 'organigramme') . '</h1>';
            echo '<div class="notice notice-error"><p>' . esc_html__('Cet organigramme est introuvable.', 'organigramme') . '</p></div>';
            echo '<p><a href="' . esc_url(admin_url('admin.php?page=organigramme')) . '">' . esc_html__('Retour à la liste', 'organigramme') . '</a></p></div>';
            return;
        }

        include ORGANIGRAMME_DIR . 'templates/admin/editor-page.php';
    }

    public function assets(string $hook): void {
        if ($hook !== 'toplevel_page_organigramme') {
            return;
        }

        Organigramme_Frontend::register();
        wp_enqueue_style('organigramme-frontend');
        wp_enqueue_style(
            'organigramme-admin',
            ORGANIGRAMME_URL . 'assets/css/admin.css',
            ['organigramme-frontend'],
            ORGANIGRAMME_VERSION
        );

        $action = isset($_GET['action']) ? sanitize_key(wp_unslash((string) $_GET['action'])) : 'list';
        $is_editor = $action === 'new' || $action === 'edit';

        if ($is_editor) {
            wp_enqueue_media();
            wp_enqueue_script(
                'organigramme-editor',
                ORGANIGRAMME_URL . 'assets/js/admin/editor.js',
                [],
                ORGANIGRAMME_VERSION,
                true
            );
            wp_localize_script('organigramme-editor', 'OrganigrammeAdmin', $this->editor_config($action));
            return;
        }

        wp_enqueue_script(
            'organigramme-list',
            ORGANIGRAMME_URL . 'assets/js/admin/list.js',
            [],
            ORGANIGRAMME_VERSION,
            true
        );
        wp_localize_script('organigramme-list', 'OrganigrammeAdmin', $this->shared_config());
    }

    /**
     * @return array<string, mixed>
     */
    private function shared_config(): array {
        return [
            'restUrl' => esc_url_raw(rest_url(Organigramme_API_Routes::NAMESPACE . '/')),
            'nonce' => wp_create_nonce('wp_rest'),
            'version' => ORGANIGRAMME_VERSION,
            'listUrl' => admin_url('admin.php?page=organigramme'),
            'newUrl' => admin_url('admin.php?page=organigramme&action=new'),
            'editorUrl' => admin_url('admin.php?page=organigramme&action=edit&chart='),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function editor_config(string $action): array {
        $config = $this->shared_config();
        if ($action === 'new') {
            $chart = Organigramme_Chart::defaults();
            $chart['id'] = 0;
            $chart['title'] = '';
            $chart['status'] = 'publish';
            $chart['logo_url'] = '';
            $chart['decor_url'] = '';
        } else {
            $chart = Organigramme_Chart::present(absint($_GET['chart'] ?? 0));
            if ($chart === null) {
                $chart = Organigramme_Chart::defaults();
                $chart['id'] = 0;
            }
        }

        $config['chart'] = $chart;
        return $config;
    }

    public function mark_module_scripts(string $tag, string $handle, string $src): string {
        unset($src);
        if (!in_array($handle, ['organigramme-editor', 'organigramme-list', 'organigramme-print'], true)) {
            return $tag;
        }

        $updated = preg_replace_callback(
            '/<script\b([^>]*)>\s*<\/script>/i',
            static function (array $matches): string {
                $attrs = $matches[1];
                if (!str_contains($attrs, ' src=')) {
                    return $matches[0];
                }
                if (preg_match('/\stype=/i', $attrs)) {
                    $attrs = preg_replace('/\stype=(\'|")[^\'"]*\1/i', ' type="module"', $attrs) ?? $attrs;
                } else {
                    $attrs .= ' type="module"';
                }
                return '<script' . $attrs . '></script>';
            },
            $tag
        );

        return is_string($updated) ? $updated : $tag;
    }
}
