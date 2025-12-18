<?php
defined( 'ABSPATH' ) || exit;

class WSLS_Admin {

    public function add_menu() {
        add_menu_page(
            __( 'Web Solution Logo Slider', 'web-solution-logo-slider' ),
            __( 'Web Solution Logo Slider', 'web-solution-logo-slider' ),
            'manage_options',
            'wsls-logo-slider',
            [ $this, 'render_admin_page' ],
            'dashicons-images-alt2'
        );
    }

    public function register_settings() {
        register_setting(
            'wsls_settings_group',
            'wsls_items',
            [
                'type'              => 'array',
                'sanitize_callback' => [ $this, 'sanitize_items' ],
                'default'           => [],
            ]
        );

        register_setting(
            'wsls_settings_group',
            'wsls_options',
            [
                'type'              => 'array',
                'sanitize_callback' => [ $this, 'sanitize_options' ],
                'default'           => [
                    'animation'      => 'scale',
                    'slides_desktop' => 4,
                    'slides_tablet'  => 3,
                    'slides_mobile'  => 2,
                    'gutter_d'       => 8,
                    'gutter_t'       => 8,
                    'gutter_m'       => 6,
                    'box_h_d'        => 120,
                    'box_h_t'        => 110,
                    'box_h_m'        => 100,
                    'arrows'         => 1,
                    'autoplay'       => 1,
                    'speed'          => 2000,
                ],
            ]
        );
    }

    public function sanitize_items( $items ) {
        $out = [];
        if ( is_array( $items ) ) {
            foreach ( $items as $item ) {
                $img = isset( $item['image'] ) ? esc_url_raw( $item['image'] ) : '';
                $lnk = isset( $item['link'] ) ? esc_url_raw( $item['link'] ) : '';
                if ( $img ) {
                    $out[] = [ 'image' => $img, 'link' => $lnk ];
                }
            }
        }
        return $out;
    }

    public function sanitize_options( $opts ) {
        $slides_desktop = max( 1, min( 12, (int) ( $opts['slides_desktop'] ?? 4 ) ) );
        $slides_tablet  = max( 1, min( 8, (int) ( $opts['slides_tablet'] ?? 3 ) ) );
        $slides_mobile  = max( 1, min( 6, (int) ( $opts['slides_mobile'] ?? 2 ) ) );

        $gd = max( 0, min( 40, (int) ( $opts['gutter_d'] ?? 8 ) ) );
        $gt = max( 0, min( 40, (int) ( $opts['gutter_t'] ?? 8 ) ) );
        $gm = max( 0, min( 40, (int) ( $opts['gutter_m'] ?? 6 ) ) );

        $hD = max( 60, min( 400, (int) ( $opts['box_h_d'] ?? 120 ) ) );
        $hT = max( 60, min( 400, (int) ( $opts['box_h_t'] ?? 110 ) ) );
        $hM = max( 60, min( 400, (int) ( $opts['box_h_m'] ?? 100 ) ) );

        $arrows   = ! empty( $opts['arrows'] ) ? 1 : 0;
        $autoplay = ! empty( $opts['autoplay'] ) ? 1 : 0;
        $speed    = max( 500, min( 10000, (int) ( $opts['speed'] ?? 2000 ) ) );

        $animation = sanitize_key( $opts['animation'] ?? 'scale' );
        $allowed   = [ 'none', 'scale', 'float', 'grayscale', 'glow' ];
        if ( ! in_array( $animation, $allowed, true ) ) {
            $animation = 'scale';
        }

        return [
            'animation'      => $animation,
            'slides_desktop' => $slides_desktop,
            'slides_tablet'  => $slides_tablet,
            'slides_mobile'  => $slides_mobile,
            'gutter_d'       => $gd,
            'gutter_t'       => $gt,
            'gutter_m'       => $gm,
            'box_h_d'        => $hD,
            'box_h_t'        => $hT,
            'box_h_m'        => $hM,
            'arrows'         => $arrows,
            'autoplay'       => $autoplay,
            'speed'          => $speed,
        ];
    }

