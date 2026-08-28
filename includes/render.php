<?php
/**
 * Shared rendering helpers.
 *
 * These functions are the single source of truth for the archive markup. They
 * are used both for the initial server-side render (the shortcode) and for
 * AJAX responses (the REST endpoint), so search / pagination / view all behave
 * identically with or without JavaScript.
 *
 * @package Publications_Library_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Build the WP_Query arguments for a library request.
 *
 * @param array $params {
 *     @type string $category  Comma-separated category slugs.
 *     @type int    $per_page  Posts per page.
 *     @type int    $paged     Current page.
 *     @type string $orderby   Orderby value.
 *     @type string $order     ASC|DESC.
 *     @type string $search    Search term.
 * }
 * @return array WP_Query args.
 */
function plm_build_query_args( $params ) {

    $params = wp_parse_args(
        $params,
        array(
            'category' => '',
            'per_page' => plm_get_setting( 'per_page', 6 ),
            'paged'    => 1,
            'orderby'  => 'menu_order date',
            'order'    => 'ASC',
            'search'   => '',
        )
    );

    $args = array(
        'post_type'      => 'publication',
        'post_status'    => 'publish',
        'posts_per_page' => max( 1, intval( $params['per_page'] ) ),
        'paged'          => max( 1, intval( $params['paged'] ) ),
        'orderby'        => sanitize_text_field( $params['orderby'] ),
        'order'          => ( 'DESC' === strtoupper( $params['order'] ) ) ? 'DESC' : 'ASC',
        'no_found_rows'  => false,
    );

    if ( ! empty( $params['category'] ) ) {
        $slugs = array_map( 'sanitize_title', array_map( 'trim', explode( ',', $params['category'] ) ) );
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'publication_category',
                'field'    => 'slug',
                'terms'    => $slugs,
            ),
        );
    }

    if ( '' !== trim( (string) $params['search'] ) ) {
        $args['s'] = sanitize_text_field( $params['search'] );
    }

    return $args;
}

/**
 * Render a single publication card.
 *
 * The same markup serves both views — CSS hides the description/actions in
 * grid mode, so switching layout never needs a re-fetch.
 *
 * @param int $post_id Publication ID.
 * @return string
 */
function plm_render_card( $post_id ) {

    $permalink  = get_permalink( $post_id );
    $title      = get_the_title( $post_id );
    $cover_url  = get_the_post_thumbnail_url( $post_id, 'medium_large' );
    $short_desc = get_post_meta( $post_id, '_plm_short_description', true );

    if ( ! $short_desc ) {
        $short_desc = get_the_excerpt( $post_id );
    }

    // Masked endpoints — only when a PDF is attached.
    $has_pdf      = get_post_meta( $post_id, '_plm_pdf_url', true ) || get_post_meta( $post_id, '_plm_pdf_id', true );
    $download_url = ( $has_pdf && function_exists( 'plm_get_download_url' ) ) ? plm_get_download_url( $post_id ) : '';
    // On phones, JS uses this to open the PDF straight from "Read" (skipping the
    // detail page, whose inline reader doesn't work on mobile anyway).
    $read_direct  = ( $has_pdf && function_exists( 'plm_get_read_url' ) ) ? plm_get_read_url( $post_id ) : '';

    ob_start();
    ?>
    <article class="plm-card">
        <div class="plm-card-image">
            <?php if ( $cover_url ) : ?>
                <a href="<?php echo esc_url( $permalink ); ?>">
                    <img src="<?php echo esc_url( $cover_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy">
                </a>
            <?php else : ?>
                <a href="<?php echo esc_url( $permalink ); ?>" class="plm-card-image-placeholder" aria-label="<?php echo esc_attr( $title ); ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                    </svg>
                </a>
            <?php endif; ?>
        </div>

        <div class="plm-card-body">
            <h2 class="plm-card-title">
                <a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
            </h2>

            <?php if ( $short_desc ) : ?>
                <p class="plm-card-desc"><?php echo esc_html( wp_strip_all_tags( $short_desc ) ); ?></p>
            <?php endif; ?>

            <div class="plm-card-actions">
                <a href="<?php echo esc_url( $permalink ); ?>" class="plm-btn plm-btn-read"<?php echo $read_direct ? ' data-plm-read="' . esc_url( $read_direct ) . '"' : ''; ?>>
                    <?php esc_html_e( 'Read', 'plm' ); ?>
                </a>
                <?php if ( $download_url ) : ?>
                    <a href="<?php echo esc_url( $download_url ); ?>" class="plm-btn plm-btn-download" download>
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                        <?php esc_html_e( 'Download', 'plm' ); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </article>
    <?php
    return ob_get_clean();
}

