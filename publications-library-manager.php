<?php
/**
 * Plugin Name:       Publications Library Manager
 * Plugin URI:        https://kanzooglobal.com
 * Description:       Manage and display a library of PDF publications/books with cover images, descriptions, and a masked, embedded PDF reader. Shortcode archive with AJAX live-search, list/grid views, brand pagination, categories, and a settings page.
 * Version:           1.2.8
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Kanzoo Global
 * Author URI:        https://kanzooglobal.com
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       plm
 * Domain Path:       /languages
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Core plugin constants.
 */
define( 'PLM_VERSION',     '1.2.8' );
define( 'PLM_PLUGIN_FILE', __FILE__ );
define( 'PLM_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'PLM_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );
define( 'PLM_TEMPLATE_DIR', PLM_PLUGIN_DIR . 'templates/' );

/**
 * Include core files.
 */
require_once PLM_PLUGIN_DIR . 'includes/settings.php';
require_once PLM_PLUGIN_DIR . 'includes/post-type.php';
require_once PLM_PLUGIN_DIR . 'includes/meta-boxes.php';
require_once PLM_PLUGIN_DIR . 'includes/render.php';
require_once PLM_PLUGIN_DIR . 'includes/shortcodes.php';
require_once PLM_PLUGIN_DIR . 'includes/rest.php';
require_once PLM_PLUGIN_DIR . 'includes/pdf-stream.php';
require_once PLM_PLUGIN_DIR . 'includes/single-template.php';

/**
 * Enqueue frontend CSS / JS.
 *
 * The asset version mirrors the plugin version so cache-busting is automatic on every release.
 */
function plm_enqueue_frontend_assets() {

    // Only load the assets where they are actually needed: shortcode pages, the archive
    // and single publication pages.
    $is_publication = is_singular( 'publication' ) || is_post_type_archive( 'publication' ) || is_tax( 'publication_category' );

    global $post;
    $has_shortcode = ( $post instanceof WP_Post ) && has_shortcode( $post->post_content, 'publications_library' );

    if ( ! $is_publication && ! $has_shortcode ) {
        return;
    }

    wp_enqueue_style(
        'plm-frontend',
        PLM_PLUGIN_URL . 'assets/css/publications-library.css',
        array(),
        PLM_VERSION
    );

    wp_enqueue_script(
        'plm-frontend',
        PLM_PLUGIN_URL . 'assets/js/publications-library.js',
        array(),
        PLM_VERSION,
        true
    );
}
add_action( 'wp_enqueue_scripts', 'plm_enqueue_frontend_assets' );

/**
 * Enqueue admin assets and ensure the WordPress media uploader is available
 * on the publication edit screen.
 */
function plm_enqueue_admin_assets( $hook ) {

    $screen = get_current_screen();
    if ( ! $screen || 'publication' !== $screen->post_type ) {
        return;
    }

    wp_enqueue_media();

    wp_enqueue_style(
        'plm-admin',
        PLM_PLUGIN_URL . 'assets/css/publications-library.css',
        array(),
        PLM_VERSION
    );

    wp_enqueue_script(
        'plm-admin',
        PLM_PLUGIN_URL . 'assets/js/publications-library.js',
        array( 'jquery' ),
        PLM_VERSION,
        true
    );
}
add_action( 'admin_enqueue_scripts', 'plm_enqueue_admin_assets' );

/**
 * Plugin activation: register the CPT once so its rewrite rules can be flushed.
 */
function plm_activate() {
    plm_register_post_type();
    plm_register_taxonomy();
    plm_register_pdf_endpoint();
    flush_rewrite_rules();
    update_option( 'plm_rewrites_version', PLM_VERSION );
}
register_activation_hook( __FILE__, 'plm_activate' );

/**
 * Plugin deactivation: flush the rewrite rules so the custom slug is removed cleanly.
 */
function plm_deactivate() {
    flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'plm_deactivate' );
