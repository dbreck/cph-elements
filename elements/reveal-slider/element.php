<?php
/**
 * CPH Reveal Slider - element config.
 *
 * @package CPH_Elements
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'name'      => 'CPH Reveal Slider',
	'shortcode' => 'cph_reveal_slider',
	'version'   => '1.0.0',
	'category'  => 'Clear pH Elements',

	// Assets load only on pages that render the shortcode.
	'enqueue'   => 'on_render',

	'files'     => array(
		'map'    => __DIR__ . '/reveal-slider-map.php',
		'render' => __DIR__ . '/reveal-slider-render.php',
	),

	'assets'    => array(
		'css' => array(
			array(
				'handle' => 'cph-reveal-slider',
				'file'   => 'assets/css/reveal-slider.css',
			),
		),
		'js'  => array(
			array(
				'handle' => 'cph-reveal-slider',
				'file'   => 'assets/js/reveal-slider.js',
				'deps'   => array( 'fg-gsap-core', 'fg-gsap-draggable', 'fg-gsap-inertia' ),
			),
		),
	),

	'gsap'      => array( 'core', 'draggable', 'inertia' ),

	'requires'  => array(
		'wpbakery' => true,
		'salient'  => false,
	),
);
