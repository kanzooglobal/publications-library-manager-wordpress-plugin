<?php
/**
 * Admin meta boxes for Publications.
 *
 * Handles:
 *  - PDF upload (via WP media uploader)
 *  - Short description
 *  - Cover image (uses featured image as a fallback; meta-box gives a clearer label)
 *
 * @package Publications_Library_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register all publication meta boxes.
 */
function plm_register_meta_boxes() {
    add_meta_box(
        'plm_publication_details',
        __( 'Publication Details', 'plm' ),
        'plm_publication_details_callback',
        'publication',
        'normal',
        'high'
    );
}
add_action( 'add_meta_boxes', 'plm_register_meta_boxes' );

/**
 * Render the meta box.
 */
function plm_publication_details_callback( $post ) {

    // Nonce for security.
    wp_nonce_field( 'plm_save_meta', 'plm_meta_nonce' );

    $pdf_url           = get_post_meta( $post->ID, '_plm_pdf_url', true );
    $pdf_id            = get_post_meta( $post->ID, '_plm_pdf_id', true );
    $short_description = get_post_meta( $post->ID, '_plm_short_description', true );
    ?>

    <p>
        <label for="plm_short_description"><strong><?php esc_html_e( 'Short Description', 'plm' ); ?></strong></label><br>
        <textarea
            id="plm_short_description"
            name="plm_short_description"
            rows="4"
            style="width:100%;"
            placeholder="<?php esc_attr_e( 'A short summary shown on the publications archive card (1–3 sentences).', 'plm' ); ?>"
        ><?php echo esc_textarea( $short_description ); ?></textarea>
        <span class="description"><?php esc_html_e( 'Shown beneath the title on the archive page. If left blank, the post excerpt will be used.', 'plm' ); ?></span>
    </p>

    <hr>

    <p>
        <label><strong><?php esc_html_e( 'PDF File', 'plm' ); ?></strong></label><br>

        <input
            type="text"
            id="plm_pdf_url"
            name="plm_pdf_url"
            value="<?php echo esc_attr( $pdf_url ); ?>"
            style="width:75%;"
            placeholder="<?php esc_attr_e( 'https://example.com/file.pdf', 'plm' ); ?>"
        >

        <input type="hidden" id="plm_pdf_id" name="plm_pdf_id" value="<?php echo esc_attr( $pdf_id ); ?>">

        <button type="button" class="button" id="plm_upload_pdf_button">
            <?php esc_html_e( 'Upload / Choose PDF', 'plm' ); ?>
        </button>
        <button type="button" class="button" id="plm_remove_pdf_button" <?php echo empty( $pdf_url ) ? 'style="display:none;"' : ''; ?>>
            <?php esc_html_e( 'Remove', 'plm' ); ?>
        </button>

        <br>
        <span class="description">
            <?php esc_html_e( 'Upload or pick a PDF file from the media library. This file will be embedded on the single publication page.', 'plm' ); ?>
        </span>
    </p>

    <p id="plm_pdf_preview" style="<?php echo empty( $pdf_url ) ? 'display:none;' : ''; ?>">
        <strong><?php esc_html_e( 'Current PDF:', 'plm' ); ?></strong>
        <a href="<?php echo esc_url( $pdf_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $pdf_url ); ?></a>
    </p>

    <hr>

    <p>
        <strong><?php esc_html_e( 'Cover Image', 'plm' ); ?></strong><br>
        <span class="description">
            <?php esc_html_e( 'Use the "Featured Image" panel on the right sidebar to set the cover image for this publication.', 'plm' ); ?>
        </span>
    </p>
    <?php
}

/**
 * Save the meta box values.
 */
function plm_save_meta( $post_id ) {

    // Verify nonce.
    if ( ! isset( $_POST['plm_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['plm_meta_nonce'] ) ), 'plm_save_meta' ) ) {
        return;
    }

    // Skip autosaves & revisions.
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if ( wp_is_post_revision( $post_id ) ) {
        return;
    }

    // Permission check.
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    // PDF URL.
    if ( isset( $_POST['plm_pdf_url'] ) ) {
        $pdf_url = esc_url_raw( wp_unslash( $_POST['plm_pdf_url'] ) );
        if ( $pdf_url ) {
            update_post_meta( $post_id, '_plm_pdf_url', $pdf_url );
        } else {
            delete_post_meta( $post_id, '_plm_pdf_url' );
        }
    }

    // PDF attachment ID.
    if ( isset( $_POST['plm_pdf_id'] ) ) {
        $pdf_id = absint( $_POST['plm_pdf_id'] );
        if ( $pdf_id ) {
            update_post_meta( $post_id, '_plm_pdf_id', $pdf_id );
        } else {
            delete_post_meta( $post_id, '_plm_pdf_id' );
        }
    }

    // Short description.
    if ( isset( $_POST['plm_short_description'] ) ) {
        $short = sanitize_textarea_field( wp_unslash( $_POST['plm_short_description'] ) );
        update_post_meta( $post_id, '_plm_short_description', $short );
    }
}
add_action( 'save_post_publication', 'plm_save_meta' );

/**
 * Add a custom "Cover" column to the admin list table.
 */
function plm_custom_columns( $columns ) {
    $new = array();
    foreach ( $columns as $key => $value ) {
        if ( 'title' === $key ) {
            $new['plm_cover'] = __( 'Cover', 'plm' );
        }
        $new[ $key ] = $value;
        if ( 'title' === $key ) {
            $new['plm_pdf'] = __( 'PDF', 'plm' );
        }
    }
    return $new;
}
add_filter( 'manage_publication_posts_columns', 'plm_custom_columns' );

function plm_custom_columns_content( $column, $post_id ) {
    if ( 'plm_cover' === $column ) {
        if ( has_post_thumbnail( $post_id ) ) {
            echo get_the_post_thumbnail( $post_id, array( 50, 70 ), array( 'style' => 'border-radius:4px;' ) );
        } else {
            echo '<span style="color:#aaa;">—</span>';
        }
    }
    if ( 'plm_pdf' === $column ) {
        $pdf_url = get_post_meta( $post_id, '_plm_pdf_url', true );
        if ( $pdf_url ) {
            echo '<a href="' . esc_url( $pdf_url ) . '" target="_blank" rel="noopener">' . esc_html__( 'View PDF', 'plm' ) . '</a>';
        } else {
            echo '<span style="color:#c00;">' . esc_html__( 'Missing', 'plm' ) . '</span>';
        }
    }
}
add_action( 'manage_publication_posts_custom_column', 'plm_custom_columns_content', 10, 2 );
