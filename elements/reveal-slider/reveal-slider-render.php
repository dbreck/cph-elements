<?php
/**
 * CPH Reveal Slider - shortcode render.
 *
 * Markup is complete without JavaScript: the first photo shows, the others
 * are stacked and hidden, and the stage height comes from CSS so nothing
 * shifts when the script takes over.
 *
 * @package CPH_Elements
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Parse a "w:h" ratio string into "w / h" for CSS, or '' when invalid.
 *
 * @param string $ratio Ratio such as "3:2".
 * @return string
 */
function cph_reveal_slider_css_ratio( $ratio ) {
	if ( ! preg_match( '/^\s*(\d+(?:\.\d+)?)\s*[:\/x]\s*(\d+(?:\.\d+)?)\s*$/', (string) $ratio, $m ) ) {
		return '';
	}
	if ( (float) $m[1] <= 0 || (float) $m[2] <= 0 ) {
		return '';
	}
	return $m[1] . ' / ' . $m[2];
}

/**
 * Sanitize a color param for use inside a CSS custom property.
 *
 * @param string $color Color from a WPBakery colorpicker.
 * @return string
 */
function cph_reveal_slider_css_color( $color ) {
	$color = trim( (string) $color );
	if ( '' === $color ) {
		return '';
	}
	// Hex, rgb()/rgba()/hsl()/hsla() and named colors only.
	if ( preg_match( '/^(#[0-9a-fA-F]{3,8}|(rgb|rgba|hsl|hsla)\([0-9.,%\s\/]+\)|[a-zA-Z]+)$/', $color ) ) {
		return $color;
	}
	return '';
}

/**
 * Get the caption for one attachment from the chosen source.
 *
 * @param int    $id     Attachment ID.
 * @param string $source caption|title|alt|none.
 * @return string Plain text.
 */
function cph_reveal_slider_caption( $id, $source ) {
	switch ( $source ) {
		case 'caption':
			return trim( wp_strip_all_tags( (string) wp_get_attachment_caption( $id ) ) );
		case 'title':
			return trim( wp_strip_all_tags( get_the_title( $id ) ) );
		case 'alt':
			return trim( wp_strip_all_tags( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) );
	}
	return '';
}

/**
 * Small inline SVG arrow (decorative; buttons carry the label).
 *
 * @param string $dir 'prev' or 'next'.
 * @return string
 */
function cph_reveal_slider_arrow( $dir ) {
	$d = 'prev' === $dir ? 'M19 12H5M5 12l5-5M5 12l5 5' : 'M5 12h14M19 12l-5-5M19 12l-5 5';
	return '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" aria-hidden="true" focusable="false"><path d="' . $d . '" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/></svg>';
}

