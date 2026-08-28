<?php
/**
 * Masked PDF delivery.
 *
 * Instead of exposing the raw /wp-content/uploads/…/file.pdf path, a single
 * publication's PDF is served from a clean permalink endpoint:
 *
 *     https://example.com/<slug>/book-name/read/
 *
 * The endpoint streams the file inline (Content-Disposition: inline) with full
 * HTTP Range support, so the browser's native viewer can seek within large
 * documents and the address bar / downloaded filename reflect the publication,
 * never the upload path.
 *
 * @package Publications_Library_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register the /read/ endpoint on publication permalinks and a query-var
 * fallback (?plm_read=1) for hosts where pretty endpoints do not resolve.
 */
function plm_register_pdf_endpoint() {
    add_rewrite_endpoint( 'read', EP_PERMALINK );
}
add_action( 'init', 'plm_register_pdf_endpoint' );

/**
 * Register the fallback query var.
 *
 * @param array $vars Query vars.
 * @return array
 */
function plm_register_pdf_query_var( $vars ) {
    $vars[] = 'plm_read';
    return $vars;
}
add_filter( 'query_vars', 'plm_register_pdf_query_var' );

/**
 * Build the masked "read" URL for a publication.
 *
 * @param int $post_id Publication ID.
 * @return string
 */
function plm_get_read_url( $post_id ) {
    $permalink = get_permalink( $post_id );
    if ( ! $permalink ) {
        return '';
    }

    // Pretty permalinks: /book-name/read/. Plain permalinks: ?p=123&plm_read=1.
    if ( get_option( 'permalink_structure' ) ) {
        return trailingslashit( $permalink ) . 'read/';
    }

    return add_query_arg( 'plm_read', '1', $permalink );
}

/**
 * Build the masked "download" URL for a publication (same masked endpoint,
 * but forces a file download instead of inline viewing).
 *
 * @param int $post_id Publication ID.
 * @return string
 */
function plm_get_download_url( $post_id ) {
    $url = plm_get_read_url( $post_id );
    return $url ? add_query_arg( 'download', '1', $url ) : '';
}

/**
 * Intercept single-publication requests that ask for the PDF and stream it.
 */
function plm_maybe_stream_pdf() {

    if ( ! is_singular( 'publication' ) ) {
        return;
    }

    global $wp_query;
    $wants_pdf = array_key_exists( 'read', $wp_query->query_vars )
        || '' !== get_query_var( 'plm_read', '' );

    if ( ! $wants_pdf ) {
        return;
    }

    plm_stream_pdf( get_queried_object_id() );
}
add_action( 'template_redirect', 'plm_maybe_stream_pdf' );

/**
 * Resolve the absolute filesystem path (and pretty download name) for a
 * publication's PDF.
 *
 * @param int $post_id Publication ID.
 * @return array|false { path, filename, url } or false when unavailable.
 */
function plm_resolve_pdf_file( $post_id ) {

    $path = '';

    // Prefer the media attachment — most reliable path resolution.
    $pdf_id = (int) get_post_meta( $post_id, '_plm_pdf_id', true );
    if ( $pdf_id ) {
        $attached = get_attached_file( $pdf_id );
        if ( $attached && file_exists( $attached ) ) {
            $path = $attached;
        }
    }

    $pdf_url = (string) get_post_meta( $post_id, '_plm_pdf_url', true );

    // Fall back to mapping a local upload URL to its path.
    if ( ! $path && $pdf_url ) {
        $uploads = wp_get_upload_dir();
        if ( ! empty( $uploads['baseurl'] ) && 0 === strpos( $pdf_url, $uploads['baseurl'] ) ) {
            $candidate = $uploads['basedir'] . substr( $pdf_url, strlen( $uploads['baseurl'] ) );
            $candidate = wp_normalize_path( $candidate );
            // Guard against traversal: the file must live inside the uploads dir.
            if ( 0 === strpos( $candidate, wp_normalize_path( $uploads['basedir'] ) ) && file_exists( $candidate ) ) {
                $path = $candidate;
            }
        }
    }

    // A friendly download filename based on the publication title.
    $slug     = sanitize_title( get_the_title( $post_id ) );
    $filename = ( $slug ? $slug : 'publication' ) . '.pdf';

    if ( ! $path ) {
        // External / unresolvable file — hand back the URL so the caller can
        // redirect rather than stream.
        return $pdf_url ? array(
            'path'     => '',
            'filename' => $filename,
            'url'      => $pdf_url,
        ) : false;
    }

    return array(
        'path'     => $path,
        'filename' => $filename,
        'url'      => $pdf_url,
    );
}

/**
 * Stream a publication's PDF with Range support, then exit.
 *
 * @param int $post_id Publication ID.
 */
function plm_stream_pdf( $post_id ) {

    $file = plm_resolve_pdf_file( $post_id );

    // Nothing attached — restore normal WP flow (the single template shows the
    // "no PDF" notice).
    if ( ! $file ) {
        return;
    }

    // External file we cannot stream: redirect to it.
    if ( empty( $file['path'] ) ) {
        if ( ! empty( $file['url'] ) ) {
            wp_redirect( $file['url'] );
            exit;
        }
        return;
    }

    $path = $file['path'];
    $size = filesize( $path );

    if ( false === $size ) {
        return;
    }

    // Clear any buffering the theme/plugins started so we control the stream.
    while ( ob_get_level() > 0 ) {
        ob_end_clean();
    }

    $start  = 0;
    $end    = $size - 1;
    $status = 200;

    // Honour a single-range request (enough for PDF viewers).
    if ( isset( $_SERVER['HTTP_RANGE'] ) && preg_match( '/bytes=(\d*)-(\d*)/', wp_unslash( $_SERVER['HTTP_RANGE'] ), $m ) ) {
        if ( '' !== $m[1] ) {
            $start = (int) $m[1];
        }
        if ( '' !== $m[2] ) {
            $end = (int) $m[2];
        }
        if ( $start > $end || $start >= $size ) {
            status_header( 416 );
            header( 'Content-Range: bytes */' . $size );
            exit;
        }
        $end    = min( $end, $size - 1 );
        $status = 206;
    }

    $length = $end - $start + 1;

    // ?download=1 forces a save-file download; otherwise view inline.
    $disposition = isset( $_GET['download'] ) ? 'attachment' : 'inline'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

    status_header( $status );
    header( 'Content-Type: application/pdf' );
    header( 'Content-Disposition: ' . $disposition . '; filename="' . $file['filename'] . '"' );
    header( 'Accept-Ranges: bytes' );
    header( 'Content-Length: ' . $length );
    if ( 206 === $status ) {
        header( 'Content-Range: bytes ' . $start . '-' . $end . '/' . $size );
    }
    // Allow the browser to cache/seek without re-downloading the whole file.
    header( 'Cache-Control: private, max-age=3600' );
    header( 'X-Content-Type-Options: nosniff' );

    $handle = fopen( $path, 'rb' );
    if ( false === $handle ) {
        return;
    }

    if ( $start > 0 ) {
        fseek( $handle, $start );
    }

    $chunk     = 8192;
    $remaining = $length;
    while ( $remaining > 0 && ! feof( $handle ) ) {
        $read = ( $remaining > $chunk ) ? $chunk : $remaining;
        $data = fread( $handle, $read );
        if ( false === $data ) {
            break;
        }
        echo $data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        $remaining -= strlen( $data );
        flush();
    }

    fclose( $handle );
    exit;
}
