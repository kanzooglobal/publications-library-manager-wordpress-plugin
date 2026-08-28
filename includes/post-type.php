<?php
/**
 * Publication custom post type + taxonomy.
 *
 * @package Publications_Library_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register the "publication" custom post type.
 */
function plm_register_post_type() {

    // The single-publication URL base is configurable in Publications → Settings.
    $slug = function_exists( 'plm_get_setting' ) ? plm_get_setting( 'single_slug', 'publications' ) : 'publications';

    $labels = array(
        'name'                  => _x( 'Publications', 'Post type general name', 'plm' ),
        'singular_name'         => _x( 'Publication', 'Post type singular name', 'plm' ),
        'menu_name'             => _x( 'Publications', 'Admin Menu text', 'plm' ),
        'name_admin_bar'        => _x( 'Publication', 'Add New on Toolbar', 'plm' ),
        'add_new'               => __( 'Add New', 'plm' ),
        'add_new_item'          => __( 'Add New Publication', 'plm' ),
        'new_item'              => __( 'New Publication', 'plm' ),
        'edit_item'             => __( 'Edit Publication', 'plm' ),
        'view_item'             => __( 'View Publication', 'plm' ),
        'all_items'             => __( 'All Publications', 'plm' ),
        'search_items'          => __( 'Search Publications', 'plm' ),
        'not_found'             => __( 'No publications found.', 'plm' ),
        'not_found_in_trash'    => __( 'No publications found in Trash.', 'plm' ),
        'featured_image'        => _x( 'Cover Image', 'Overrides the “Featured Image” phrase', 'plm' ),
        'set_featured_image'    => _x( 'Set cover image', 'Overrides the “Set featured image” phrase', 'plm' ),
        'remove_featured_image' => _x( 'Remove cover image', 'Overrides the “Remove featured image” phrase', 'plm' ),
        'use_featured_image'    => _x( 'Use as cover image', 'Overrides the “Use as featured image” phrase', 'plm' ),
    );

    $args = array(
        'labels'              => $labels,
        'description'         => __( 'PDF publications, books, and reading material.', 'plm' ),
        'public'              => true,
        'publicly_queryable'  => true,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'show_in_rest'        => true,
        'query_var'           => true,
        'rewrite'             => array( 'slug' => $slug, 'with_front' => false ),
        'capability_type'     => 'post',
        // Shortcode-only: WordPress generates NO archive listing. Single
        // publications still work at /<slug>/book-name/. A visit to the bare
        // base URL is redirected to the library page in single-template.php.
        'has_archive'         => false,
        'hierarchical'        => false,
        'menu_position'       => 20,
        'menu_icon'           => 'dashicons-book-alt',
        'supports'            => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ),
        'taxonomies'          => array( 'publication_category' ),
    );

    register_post_type( 'publication', $args );
}
add_action( 'init', 'plm_register_post_type' );

/**
 * Register the "publication_category" taxonomy.
 */
function plm_register_taxonomy() {

    $labels = array(
        'name'              => _x( 'Categories', 'taxonomy general name', 'plm' ),
        'singular_name'     => _x( 'Category', 'taxonomy singular name', 'plm' ),
        'search_items'      => __( 'Search Categories', 'plm' ),
        'all_items'         => __( 'All Categories', 'plm' ),
        'edit_item'         => __( 'Edit Category', 'plm' ),
        'update_item'       => __( 'Update Category', 'plm' ),
        'add_new_item'      => __( 'Add New Category', 'plm' ),
        'new_item_name'     => __( 'New Category Name', 'plm' ),
        'menu_name'         => __( 'Categories', 'plm' ),
    );

    $args = array(
        'hierarchical'       => true,
        'labels'             => $labels,
        // Admin-managed only: categories organise publications and power the
        // shortcode's `category` filter, but produce NO public archive pages
        // (shortcode-only, matching the post type).
        'public'             => false,
        'publicly_queryable' => false,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'show_admin_column'  => true,
        'show_in_rest'       => true,
        'query_var'          => false,
        'rewrite'            => false,
    );

    register_taxonomy( 'publication_category', array( 'publication' ), $args );
}
add_action( 'init', 'plm_register_taxonomy' );

/**
 * Make the admin list sortable by menu order (so admins can reorder books with
 * the page-attributes "Order" field).
 */
function plm_set_admin_order( $query ) {
    if ( ! is_admin() || ! $query->is_main_query() ) {
        return;
    }
    if ( 'publication' === $query->get( 'post_type' ) && ! $query->get( 'orderby' ) ) {
        $query->set( 'orderby', 'menu_order date' );
        $query->set( 'order', 'ASC' );
    }
}
add_action( 'pre_get_posts', 'plm_set_admin_order' );

/**
 * Flush rewrite rules when the slug changes or the plugin is upgraded.
 *
 * Runs late on `init` (after the CPT, taxonomy and PDF endpoint are all
 * registered) so a single flush captures every rule. This avoids forcing the
 * admin to manually deactivate/reactivate after changing the slug in Settings.
 */
function plm_maybe_flush_rewrites() {

    $needs_flush = (bool) get_option( 'plm_flush_rewrites' );

    // Also re-flush once per version bump so new endpoints register on upgrade.
    if ( get_option( 'plm_rewrites_version' ) !== PLM_VERSION ) {
        $needs_flush = true;
    }

    if ( $needs_flush ) {
        flush_rewrite_rules();
        delete_option( 'plm_flush_rewrites' );
        update_option( 'plm_rewrites_version', PLM_VERSION );
    }
}
add_action( 'init', 'plm_maybe_flush_rewrites', 99 );