/**
 * Render [cph_reveal_slider].
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function cph_reveal_slider_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'images'          => '',
			'caption_source'  => 'caption',
			'custom_captions' => '',
			'height_mode'     => 'ratio',
			'ratio'           => '3:2',
			'ratio_phone'     => '',
			'vh'              => '80',
			'fixed_height'    => '600',
			'min_height'      => '',
			'max_height'      => '',
			'above_fold'      => '',
			'direction'       => 'horizontal',
			'duration'        => '1300',
			'loop'            => 'yes',
			'autoplay'        => '',
			'interval'        => '6',
			'show_bar'        => 'yes',
			'show_counter'    => 'yes',
			'show_peek'       => 'yes',
			'peek_corner'     => 'bottom-right',
			'peek_label'      => '',
			'text_color'      => '',
			'accent_color'    => '',
			'bar_bg'          => '',
			'aria_label'      => '',
			'el_class'        => '',
		),
		$atts,
		'cph_reveal_slider'
	);

	$ids = array_values( array_filter( array_map( 'absint', explode( ',', (string) $atts['images'] ) ) ) );
	$ids = array_values(
		array_filter(
			$ids,
			function ( $id ) {
				return wp_attachment_is_image( $id );
			}
		)
	);
	if ( empty( $ids ) ) {
		return '';
	}

	$late_styles = function_exists( 'cph_enqueue_element_assets' ) ? cph_enqueue_element_assets( 'reveal-slider' ) : '';

	// Captions.
	$source = in_array( $atts['caption_source'], array( 'caption', 'title', 'alt', 'custom', 'none' ), true ) ? $atts['caption_source'] : 'caption';
	$custom = array();
	if ( 'custom' === $source ) {
		// Decode without entity-encoding, so wp_strip_all_tags() below sees real tags; every
		// caption is escaped again where it is printed.
		$raw    = function_exists( 'vc_value_from_safe' ) ? vc_value_from_safe( $atts['custom_captions'], false ) : $atts['custom_captions'];
		$raw    = str_replace( array( '<br />', '<br/>', '<br>' ), "\n", (string) $raw );
		$custom = array_map( 'trim', preg_split( '/\r\n|\r|\n/', wp_strip_all_tags( $raw ) ) );
	}

	$total  = count( $ids );
	$digits = max( 2, strlen( (string) $total ) );
	$slides = array();
	foreach ( $ids as $i => $id ) {
		$caption = 'custom' === $source ? ( isset( $custom[ $i ] ) ? $custom[ $i ] : '' ) : cph_reveal_slider_caption( $id, $source );
		$slides[] = array(
			'id'      => $id,
			'caption' => $caption,
		);
	}

	// Options.
	$direction  = 'vertical' === $atts['direction'] ? 'vertical' : 'horizontal';
	$duration   = max( 800, min( 2400, absint( $atts['duration'] ) ? absint( $atts['duration'] ) : 1300 ) );
	$loop       = 'no' !== $atts['loop'];
	$autoplay   = 'yes' === $atts['autoplay'] && $total > 1;
	$interval   = max( 3, min( 30, (float) $atts['interval'] ? (float) $atts['interval'] : 6 ) );
	$show_bar   = 'no' !== $atts['show_bar'];
	$show_count = 'no' !== $atts['show_counter'];
	$show_peek  = 'no' !== $atts['show_peek'] && $total > 1;
	$corner     = in_array( $atts['peek_corner'], array( 'bottom-right', 'top-right', 'bottom-left' ), true ) ? $atts['peek_corner'] : 'bottom-right';
	$peek_label = '' !== trim( $atts['peek_label'] ) ? trim( $atts['peek_label'] ) : __( 'Next', 'cph-elements' );
	$above      = 'yes' === $atts['above_fold'];

	$aria_label = trim( sanitize_text_field( $atts['aria_label'] ) );
	if ( '' === $aria_label ) {
		$aria_label = __( 'Photo gallery', 'cph-elements' );
	}

	// Stage sizing + colors as custom properties.
	$vars = array();
	$mode = in_array( $atts['height_mode'], array( 'ratio', 'viewport', 'fixed' ), true ) ? $atts['height_mode'] : 'ratio';
	if ( 'ratio' === $mode ) {
		$r = cph_reveal_slider_css_ratio( $atts['ratio'] );
		$vars[] = '--cph-rs-ratio: ' . ( $r ? $r : '3 / 2' );
		$rp = cph_reveal_slider_css_ratio( $atts['ratio_phone'] );
		if ( $rp ) {
			$vars[] = '--cph-rs-ratio-phone: ' . $rp;
		}
	} elseif ( 'viewport' === $mode ) {
		$vh     = max( 10, min( 100, absint( $atts['vh'] ) ? absint( $atts['vh'] ) : 80 ) );
		$vars[] = '--cph-rs-height: ' . $vh . 'svh';
	} else {
		$vars[] = '--cph-rs-height: ' . max( 120, absint( $atts['fixed_height'] ) ? absint( $atts['fixed_height'] ) : 600 ) . 'px';
	}
	if ( absint( $atts['min_height'] ) ) {
		$vars[] = '--cph-rs-min-height: ' . absint( $atts['min_height'] ) . 'px';
	}
	// Max height: px (bare number or "600px") or a viewport unit (vh, svh, dvh).
	if ( preg_match( '/^\s*(\d{1,4}(?:\.\d{1,2})?)\s*(px|vh|svh|dvh)?\s*$/i', (string) $atts['max_height'], $mh ) && (float) $mh[1] > 0 ) {
		$unit   = isset( $mh[2] ) && '' !== $mh[2] ? strtolower( $mh[2] ) : 'px';
		$vars[] = '--cph-rs-max-height: ' . $mh[1] . $unit;
	}
	foreach ( array( 'text_color' => '--cph-rs-text', 'accent_color' => '--cph-rs-accent', 'bar_bg' => '--cph-rs-bar-bg' ) as $key => $var ) {
		$c = cph_reveal_slider_css_color( $atts[ $key ] );
		if ( $c ) {
			$vars[] = $var . ': ' . $c;
		}
	}

	$uid     = wp_unique_id( 'cph-rs-' );
	$classes = array(
		'cph-rs',
		'cph-rs--' . $mode,
		'cph-rs--' . $direction,
		'cph-rs--peek-' . $corner,
	);
	if ( ! $show_bar ) {
		$classes[] = 'cph-rs--no-bar';
	}
	if ( '' !== trim( $atts['el_class'] ) ) {
		foreach ( preg_split( '/\s+/', trim( $atts['el_class'] ) ) as $c ) {
			$classes[] = sanitize_html_class( $c );
		}
	}

	$pad = function ( $n ) use ( $digits ) {
		return str_pad( (string) $n, $digits, '0', STR_PAD_LEFT );
	};

	ob_start();
	echo $late_styles; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-generated <link>.
	?>
<div id="<?php echo esc_attr( $uid ); ?>" class="<?php echo esc_attr( implode( ' ', array_filter( $classes ) ) ); ?>"
	role="region" aria-roledescription="<?php esc_attr_e( 'carousel', 'cph-elements' ); ?>" aria-label="<?php echo esc_attr( $aria_label ); ?>"
	data-direction="<?php echo esc_attr( $direction ); ?>"
	data-duration="<?php echo esc_attr( $duration ); ?>" data-loop="<?php echo $loop ? 'true' : 'false'; ?>"
	data-autoplay="<?php echo $autoplay ? 'true' : 'false'; ?>" data-interval="<?php echo esc_attr( $interval ); ?>"
	data-digits="<?php echo esc_attr( $digits ); ?>"
	<?php echo $vars ? 'style="' . esc_attr( implode( '; ', $vars ) ) . '"' : ''; ?>>
	<div class="cph-rs__stage">
		<div class="cph-rs__slides" id="<?php echo esc_attr( $uid ); ?>-slides">
			<?php
			foreach ( $slides as $i => $slide ) :
				$first = 0 === $i;
				$img_atts = array(
					'class'    => 'cph-rs__img',
					'sizes'    => apply_filters( 'cph_reveal_slider_sizes', '100vw', $slide['id'] ),
					'loading'  => ( $first && $above ) ? 'eager' : 'lazy',
					'decoding' => 'async',
					'draggable' => 'false',
				);
				if ( $first && $above ) {
					$img_atts['fetchpriority'] = 'high';
				}
				$alt = trim( (string) get_post_meta( $slide['id'], '_wp_attachment_image_alt', true ) );
				if ( '' === $alt && '' !== $slide['caption'] ) {
					$img_atts['alt'] = $slide['caption'];
				}
				?>
			<div class="cph-rs__slide<?php echo $first ? ' is-active' : ''; ?>" role="group" aria-roledescription="<?php esc_attr_e( 'slide', 'cph-elements' ); ?>"
				aria-label="<?php echo esc_attr( sprintf( /* translators: 1: slide number, 2: total slides */ __( '%1$d of %2$d', 'cph-elements' ), $i + 1, $total ) ); ?>"
				data-caption="<?php echo esc_attr( $slide['caption'] ); ?>"<?php echo $first ? '' : ' aria-hidden="true"'; ?>>
				<div class="cph-rs__media"><?php echo wp_get_attachment_image( $slide['id'], 'full', false, $img_atts ); ?></div>
			</div>
			<?php endforeach; ?>
		</div>
		<?php if ( $show_peek ) : ?>
		<button type="button" class="cph-rs__peek" aria-controls="<?php echo esc_attr( $uid ); ?>-slides" aria-label="<?php esc_attr_e( 'Next slide', 'cph-elements' ); ?>" hidden>
			<span class="cph-rs__peek-media" aria-hidden="true"><img class="cph-rs__peek-img" alt="" decoding="async" draggable="false"><span class="cph-rs__peek-progress"></span></span>
			<span class="cph-rs__peek-label" aria-hidden="true"><span class="cph-rs__peek-eyebrow"><?php echo esc_html( $peek_label ); ?></span><span class="cph-rs__peek-caption"></span></span>
		</button>
		<?php endif; ?>
	</div>
	<div class="cph-rs__bar">
		<div class="cph-rs__counter"<?php echo $show_count ? '' : ' hidden'; ?> aria-hidden="true"><span class="cph-rs__count-current"><?php foreach ( str_split( $pad( 1 ) ) as $d ) { echo '<span class="cph-rs__digit"><span>' . esc_html( $d ) . '</span></span>'; } ?></span><span class="cph-rs__count-sep">/</span><span class="cph-rs__count-total"><?php echo esc_html( $pad( $total ) ); ?></span></div>
		<p class="cph-rs__caption"><span class="cph-rs__caption-text"><?php echo esc_html( $slides[0]['caption'] ); ?></span></p>
		<div class="cph-rs__controls">
			<?php if ( $autoplay ) : ?>
			<button type="button" class="cph-rs__btn cph-rs__pause" aria-label="<?php esc_attr_e( 'Pause slideshow', 'cph-elements' ); ?>" data-label-pause="<?php esc_attr_e( 'Pause slideshow', 'cph-elements' ); ?>" data-label-play="<?php esc_attr_e( 'Play slideshow', 'cph-elements' ); ?>">
				<svg class="cph-rs__icon-pause" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M9 6v12M15 6v12" stroke="currentColor" stroke-width="1.25" stroke-linecap="round"/></svg>
				<svg class="cph-rs__icon-play" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M8 5.5v13l10.5-6.5z" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linejoin="round"/></svg>
			</button>
			<?php endif; ?>
			<?php if ( $total > 1 ) : ?>
			<button type="button" class="cph-rs__btn cph-rs__prev" aria-controls="<?php echo esc_attr( $uid ); ?>-slides" aria-label="<?php esc_attr_e( 'Previous slide', 'cph-elements' ); ?>"><?php echo cph_reveal_slider_arrow( 'prev' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<button type="button" class="cph-rs__btn cph-rs__next<?php echo $show_peek ? ' cph-rs__next--peeked' : ''; ?>" aria-controls="<?php echo esc_attr( $uid ); ?>-slides" aria-label="<?php esc_attr_e( 'Next slide', 'cph-elements' ); ?>"><?php echo cph_reveal_slider_arrow( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<?php endif; ?>
		</div>
	</div>
	<div class="cph-rs__sr" aria-live="polite" aria-atomic="true"></div>
</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'cph_reveal_slider', 'cph_reveal_slider_shortcode' );