/**
 * Render the brand pagination.
 *
 * Links carry a real ?plm_paged=N href (works without JS) and a data-page
 * attribute (used for AJAX). Markup is intentionally simple so it can be
 * styled to match the brand exactly.
 *
 * @param int    $paged Current page.
 * @param int    $max   Total pages.
 * @param string $base  Optional base URL for the ?plm_paged hrefs. Defaults to
 *                      the current request (correct for first paint); the AJAX
 *                      endpoint passes the library page URL so hrefs stay valid.
 * @return string
 */
function plm_render_pagination( $paged, $max, $base = '' ) {

    $paged = max( 1, intval( $paged ) );
    $max   = intval( $max );

    if ( $max <= 1 ) {
        return '';
    }

    // Build the window of page numbers: first, last, and a range around current.
    $range   = 1;
    $numbers = array();
    for ( $i = 1; $i <= $max; $i++ ) {
        if ( $i <= 1 || $i > $max - 1 || ( $i >= $paged - $range && $i <= $paged + $range ) ) {
            $numbers[] = $i;
        }
    }

    $link = function( $page, $label, $classes, $rel = '', $aria = '' ) use ( $base ) {
        $href = $base
            ? esc_url( add_query_arg( 'plm_paged', $page, $base ) )
            : esc_url( add_query_arg( 'plm_paged', $page ) );
        return sprintf(
            '<a href="%s" class="%s" data-page="%d"%s%s>%s</a>',
            $href,
            esc_attr( $classes ),
            (int) $page,
            $rel ? ' rel="' . esc_attr( $rel ) . '"' : '',
            $aria ? ' aria-label="' . esc_attr( $aria ) . '"' : '',
            $label // Pre-escaped by caller.
        );
    };

    ob_start();
    ?>
    <nav class="plm-pagination" aria-label="<?php esc_attr_e( 'Publications pagination', 'plm' ); ?>">
        <?php
        // Prev.
        if ( $paged > 1 ) {
            echo $link( $paged - 1, '&larr;', 'plm-page plm-page-prev', 'prev', __( 'Previous page', 'plm' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }

        $prev_num = 0;
        foreach ( $numbers as $n ) {
            if ( $prev_num && $n - $prev_num > 1 ) {
                echo '<span class="plm-page plm-page-dots" aria-hidden="true">&hellip;</span>';
            }
            if ( $n === $paged ) {
                printf(
                    '<span class="plm-page is-current" aria-current="page">%d</span>',
                    (int) $n
                );
            } else {
                echo $link( $n, (string) $n, 'plm-page' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            }
            $prev_num = $n;
        }

        // Next.
        if ( $paged < $max ) {
            echo $link( $paged + 1, '&rarr;', 'plm-page plm-page-next', 'next', __( 'Next page', 'plm' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
        ?>
    </nav>
    <?php
    return ob_get_clean();
}

/**
 * Render the results region: card grid + pagination.
 *
 * This is exactly the fragment the AJAX endpoint returns, so the front-end
 * simply swaps it into place.
 *
 * @param WP_Query $query  The executed query.
 * @param array    $ctx {
 *     @type string $search Search term (for the results label).
 *     @type int    $paged  Current page.
 *     @type bool   $show_pagination Whether to render pagination.
 * }
 * @return string
 */
function plm_render_results( $query, $ctx ) {

    $ctx = wp_parse_args(
        $ctx,
        array(
            'search'          => '',
            'paged'           => 1,
            'show_pagination' => true,
            'base'            => '',
        )
    );

    ob_start();

    if ( $query->have_posts() ) {

        echo '<div class="plm-items">';
        while ( $query->have_posts() ) {
            $query->the_post();
            echo plm_render_card( get_the_ID() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
        echo '</div>';
        wp_reset_postdata();

        if ( $ctx['show_pagination'] ) {
            echo plm_render_pagination( $ctx['paged'], $query->max_num_pages, $ctx['base'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
    } else {
        ?>
        <div class="plm-empty">
            <p><?php esc_html_e( 'No publications found.', 'plm' ); ?></p>
            <?php if ( '' !== trim( (string) $ctx['search'] ) ) : ?>
                <button type="button" class="plm-btn plm-btn-read plm-clear-search">
                    <?php esc_html_e( 'View all publications', 'plm' ); ?>
                </button>
            <?php endif; ?>
        </div>
        <?php
    }

    return ob_get_clean();
}
