<?php
/**
 * Plugin settings.
 *
 * A single options array (`plm_settings`) drives the configurable behaviour:
 *   - single_slug   : the URL base for single publications (/<slug>/book-name/)
 *   - back_link     : where the "Back to Publications" button / archive redirect goes
 *   - default_view  : list | grid (initial layout of the shortcode archive)
 *   - per_page      : default cards per page for the shortcode / archive
 *
 * @package Publications_Library_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Default settings.
 *
 * @return array
 */
function plm_default_settings() {
    return array(
        'single_slug'  => 'publications',
        'back_link'    => '',
        'default_view' => 'list',
        'per_page'     => 6,
    );
}

/**
 * Fetch the full settings array (merged with defaults).
 *
 * @return array
 */
function plm_get_settings() {
    $saved = get_option( 'plm_settings', array() );
    if ( ! is_array( $saved ) ) {
        $saved = array();
    }
    return wp_parse_args( $saved, plm_default_settings() );
}

/**
 * Fetch a single setting.
 *
 * @param string $key     Setting key.
 * @param mixed  $default Fallback if the key is missing.
 * @return mixed
 */
function plm_get_setting( $key, $default = '' ) {
    $settings = plm_get_settings();
    return isset( $settings[ $key ] ) && '' !== $settings[ $key ] ? $settings[ $key ] : $default;
}

/**
 * Resolve the configured "Back to Publications" URL.
 *
 * @return string Empty string when nothing is configured.
 */
function plm_get_back_link() {
    $back = plm_get_setting( 'back_link', '' );

    // Stored as a page ID (from the dropdown) or a raw URL.
    if ( is_numeric( $back ) ) {
        $url = get_permalink( absint( $back ) );
        return $url ? $url : '';
    }

    return esc_url_raw( $back );
}

/**
 * Register the settings submenu under the Publications post type.
 */
function plm_add_settings_page() {
    add_submenu_page(
        'edit.php?post_type=publication',
        __( 'Publications Settings', 'plm' ),
        __( 'Settings', 'plm' ),
        'manage_options',
        'plm-settings',
        'plm_render_settings_page'
    );
}
add_action( 'admin_menu', 'plm_add_settings_page' );

/**
 * Register the setting + sanitizer.
 */
function plm_register_settings() {
    register_setting(
        'plm_settings_group',
        'plm_settings',
        array(
            'type'              => 'array',
            'sanitize_callback' => 'plm_sanitize_settings',
            'default'           => plm_default_settings(),
        )
    );
}
add_action( 'admin_init', 'plm_register_settings' );

/**
 * Sanitize settings on save. Flags a rewrite flush when the slug changes.
 *
 * @param array $input Raw input.
 * @return array
 */
function plm_sanitize_settings( $input ) {

    $old  = plm_get_settings();
    $out  = plm_default_settings();
    $input = is_array( $input ) ? $input : array();

    // Single slug — never allow empty (would break single permalinks).
    $slug = isset( $input['single_slug'] ) ? sanitize_title( $input['single_slug'] ) : '';
    $out['single_slug'] = $slug ? $slug : 'publications';

    // Back link — a custom URL field wins over the page dropdown.
    $custom_url = isset( $input['back_link_url'] ) ? trim( wp_unslash( $input['back_link_url'] ) ) : '';
    if ( '' !== $custom_url ) {
        $out['back_link'] = esc_url_raw( $custom_url );
    } elseif ( isset( $input['back_link'] ) && '' !== $input['back_link'] ) {
        $out['back_link'] = absint( $input['back_link'] );
    } else {
        $out['back_link'] = '';
    }

    // Default view.
    $view = isset( $input['default_view'] ) ? sanitize_key( $input['default_view'] ) : 'list';
    $out['default_view'] = ( 'grid' === $view ) ? 'grid' : 'list';

    // Per page (1–48).
    $per_page = isset( $input['per_page'] ) ? absint( $input['per_page'] ) : 6;
    $out['per_page'] = max( 1, min( 48, $per_page ) );

    // If the slug changed, rewrite rules must be rebuilt.
    if ( $old['single_slug'] !== $out['single_slug'] ) {
        update_option( 'plm_flush_rewrites', 1 );
    }

    return $out;
}

/**
 * Render the settings page.
 */
