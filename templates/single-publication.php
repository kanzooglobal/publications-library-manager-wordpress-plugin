<?php
/**
 * Single publication template — used when visiting /<slug>/book-name/.
 *
 * Includes the theme's header & footer so the site chrome is preserved,
 * then renders the publication body and an embedded PDF viewer served from a
 * masked URL (never the raw uploads path).
 *
 * @package Publications_Library_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();
?>

<div class="plm-single-wrapper">
    <?php
    while ( have_posts() ) :
        the_post();

        $plm_id       = get_the_ID();
        $pdf_url      = get_post_meta( $plm_id, '_plm_pdf_url', true );
        $short_desc   = get_post_meta( $plm_id, '_plm_short_description', true );
        $read_url     = plm_get_read_url( $plm_id ); // Masked streaming URL.
        $cover_url    = get_the_post_thumbnail_url( $plm_id, 'medium' );

        // Back link. Falls back to the publications base (usually the page that
        // holds the shortcode) so the button always appears even before the
        // "Back to Publications" link has been set in Settings.
        $back_url = plm_get_back_link();
        if ( ! $back_url ) {
            $back_slug = function_exists( 'plm_get_setting' ) ? plm_get_setting( 'single_slug', 'publications' ) : 'publications';
            $back_url  = home_url( '/' . $back_slug . '/' );
        }

        if ( ! $short_desc ) {
            $short_desc = get_the_excerpt();
        }
        ?>

        <article class="plm-single">

            <header class="plm-single-header">
                <h1 class="plm-single-title"><?php the_title(); ?></h1>

                <?php if ( $short_desc ) : ?>
                    <p class="plm-single-desc"><?php echo esc_html( wp_strip_all_tags( $short_desc ) ); ?></p>
                <?php endif; ?>
            </header>

            <?php if ( $read_url ) : ?>
                <div class="plm-pdf-viewer">

                    <div class="plm-pdf-bar">
                        <span class="plm-pdf-bar-label">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline>
                            </svg>
                            <?php echo esc_html( get_the_title() ); ?>
                        </span>
                        <a href="<?php echo esc_url( $read_url ); ?>" target="_blank" rel="noopener" class="plm-pdf-newtab">
                            <?php esc_html_e( 'Open Full Window', 'plm' ); ?>
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line>
                            </svg>
                        </a>
                    </div>

                    <?php $viewer_src = $read_url . '#toolbar=1&navpanes=0&scrollbar=1'; ?>
                    <?php // Desktop inline reader. src is set from data-src by JS on wide screens only — mobile browsers render PDFs in an iframe inconsistently, so on phones we show the tap-to-read panel below instead. ?>
                    <div class="plm-pdf-stage">
                        <iframe
                            data-src="<?php echo esc_url( $viewer_src ); ?>"
                            class="plm-pdf-frame"
                            title="<?php echo esc_attr( get_the_title() ); ?>"
                            loading="lazy"
                            allow="fullscreen"
                        ></iframe>
                    </div>

                    <?php // Mobile / no-JS: a reliable, consistent tap-to-read panel. ?>
                    <div class="plm-pdf-mobile">
                        <?php if ( $cover_url ) : ?>
                            <img class="plm-pdf-mobile-cover" src="<?php echo esc_url( $cover_url ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" loading="lazy">
                        <?php endif; ?>
                        <a href="<?php echo esc_url( $read_url ); ?>" target="_blank" rel="noopener" class="plm-btn plm-pdf-mobile-btn">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path></svg>
                            <?php esc_html_e( 'Read the PDF', 'plm' ); ?>
                        </a>
                        <p class="plm-pdf-mobile-note"><?php esc_html_e( 'Opens the book in your browser’s PDF viewer.', 'plm' ); ?></p>
                    </div>
                </div>
            <?php else : ?>
                <div class="plm-content">
                    <?php the_content(); ?>
                </div>
                <p class="plm-no-pdf"><?php esc_html_e( 'No PDF has been attached to this publication yet.', 'plm' ); ?></p>
            <?php endif; ?>

            <?php if ( $back_url ) : ?>
                <footer class="plm-single-footer">
                    <a href="<?php echo esc_url( $back_url ); ?>" class="plm-btn plm-btn-back">
                        &larr; <?php esc_html_e( 'Back to Publications', 'plm' ); ?>
                    </a>
                </footer>
            <?php endif; ?>

        </article>

    <?php endwhile; ?>
</div>

<?php
get_footer();
