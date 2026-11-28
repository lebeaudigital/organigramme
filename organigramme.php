<?php
/**
 * Plugin Name: Organigramme
 * Plugin URI: https://github.com/lebeaudigital/organigramme
 * Description: Créez des organigrammes de club ou d'association — bureau, membres et groupes — puis affichez-les par shortcode ou bloc.
 * Version: 1.0.0
 * Author: Le Beau Digital
 * Author URI: https://lebeaudigital.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: organigramme
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Update URI: https://github.com/lebeaudigital/organigramme
 * GitHub Plugin URI: lebeaudigital/organigramme
 * GitHub Branch: main
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ORGANIGRAMME_VERSION', '1.0.0');
define('ORGANIGRAMME_FILE', __FILE__);
define('ORGANIGRAMME_DIR', plugin_dir_path(__FILE__));
define('ORGANIGRAMME_URL', plugin_dir_url(__FILE__));
define('ORGANIGRAMME_BASENAME', plugin_basename(__FILE__));
define('ORGANIGRAMME_GITHUB_USER', 'lebeaudigital');
define('ORGANIGRAMME_GITHUB_REPO', 'organigramme');

$organigramme_slug = dirname(ORGANIGRAMME_BASENAME);
if ($organigramme_slug === '.' || $organigramme_slug === '') {
    $organigramme_slug = 'organigramme';
}
define('ORGANIGRAMME_SLUG', $organigramme_slug);

require_once ORGANIGRAMME_DIR . 'includes/class-organigramme-plugin.php';

Organigramme_Plugin::get_instance();
