<?php
/**
 * Shortcode for the Publications Library.
 *
 *   [publications_library]
 *
 * Attributes:
 *   - category         (slug or comma-separated slugs)
 *   - posts_per_page   (default: Settings → Publications per page)
 *   - show_search      ("yes" / "no", default "yes")
 *   - show_pagination  ("yes" / "no", default "yes")
 *   - view             ("list" / "grid", default: Settings → Default layout)
 *   - orderby          (default "menu_order date")
 *   - order            (default "ASC")
 *
 * The first paint is fully server-rendered (works without JavaScript). When JS
 * is present, search and pagination upgrade to AJAX and the results region is
 * swapped in place — see assets/js/publications-library.js.
 *
 * @package Publications_Library_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Main archive shortcode.
 */
function plm_publications_library_shortcode( $atts ) {

    $atts = shortcode_atts(
        array(
            'category'        => '',
            'posts_per_page'  => plm_get_setting( 'per_page', 6 ),
            'show_search'     => 'yes',
            'show_pagination' => 'yes',
            'view'            => plm_get_setting( 'default_view', 'list' ),
            'orderby'         => 'menu_order date',
            'order'           => 'ASC',
        ),
        $atts,
        'publications_library'
    );

    $show_search     = ( 'no' !== strtolower( $atts['show_search'] ) );
    $show_pagination = ( 'no' !== strtolower( $atts['show_pagination'] ) );
    $view            = ( 'grid' === strtolower( $atts['view'] ) ) ? 'grid' : 'list';
    $per_page        = intval( $atts['posts_per_page'] );
    $orderby         = sanitize_text_field( $atts['orderby'] );
    $order           = ( 'DESC' === strtoupper( $atts['order'] ) ) ? 'DESC' : 'ASC';

    // Current page + search term (deep-linkable, and the no-JS fallback).
    $paged = 1;
    if ( isset( $_GET['plm_paged'] ) ) {
        $paged = max( 1, absint( $_GET['plm_paged'] ) );
    } elseif ( get_query_var( 'paged' ) ) {
        $paged = max( 1, (int) get_query_var( 'paged' ) );
    } elseif ( get_query_var( 'page' ) ) {
        $paged = max( 1, (int) get_query_var( 'page' ) );
    }

    $search_term = '';
    if ( isset( $_GET['plm_search'] ) ) {
        $search_term = sanitize_text_field( wp_unslash( $_GET['plm_search'] ) );
    }

    $query = new WP_Query(
        plm_build_query_args(
            array(
                'category' => $atts['category'],
                'per_page' => $per_page,
                'paged'    => $paged,
                'orderby'  => $orderby,
                'order'    => $order,
                'search'   => $search_term,
            )
        )
    );

    // Expose everything the template needs.
    set_query_var( 'plm_query',           $query );
    set_query_var( 'plm_search_term',     $search_term );
    set_query_var( 'plm_show_search',     $show_search );
    set_query_var( 'plm_show_pagination', $show_pagination );
    set_query_var( 'plm_paged',           $paged );
    set_query_var( 'plm_view',            $view );
    set_query_var(
        'plm_config',
        array(
            'category' => $atts['category'],
            'per_page' => $per_page,
            'orderby'  => $orderby,
            'order'    => $order,
            'view'     => $view,
            'search'   => $show_search ? 'yes' : 'no',
            'pagination' => $show_pagination ? 'yes' : 'no',
        )
    );

    ob_start();
    plm_load_template( 'archive-publications.php' );
    wp_reset_postdata();

    return ob_get_clean();
}
add_shortcode( 'publications_library', 'plm_publications_library_shortcode' );

/**
 * Template loader helper — prefers a theme override in
 *   /wp-content/themes/<theme>/publications-library-manager/<file>
 * then falls back to the plugin's templates folder.
 */
function plm_load_template( $template_name ) {

    $theme_template = locate_template( array( 'publications-library-manager/' . $template_name ) );

    if ( $theme_template ) {
        include $theme_template;
    } elseif ( file_exists( PLM_TEMPLATE_DIR . $template_name ) ) {
        include PLM_TEMPLATE_DIR . $template_name;
    }
}
