<?php
/**
 * Archive template — rendered by the [publications_library] shortcode.
 *
 * Variables exposed via set_query_var():
 *   - plm_query           (WP_Query)
 *   - plm_search_term     (string)
 *   - plm_show_search     (bool)
 *   - plm_show_pagination (bool)
 *   - plm_paged           (int)
 *   - plm_view            (string: list|grid)
 *   - plm_config          (array — echoed as data-attrs for the JS)
 *
 * @package Publications_Library_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$plm_query           = get_query_var( 'plm_query' );
$plm_search_term     = get_query_var( 'plm_search_term' );
$plm_show_search     = get_query_var( 'plm_show_search' );
$plm_show_pagination = get_query_var( 'plm_show_pagination' );
$plm_paged           = get_query_var( 'plm_paged' );
$plm_view            = get_query_var( 'plm_view' );
$plm_config          = get_query_var( 'plm_config' );

if ( ! ( $plm_query instanceof WP_Query ) ) {
    return;
}

$plm_view   = ( 'grid' === $plm_view ) ? 'grid' : 'list';
$plm_config = is_array( $plm_config ) ? $plm_config : array();
?>

<div
    class="plm-wrapper plm-view-<?php echo esc_attr( $plm_view ); ?>"
    data-plm-rest="<?php echo esc_url( rest_url( 'plm/v1/list' ) ); ?>"
    data-plm-nonce="<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ); ?>"
    data-plm-category="<?php echo esc_attr( isset( $plm_config['category'] ) ? $plm_config['category'] : '' ); ?>"
    data-plm-per-page="<?php echo esc_attr( isset( $plm_config['per_page'] ) ? $plm_config['per_page'] : 6 ); ?>"
    data-plm-orderby="<?php echo esc_attr( isset( $plm_config['orderby'] ) ? $plm_config['orderby'] : 'menu_order date' ); ?>"
    data-plm-order="<?php echo esc_attr( isset( $plm_config['order'] ) ? $plm_config['order'] : 'ASC' ); ?>"
    data-plm-pagination="<?php echo esc_attr( isset( $plm_config['pagination'] ) ? $plm_config['pagination'] : 'yes' ); ?>"
    data-plm-view="<?php echo esc_attr( $plm_view ); ?>"
>

    <div class="plm-toolbar">

        <?php if ( $plm_show_search ) : ?>
            <form class="plm-search-form" method="get" action="" role="search">
                <div class="plm-search-inner">
                    <svg class="plm-search-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input
                        type="search"
                        name="plm_search"
                        class="plm-search-input"
                        value="<?php echo esc_attr( $plm_search_term ); ?>"
                        placeholder="<?php esc_attr_e( 'Search publications…', 'plm' ); ?>"
                        aria-label="<?php esc_attr_e( 'Search publications', 'plm' ); ?>"
                        autocomplete="off"
                    >
                    <button type="button" class="plm-search-clear<?php echo $plm_search_term ? '' : ' is-hidden'; ?>" aria-label="<?php esc_attr_e( 'Clear search', 'plm' ); ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </button>
                    <?php // No submit button: Enter submits for no-JS users, JS handles live search. ?>
                    <noscript><button type="submit" class="plm-search-submit"><?php esc_html_e( 'Search', 'plm' ); ?></button></noscript>
                </div>
            </form>
        <?php endif; ?>

        <div class="plm-view-toggle" role="group" aria-label="<?php esc_attr_e( 'Choose layout', 'plm' ); ?>">
            <button type="button" class="plm-view-btn<?php echo ( 'list' === $plm_view ) ? ' is-active' : ''; ?>" data-view="list" aria-label="<?php esc_attr_e( 'List view', 'plm' ); ?>" aria-pressed="<?php echo ( 'list' === $plm_view ) ? 'true' : 'false'; ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line>
                    <line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line>
                </svg>
            </button>
            <button type="button" class="plm-view-btn<?php echo ( 'grid' === $plm_view ) ? ' is-active' : ''; ?>" data-view="grid" aria-label="<?php esc_attr_e( 'Grid view', 'plm' ); ?>" aria-pressed="<?php echo ( 'grid' === $plm_view ) ? 'true' : 'false'; ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect>
                </svg>
            </button>
        </div>

    </div>

    <div class="plm-results" aria-live="polite" aria-busy="false">
        <?php
        echo plm_render_results( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            $plm_query,
            array(
                'search'          => $plm_search_term,
                'paged'           => $plm_paged,
                'show_pagination' => $plm_show_pagination,
            )
        );
        ?>
    </div>

</div>
