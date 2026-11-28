<?php
/**
 * Point d'entrée : charge les classes et branche les hooks WordPress.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Organigramme_Plugin {

    private static ?Organigramme_Plugin $instance = null;

    public static function get_instance(): Organigramme_Plugin {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Éditeurs et administrateurs (edit_pages).
     */
    public static function can_manage(): bool {
        return current_user_can('edit_pages');
    }

    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }

    private function load_dependencies(): void {
        require_once ORGANIGRAMME_DIR . 'includes/class-organigramme-post-type.php';
        require_once ORGANIGRAMME_DIR . 'includes/class-organigramme-chart.php';
        require_once ORGANIGRAMME_DIR . 'includes/class-organigramme-renderer.php';
        require_once ORGANIGRAMME_DIR . 'includes/class-organigramme-frontend.php';
        require_once ORGANIGRAMME_DIR . 'includes/class-organigramme-shortcode.php';
        require_once ORGANIGRAMME_DIR . 'includes/class-organigramme-block.php';
        require_once ORGANIGRAMME_DIR . 'includes/class-organigramme-admin.php';
        require_once ORGANIGRAMME_DIR . 'includes/class-organigramme-updater.php';

        require_once ORGANIGRAMME_DIR . 'api/class-organigramme-api-github.php';
        require_once ORGANIGRAMME_DIR . 'api/class-organigramme-api-charts.php';
        require_once ORGANIGRAMME_DIR . 'api/class-organigramme-api-preview.php';
        require_once ORGANIGRAMME_DIR . 'api/class-organigramme-api-routes.php';
    }

    private function init_hooks(): void {
        register_activation_hook(ORGANIGRAMME_FILE, [$this, 'activate']);
        register_deactivation_hook(ORGANIGRAMME_FILE, [$this, 'deactivate']);

        add_action('init', [Organigramme_Post_Type::class, 'register']);
        add_action('init', [Organigramme_Shortcode::class, 'register']);
        add_action('init', [Organigramme_Block::class, 'register']);
        add_action('plugins_loaded', [$this, 'load_textdomain']);
        add_action('rest_api_init', [Organigramme_API_Routes::class, 'register']);

        Organigramme_Frontend::register_assets();

        // Le cron de WordPress n'est pas une requête d'administration :
        // l'updater doit quand même être là pour remplir le transient.
        Organigramme_Updater::get_instance();

        if (is_admin()) {
            Organigramme_Admin::get_instance();
        }
    }

    public function load_textdomain(): void {
        load_plugin_textdomain(
            'organigramme',
            false,
            dirname(ORGANIGRAMME_BASENAME) . '/languages'
        );
    }

    public function activate(): void {
        Organigramme_Post_Type::register();
        flush_rewrite_rules();
    }

    public function deactivate(): void {
        delete_transient(Organigramme_Updater::TRANSIENT);
        flush_rewrite_rules();
    }
}