    public function enqueue_scripts( $hook ) {
        if ( 'toplevel_page_wsls-logo-slider' !== $hook ) {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_script( 'jquery-ui-sortable' );

        // Local Slick for admin preview.
        wp_enqueue_style(
            'wsls-slick',
            WSLS_PLUGIN_URL . 'public/vendor/slick/slick.css',
            [],
            '1.8.1'
        );
        wp_enqueue_script(
            'wsls-slick',
            WSLS_PLUGIN_URL . 'public/vendor/slick/slick.min.js',
            [ 'jquery' ],
            '1.8.1',
            true
        );

        // Admin CSS.
        wp_enqueue_style(
            'wsls-admin',
            WSLS_PLUGIN_URL . 'admin/css/admin.css',
            [],
            WSLS_PLUGIN_VER
        );

        // Frontend CSS reused in preview.
        wp_enqueue_style(
            'wsls-frontend',
            WSLS_PLUGIN_URL . 'public/css/logo-slider.css',
            [ 'wsls-slick' ],
            WSLS_PLUGIN_VER
        );

        // Admin preview JS.
        wp_enqueue_script(
            'wsls-admin-preview',
            WSLS_PLUGIN_URL . 'admin/js/admin-preview.js',
            [ 'jquery', 'jquery-ui-sortable', 'wsls-slick' ],
            WSLS_PLUGIN_VER,
            true
        );

        $opts = get_option(
            'wsls_options',
            [
                'animation'      => 'scale',
                'slides_desktop' => 4,
                'slides_tablet'  => 3,
                'slides_mobile'  => 2,
                'gutter_d'       => 8,
                'gutter_t'       => 8,
                'gutter_m'       => 6,
                'box_h_d'        => 120,
                'box_h_t'        => 110,
                'box_h_m'        => 100,
                'arrows'         => 1,
                'autoplay'       => 1,
                'speed'          => 2000,
            ]
        );

        wp_localize_script(
            'wsls-admin-preview',
            'WSLS_Admin',
            [
                'addRowText'    => __( 'Add row', 'web-solution-logo-slider' ),
                'removeText'    => __( 'Remove', 'web-solution-logo-slider' ),
                'pickImageText' => __( 'Pick image', 'web-solution-logo-slider' ),
                'bulkAddText'   => __( 'Bulk add', 'web-solution-logo-slider' ),
                'slides_desktop'=> (int) ( $opts['slides_desktop'] ?? 4 ),
                'slides_tablet' => (int) ( $opts['slides_tablet'] ?? 3 ),
                'slides_mobile' => (int) ( $opts['slides_mobile'] ?? 2 ),
                'gutter_d'      => (int) ( $opts['gutter_d'] ?? 8 ),
                'gutter_t'      => (int) ( $opts['gutter_t'] ?? 8 ),
                'gutter_m'      => (int) ( $opts['gutter_m'] ?? 6 ),
                'box_h_d'       => (int) ( $opts['box_h_d'] ?? 120 ),
                'box_h_t'       => (int) ( $opts['box_h_t'] ?? 110 ),
                'box_h_m'       => (int) ( $opts['box_h_m'] ?? 100 ),
                'animation'     => $opts['animation'] ?? 'scale',
                'arrows'        => ! empty( $opts['arrows'] ) ? 1 : 0,
                'autoplay'      => ! empty( $opts['autoplay'] ) ? 1 : 0,
                'speed'         => (int) ( $opts['speed'] ?? 2000 ),
            ]
        );
    }

  public function render_admin_page() {
    $items = get_option( 'wsls_items', [] );
    $opts  = get_option(
        'wsls_options',
        [
            'animation'      => 'scale',
            'slides_desktop' => 4,
            'slides_tablet'  => 3,
            'slides_mobile'  => 2,
            'gutter_d'       => 8,
            'gutter_t'       => 8,
            'gutter_m'       => 6,
            'box_h_d'        => 120,
            'box_h_t'        => 110,
            'box_h_m'        => 100,
            'arrows'         => 1,
            'autoplay'       => 1,
            'speed'          => 2000,
        ]
    );

    $slides_desktop = (int) ( $opts['slides_desktop'] ?? 4 );
    $slides_tablet  = (int) ( $opts['slides_tablet'] ?? 3 );
    $slides_mobile  = (int) ( $opts['slides_mobile'] ?? 2 );
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Web Solution Logo Slider', 'web-solution-logo-slider' ); ?></h1>
        <p class="wsls-brand">by <a href="https://web-solution.gr" target="_blank" rel="noopener">Web Solution Network</a></p>
        <p><?php esc_html_e( 'Upload logos or paste image URLs. Optionally add a link per logo. Drag to reorder.', 'web-solution-logo-slider' ); ?></p>

        <form method="post" action="options.php">
            <?php settings_fields( 'wsls_settings_group' ); do_settings_sections( 'wsls_settings_group' ); ?>

            <div class="wsls-grid">
                <div>
                    <h2><?php esc_html_e( 'Logos', 'web-solution-logo-slider' ); ?></h2>
                    <div class="wsls-toolbar">
                        <button id="wsls-add" class="button button-primary"><?php esc_html_e( 'Add row', 'web-solution-logo-slider' ); ?></button>
                        <button id="wsls-bulk-add" class="button"><?php esc_html_e( 'Bulk add', 'web-solution-logo-slider' ); ?></button>
                    </div>

                    <table class="widefat fixed striped" id="wsls-table">
                        <thead>
                            <tr>
                                <th class="col-drag"></th>
                                <th class="col-thumb"><?php esc_html_e( 'Thumb', 'web-solution-logo-slider' ); ?></th>
                                <th><?php esc_html_e( 'Image URL', 'web-solution-logo-slider' ); ?></th>
                                <th><?php esc_html_e( 'Destination Link (optional)', 'web-solution-logo-slider' ); ?></th>
                                <th class="col-actions"><?php esc_html_e( 'Actions', 'web-solution-logo-slider' ); ?></th>
                            </tr>
                        </thead>
                        <tbody id="wsls-rows">
                            <?php if ( ! empty( $items ) ) : foreach ( $items as $i => $item ) : ?>
                                <tr class="wsls-row">
                                    <td class="wsls-drag">⋮⋮</td>
                                    <td class="wsls-thumb-cell">
                                        <?php
                                        if ( ! empty( $item['image'] ) ) {
                                            echo '<img class="wsls-thumb" src="' . esc_url( $item['image'] ) . '" alt="" />';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <input class="regular-text wsls-image" type="text"
                                            name="wsls_items[<?php echo esc_attr( $i ); ?>][image]"
                                            value="<?php echo esc_attr( $item['image'] ?? '' ); ?>"
                                            placeholder="https://.../logo.png" />
                                    </td>
                                    <td>
                                        <input class="regular-text wsls-link" type="text"
                                            name="wsls_items[<?php echo esc_attr( $i ); ?>][link]"
                                            value="<?php echo esc_attr( $item['link'] ?? '' ); ?>"
                                            placeholder="https://example.com" />
                                    </td>
                                    <td class="wsls-actions">
                                        <button class="button wsls-pick"><?php esc_html_e( 'Pick', 'web-solution-logo-slider' ); ?></button>
                                        <button class="button button-link-delete wsls-remove"><?php esc_html_e( 'Remove', 'web-solution-logo-slider' ); ?></button>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>

                <div>
                    <h2><?php esc_html_e( 'Display Settings', 'web-solution-logo-slider' ); ?></h2>

                    <div class="wsls-device-grid">

                        <div class="wsls-device-section">
                            <h3>Desktop</h3>
                            <table class="form-table">
                                <tr>
                                    <th><label for="wsls-slides-desktop"><?php esc_html_e( 'Logos on Desktop', 'web-solution-logo-slider' ); ?></label></th>
                                    <td><input id="wsls-slides-desktop" name="wsls_options[slides_desktop]" type="number" min="1" max="12" step="1" value="<?php echo esc_attr( $slides_desktop ); ?>" /></td>
                                </tr>
                                <tr>
                                    <th><label for="wsls-gutter-d"><?php esc_html_e( 'Gutter (px)', 'web-solution-logo-slider' ); ?></label></th>
                                    <td><input id="wsls-gutter-d" name="wsls_options[gutter_d]" type="number" min="0" max="40" step="1" value="<?php echo esc_attr( $opts['gutter_d'] ?? 8 ); ?>" /></td>
                                </tr>
                                <tr>
                                    <th><label for="wsls-box-h-d"><?php esc_html_e( 'Box height (px)', 'web-solution-logo-slider' ); ?></label></th>
                                    <td><input id="wsls-box-h-d" name="wsls_options[box_h_d]" type="number" min="60" max="400" step="1" value="<?php echo esc_attr( $opts['box_h_d'] ?? 120 ); ?>" /></td>
                                </tr>
                            </table>
                        </div>

                        <div class="wsls-device-section">
                            <h3>Tablet</h3>
                            <table class="form-table">
                                <tr>
                                    <th><label for="wsls-slides-tablet"><?php esc_html_e( 'Logos on Tablet', 'web-solution-logo-slider' ); ?></label></th>
                                    <td><input id="wsls-slides-tablet" name="wsls_options[slides_tablet]" type="number" min="1" max="8" step="1" value="<?php echo esc_attr( $slides_tablet ); ?>" /></td>
                                </tr>
                                <tr>
                                    <th><label for="wsls-gutter-t"><?php esc_html_e( 'Gutter (px)', 'web-solution-logo-slider' ); ?></label></th>
                                    <td><input id="wsls-gutter-t" name="wsls_options[gutter_t]" type="number" min="0" max="40" step="1" value="<?php echo esc_attr( $opts['gutter_t'] ?? 8 ); ?>" /></td>
                                </tr>
                                <tr>
                                    <th><label for="wsls-box-h-t"><?php esc_html_e( 'Box height (px)', 'web-solution-logo-slider' ); ?></label></th>
                                    <td><input id="wsls-box-h-t" name="wsls_options[box_h_t]" type="number" min="60" max="400" step="1" value="<?php echo esc_attr( $opts['box_h_t'] ?? 110 ); ?>" /></td>
                                </tr>
                            </table>
                        </div>

                        <div class="wsls-device-section">
                            <h3>Mobile</h3>
                            <table class="form-table">
                                <tr>
                                    <th><label for="wsls-slides-mobile"><?php esc_html_e( 'Logos on Mobile', 'web-solution-logo-slider' ); ?></label></th>
                                    <td><input id="wsls-slides-mobile" name="wsls_options[slides_mobile]" type="number" min="1" max="6" step="1" value="<?php echo esc_attr( $slides_mobile ); ?>" /></td>
                                </tr>
                                <tr>
                                    <th><label for="wsls-gutter-m"><?php esc_html_e( 'Gutter (px)', 'web-solution-logo-slider' ); ?></label></th>
                                    <td><input id="wsls-gutter-m" name="wsls_options[gutter_m]" type="number" min="0" max="40" step="1" value="<?php echo esc_attr( $opts['gutter_m'] ?? 6 ); ?>" /></td>
                                </tr>
                                <tr>
                                    <th><label for="wsls-box-h-m"><?php esc_html_e( 'Box height (px)', 'web-solution-logo-slider' ); ?></label></th>
                                    <td><input id="wsls-box-h-m" name="wsls_options[box_h_m]" type="number" min="60" max="400" step="1" value="<?php echo esc_attr( $opts['box_h_m'] ?? 100 ); ?>" /></td>
                                </tr>
                            </table>
                        </div>

                    </div>

                    <h3><?php esc_html_e( 'General', 'web-solution-logo-slider' ); ?></h3>
                    <table class="form-table">
                        <tr>
                            <th><label for="wsls-arrows"><?php esc_html_e( 'Show arrows (Prev/Next)', 'web-solution-logo-slider' ); ?></label></th>
                            <td>
                                <label>
                                    <input id="wsls-arrows" name="wsls_options[arrows]" type="checkbox" value="1" <?php checked( ! empty( $opts['arrows'] ) ); ?> />
                                    <?php esc_html_e( 'Enable', 'web-solution-logo-slider' ); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="wsls-autoplay"><?php esc_html_e( 'Autoplay', 'web-solution-logo-slider' ); ?></label></th>
                            <td>
                                <label>
                                    <input id="wsls-autoplay" name="wsls_options[autoplay]" type="checkbox" value="1" <?php checked( ! empty( $opts['autoplay'] ) ); ?> />
                                    <?php esc_html_e( 'Enable', 'web-solution-logo-slider' ); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="wsls-speed"><?php esc_html_e( 'Autoplay speed (ms)', 'web-solution-logo-slider' ); ?></label></th>
                            <td><input id="wsls-speed" name="wsls_options[speed]" type="number" min="500" max="10000" step="100" value="<?php echo esc_attr( (int) ( $opts['speed'] ?? 2000 ) ); ?>" /></td>
                        </tr>
                        <tr>
                            <th><label for="wsls-animation"><?php esc_html_e( 'Hover animation', 'web-solution-logo-slider' ); ?></label></th>
                            <td>
                                <select id="wsls-animation" name="wsls_options[animation]">
                                    <?php
                                    $choices = [
                                        'none'      => __( 'None', 'web-solution-logo-slider' ),
                                        'scale'     => __( 'Scale on hover', 'web-solution-logo-slider' ),
                                        'float'     => __( 'Float (lift) on hover', 'web-solution-logo-slider' ),
                                        'grayscale' => __( 'Grayscale to color', 'web-solution-logo-slider' ),
                                        'glow'      => __( 'Glow on hover', 'web-solution-logo-slider' ),
                                    ];
                                    foreach ( $choices as $val => $label ) {
                                        printf(
                                            '<option value="%1$s"%3$s>%2$s</option>',
                                            esc_attr( $val ),
                                            esc_html( $label ),
                                            selected( $opts['animation'] ?? 'scale', $val, false )
                                        );
                                    }
                                    ?>
                                </select>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <?php submit_button( __( 'Save Changes', 'web-solution-logo-slider' ) ); ?>
        </form>

        <div class="wsls-preview-card">
            <div class="wsls-preview-toolbar">
                <strong>Preview</strong>
                <div class="wsls-viewports">
                    <button class="button button-secondary wsls-vp" data-vp="desktop">Desktop</button>
                    <button class="button button-secondary wsls-vp" data-vp="tablet">Tablet</button>
                    <button class="button button-secondary wsls-vp" data-vp="mobile">Mobile</button>
                </div>
            </div>

            <div class="wsls-preview-stage viewport-desktop">
                <div class="wsls-stage-mask"></div>
                <div id="wsls-preview" class="wsls-slider <?php echo 'wsls-anim-' . esc_attr( $opts['animation'] ?? 'scale' ); ?>"></div>
            </div>
        </div>

        <p class="description">
    <?php esc_html_e( 'Use the shortcode', 'web-solution-logo-slider' ); ?>
    <code>[wsls_slider]</code>
</p>

    </div>
    <?php
}
}