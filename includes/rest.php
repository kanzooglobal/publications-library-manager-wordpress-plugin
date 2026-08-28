<?php
/**
 * REST endpoint powering the AJAX archive (live search + pagination).
 *
 * GET /wp-json/plm/v1/list
 *
 * Returns the rendered results fragment plus lightweight metadata. Rendering is
 * delegated to includes/render.php so the AJAX output is byte-for-byte the same
 * as the server-side first paint.
 *
 * @package Publications_Library_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register the route.
 */
function plm_register_rest_routes() {
    register_rest_route(
        'plm/v1',
        '/list',
        array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => 'plm_rest_list',
            'permission_callback' => '__return_true', // Public read-only listing.
            'args'                => array(
                'search'   => array( 'sanitize_callback' => 'sanitize_text_field' ),
                'paged'    => array( 'sanitize_callback' => 'absint', 'default' => 1 ),
                'category' => array( 'sanitize_callback' => 'sanitize_text_field' ),
                'per_page' => array( 'sanitize_callback' => 'absint' ),
                'orderby'  => array( 'sanitize_callback' => 'sanitize_text_field' ),
                'order'    => array( 'sanitize_callback' => 'sanitize_text_field' ),
                'pagination' => array( 'sanitize_callback' => 'sanitize_text_field', 'default' => 'yes' ),
                'base'     => array( 'sanitize_callback' => 'esc_url_raw' ),
            ),
        )
    );
}
add_action( 'rest_api_init', 'plm_register_rest_routes' );

/**
 * Handle a list request.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function plm_rest_list( WP_REST_Request $request ) {

    $per_page = $request->get_param( 'per_page' );
    $per_page = $per_page ? absint( $per_page ) : plm_get_setting( 'per_page', 6 );

    $params = array(
        'search'   => (string) $request->get_param( 'search' ),
        'paged'    => max( 1, absint( $request->get_param( 'paged' ) ) ),
        'category' => (string) $request->get_param( 'category' ),
        'per_page' => $per_page,
        'orderby'  => $request->get_param( 'orderby' ) ? $request->get_param( 'orderby' ) : 'menu_order date',
        'order'    => $request->get_param( 'order' ) ? $request->get_param( 'order' ) : 'ASC',
    );

    $query = new WP_Query( plm_build_query_args( $params ) );

    // Only trust a base URL that points at this site (prevents off-site hrefs).
    $base = (string) $request->get_param( 'base' );
    if ( $base && 0 !== strpos( $base, home_url() ) ) {
        $base = '';
    }

    $html = plm_render_results(
        $query,
        array(
            'search'          => $params['search'],
            'paged'           => $params['paged'],
            'show_pagination' => ( 'no' !== strtolower( (string) $request->get_param( 'pagination' ) ) ),
            'base'            => $base,
        )
    );

    return new WP_REST_Response(
        array(
            'html'      => $html,
            'found'     => (int) $query->found_posts,
            'max_pages' => (int) $query->max_num_pages,
            'paged'     => (int) $params['paged'],
        ),
        200
    );
}