function plm_render_settings_page() {

    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $settings = plm_get_settings();
    $slug     = $settings['single_slug'];
    ?>
    <div class="wrap plm-settings-wrap">
        <h1><?php esc_html_e( 'Publications Library — Settings', 'plm' ); ?></h1>

        <form method="post" action="options.php">
            <?php settings_fields( 'plm_settings_group' ); ?>

            <table class="form-table" role="presentation">
                <tbody>

                    <tr>
                        <th scope="row">
                            <label for="plm_single_slug"><?php esc_html_e( 'Single publication slug', 'plm' ); ?></label>
                        </th>
                        <td>
                            <code><?php echo esc_html( trailingslashit( home_url() ) ); ?></code>
                            <input
                                type="text"
                                id="plm_single_slug"
                                name="plm_settings[single_slug]"
                                value="<?php echo esc_attr( $slug ); ?>"
                                class="regular-text"
                                style="width:180px;"
                            >
                            <code>/book-name/</code>
                            <p class="description">
                                <?php esc_html_e( 'The URL base for a single publication. Default: publications. Changing this rebuilds permalinks automatically.', 'plm' ); ?>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="plm_back_link"><?php esc_html_e( '“Back to Publications” link', 'plm' ); ?></label>
                        </th>
                        <td>
                            <?php
                            $back_val   = $settings['back_link'];
                            $back_is_id = is_numeric( $back_val );
                            ?>
                            <select id="plm_back_link" name="plm_settings[back_link]" style="min-width:280px;">
                                <option value=""><?php esc_html_e( '— Select the page that holds your shortcode —', 'plm' ); ?></option>
                                <?php
                                $pages = get_pages();
                                if ( $pages ) {
                                    foreach ( $pages as $page ) {
                                        printf(
                                            '<option value="%d" %s>%s</option>',
                                            (int) $page->ID,
                                            selected( $back_is_id && (int) $back_val === (int) $page->ID, true, false ),
                                            esc_html( $page->post_title )
                                        );
                                    }
                                }
                                ?>
                            </select>
                            <p class="description">
                                <?php esc_html_e( 'The single-publication page and the archive URL will send visitors here. Pick the page where you placed the [publications_library] shortcode.', 'plm' ); ?>
                            </p>

                            <p style="margin-top:10px;">
                                <label for="plm_back_link_url"><strong><?php esc_html_e( '…or paste a custom URL:', 'plm' ); ?></strong></label><br>
                                <input
                                    type="url"
                                    id="plm_back_link_url"
                                    name="plm_settings[back_link_url]"
                                    value="<?php echo $back_is_id ? '' : esc_attr( $back_val ); ?>"
                                    class="regular-text"
                                    placeholder="https://example.com/library/"
                                >
                                <span class="description"><?php esc_html_e( 'If filled in, this URL overrides the dropdown above.', 'plm' ); ?></span>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row"><?php esc_html_e( 'Default layout', 'plm' ); ?></th>
                        <td>
                            <fieldset>
                                <label style="margin-right:18px;">
                                    <input type="radio" name="plm_settings[default_view]" value="list" <?php checked( $settings['default_view'], 'list' ); ?>>
                                    <?php esc_html_e( 'List (cover + title + description)', 'plm' ); ?>
                                </label>
                                <label>
                                    <input type="radio" name="plm_settings[default_view]" value="grid" <?php checked( $settings['default_view'], 'grid' ); ?>>
                                    <?php esc_html_e( 'Grid (cover + title only)', 'plm' ); ?>
                                </label>
                                <p class="description"><?php esc_html_e( 'Visitors can switch views themselves; this is only the initial layout.', 'plm' ); ?></p>
                            </fieldset>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="plm_per_page"><?php esc_html_e( 'Publications per page', 'plm' ); ?></label>
                        </th>
                        <td>
                            <input
                                type="number"
                                id="plm_per_page"
                                name="plm_settings[per_page]"
                                value="<?php echo esc_attr( $settings['per_page'] ); ?>"
                                min="1"
                                max="48"
                                step="1"
                                style="width:90px;"
                            >
                            <p class="description"><?php esc_html_e( 'Used when the shortcode does not set posts_per_page. Range: 1–48.', 'plm' ); ?></p>
                        </td>
                    </tr>

                </tbody>
            </table>

            <?php submit_button(); ?>
        </form>

        <hr>
        <h2><?php esc_html_e( 'How to display your library', 'plm' ); ?></h2>
        <p><?php esc_html_e( 'Create a page (e.g. “Library”) and add this shortcode:', 'plm' ); ?></p>
        <p><code>[publications_library]</code></p>
        <p><?php esc_html_e( 'Then set that page as the “Back to Publications” link above.', 'plm' ); ?></p>
    </div>
    <?php
}
