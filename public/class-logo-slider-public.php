<?php
defined( 'ABSPATH' ) || exit;

class WSLS_Public {

    public function enqueue_assets() {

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

        wp_enqueue_style(
            'wsls-frontend',
            WSLS_PLUGIN_URL . 'public/css/logo-slider.css',
            [ 'wsls-slick' ],
            WSLS_PLUGIN_VER
        );

        wp_enqueue_script(
            'wsls-frontend',
            WSLS_PLUGIN_URL . 'public/js/logo-slider-public.js',
            [ 'jquery', 'wsls-slick' ],
            WSLS_PLUGIN_VER,
            true
        );
    }

    public function render_slider( $atts = [] ) {

        $atts = shortcode_atts(
            [
                'autoplay'       => '',
                'arrows'         => '',
                'dots'           => '',
                'speed'          => '',
                'slides_desktop' => '',
                'slides_tablet'  => '',
                'slides_mobile'  => '',
            ],
            $atts,
            'wsls_slider'
        );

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

        if ( empty( $items ) ) {
            return '<p>' . esc_html__( 'No logos yet.', 'web-solution-logo-slider' ) . '</p>';
        }

        $uid = 'wsls-' . wp_generate_password( 8, false, false );

        $animation = sanitize_key( $opts['animation'] ?? 'scale' );
        $allowed   = [ 'none', 'scale', 'float', 'grayscale', 'glow' ];
        if ( ! in_array( $animation, $allowed, true ) ) {
            $animation = 'scale';
        }
        $anim_class = 'wsls-anim-' . sanitize_html_class( $animation );

        $gutD = (int) ( $opts['gutter_d'] ?? 8 );
        $gutT = (int) ( $opts['gutter_t'] ?? 8 );
        $gutM = (int) ( $opts['gutter_m'] ?? 6 );

        $hD = (int) ( $opts['box_h_d'] ?? 120 );
        $hT = (int) ( $opts['box_h_t'] ?? 110 );
        $hM = (int) ( $opts['box_h_m'] ?? 100 );

        $slidesDesktop = ( '' !== $atts['slides_desktop'] ) ? (int) $atts['slides_desktop'] : (int) ( $opts['slides_desktop'] ?? 4 );
        $slidesTablet  = ( '' !== $atts['slides_tablet'] ) ? (int) $atts['slides_tablet'] : (int) ( $opts['slides_tablet'] ?? 3 );
        $slidesMobile  = ( '' !== $atts['slides_mobile'] ) ? (int) $atts['slides_mobile'] : (int) ( $opts['slides_mobile'] ?? 2 );

        $arrows   = ( '' !== $atts['arrows'] ) ? ( 'true' === $atts['arrows'] ) : ! empty( $opts['arrows'] );
        $autoplay = ( '' !== $atts['autoplay'] ) ? ( 'true' === $atts['autoplay'] ) : ! empty( $opts['autoplay'] );
        $speed    = ( '' !== $atts['speed'] ) ? (int) $atts['speed'] : (int) ( $opts['speed'] ?? 2000 );
        $dots     = ( '' !== $atts['dots'] ) ? ( 'true' === $atts['dots'] ) : false;

        $settings = [
            'slidesToShow'   => (int) $slidesDesktop,
            'slidesToScroll' => 1,
            'autoplay'       => (bool) $autoplay,
            'arrows'         => (bool) $arrows,
            'dots'           => (bool) $dots,
            'infinite'       => true,
            'autoplaySpeed'  => (int) $speed,
            'responsive'     => [
                [
                    'breakpoint' => 1024,
                    'settings'   => [ 'slidesToShow' => (int) $slidesTablet ],
                ],
                [
                    'breakpoint' => 600,
                    'settings'   => [ 'slidesToShow' => (int) $slidesMobile ],
                ],
            ],
        ];

        $settings_json = wp_json_encode( $settings );

        ob_start();
        ?>
        <div
            id="<?php echo esc_attr( $uid ); ?>"
            class="wsls-slider <?php echo esc_attr( $anim_class ); ?>"
            style="--wsls-gutter: <?php echo esc_attr( $gutD ); ?>px; --wsls-box-h: <?php echo esc_attr( $hD ); ?>px;"
            data-wsls-settings="<?php echo esc_attr( $settings_json ); ?>"
            data-wsls-gutter-d="<?php echo esc_attr( $gutD ); ?>"
            data-wsls-gutter-t="<?php echo esc_attr( $gutT ); ?>"
            data-wsls-gutter-m="<?php echo esc_attr( $gutM ); ?>"
            data-wsls-box-h-d="<?php echo esc_attr( $hD ); ?>"
            data-wsls-box-h-t="<?php echo esc_attr( $hT ); ?>"
            data-wsls-box-h-m="<?php echo esc_attr( $hM ); ?>"
        >
            <?php foreach ( $items as $item ) : ?>
                <?php
                $img = isset( $item['image'] ) ? $item['image'] : '';
                $lnk = ! empty( $item['link'] ) ? $item['link'] : '';
                if ( ! $img ) {
                    continue;
                }
                ?>
                <div class="wsls-slide">
                    <div class="wsls-slide-inner">
                        <?php if ( $lnk ) : ?>
                            <a href="<?php echo esc_url( $lnk ); ?>" target="_blank" rel="nofollow noopener">
                                <img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr__( 'logo', 'web-solution-logo-slider' ); ?>" />
                            </a>
                        <?php else : ?>
                            <img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr__( 'logo', 'web-solution-logo-slider' ); ?>" />
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }
}
