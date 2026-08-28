<?php
/**
 * Single-publication template routing + archive redirect.
 *
 * The archive is now handled exclusively by the [publications_library]
 * shortcode, so the plugin no longer renders its own archive page. If a visitor
 * lands on the bare post-type-archive URL (or a category URL), they are
 * gracefully redirected to the page that holds the shortcode (configured in
 * Publications → Settings → "Back to Publications" link).
 *
 * Single publication pages are still routed through the plugin's template so
 * the design is theme-independent. Theme authors can override it at:
 *   themes/<theme>/publications-library-manager/single-publication.php
 *
 * @package Publications_Library_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Route single pages through the plugin template; redirect the archive.
 */
function plm_template_redirect() {

    // Single publication page — use the plugin template (theme-overridable).
    if ( is_singular( 'publication' ) ) {
        $template_file = plm_locate_template( 'single-publication.php' );
        if ( $template_file ) {
            add_filter(
                'template_include',
                function () use ( $template_file ) {
                    return $template_file;
                },
                99
            );
        }
        return;
    }

    // Shortcode-only: WordPress no longer generates a publication archive.
    // Only step in for a genuinely DEAD archive URL — the bare base /<slug>/
    // that resolves to nothing (a real 404). Because we require is_404(), a
    // manually-created Page at /<slug>/ (for example the page that holds the
    // [publications_library] shortcode) renders normally and is NEVER
    // redirected. A leftover archive query (stale rewrite rules) is also
    // caught defensively via is_post_type_archive().
    $slug = plm_get_setting( 'single_slug', 'publications' );
    $req  = isset( $GLOBALS['wp']->request ) ? untrailingslashit( $GLOBALS['wp']->request ) : '';

    $dead_archive = is_post_type_archive( 'publication' )
        || ( is_404() && '' !== $slug && $req === $slug );

    if ( $dead_archive ) {
        $back = plm_get_back_link();
        $dest = $back ? $back : home_url( '/' );

        // Guard against redirecting the base URL onto itself (loop).
        if ( untrailingslashit( $dest ) !== untrailingslashit( home_url( '/' . $slug ) ) ) {
            wp_safe_redirect( $dest, 302 );
            exit;
        }
    }
}
add_action( 'template_redirect', 'plm_template_redirect' );

/**
 * Locate a template, preferring the theme override.
 */
function plm_locate_template( $template_name ) {

    $theme_template = locate_template( array( 'publications-library-manager/' . $template_name ) );

    if ( $theme_template ) {
        return $theme_template;
    }

    $plugin_template = PLM_TEMPLATE_DIR . $template_name;

    return file_exists( $plugin_template ) ? $plugin_template : '';
}
