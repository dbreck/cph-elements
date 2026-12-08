<?php
/**
 * CPH Reveal Slider - WPBakery element map.
 *
 * @package CPH_Elements
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cph_rs_yes_no = array(
	esc_html__( 'Yes', 'cph-elements' ) => 'yes',
	esc_html__( 'No', 'cph-elements' )  => 'no',
);

$cph_rs_ratios = array(
	'3:2'  => '3:2',
	'16:9' => '16:9',
	'4:3'  => '4:3',
	'2:1'  => '2:1',
	'21:9' => '21:9',
	'1:1'  => '1:1',
);

return array(
	'name'        => esc_html__( 'CPH Reveal Slider', 'cph-elements' ),
	'base'        => 'cph_reveal_slider',
	'icon'        => 'icon-wpb-images-carousel',
	'category'    => esc_html__( 'Clear pH Elements', 'cph-elements' ),
	'description' => esc_html__( 'Full-width photo slider with a mask-wipe reveal, drag to scrub, and a live "next" tile.', 'cph-elements' ),
	'params'      => array(

		/*
		 * CONTENT TAB
		 */
		array(
			'type'       => 'nectar_group_header',
			'heading'    => esc_html__( 'Images', 'cph-elements' ),
			'param_name' => 'group_header_images',
			'group'      => esc_html__( 'Content', 'cph-elements' ),
		),
		array(
			'type'        => 'attach_images',
			'heading'     => esc_html__( 'Images', 'cph-elements' ),
			'param_name'  => 'images',
			'group'       => esc_html__( 'Content', 'cph-elements' ),
			'admin_label' => true,
			'description' => esc_html__( 'Landscape photos work best. Alt text comes from each image\'s Media Library alt field.', 'cph-elements' ),
		),
		array(
			'type'       => 'nectar_group_header',
			'heading'    => esc_html__( 'Captions', 'cph-elements' ),
			'param_name' => 'group_header_captions',
			'group'      => esc_html__( 'Content', 'cph-elements' ),
		),
		array(
			'type'        => 'dropdown',
			'heading'     => esc_html__( 'Caption Source', 'cph-elements' ),
			'param_name'  => 'caption_source',
			'value'       => array(
				esc_html__( 'Media Library caption', 'cph-elements' ) => 'caption',
				esc_html__( 'Media Library title', 'cph-elements' )   => 'title',
				esc_html__( 'Alt text', 'cph-elements' )              => 'alt',
				esc_html__( 'Custom (one per line)', 'cph-elements' ) => 'custom',
				esc_html__( 'None', 'cph-elements' )                  => 'none',
			),
			'std'         => 'caption',
			'group'       => esc_html__( 'Content', 'cph-elements' ),
		),
		array(
			'type'        => 'textarea_safe',
			'heading'     => esc_html__( 'Custom Captions', 'cph-elements' ),
			'param_name'  => 'custom_captions',
			'group'       => esc_html__( 'Content', 'cph-elements' ),
			'dependency'  => array(
				'element' => 'caption_source',
				'value'   => array( 'custom' ),
			),
			'description' => esc_html__( 'One caption per line, in image order. A blank line leaves that image without a caption.', 'cph-elements' ),
		),

		/*
		 * LAYOUT TAB
		 */
		array(
			'type'       => 'nectar_group_header',
			'heading'    => esc_html__( 'Stage Size', 'cph-elements' ),
			'param_name' => 'group_header_size',
			'group'      => esc_html__( 'Layout', 'cph-elements' ),
		),
		array(
			'type'        => 'dropdown',
			'heading'     => esc_html__( 'Height Mode', 'cph-elements' ),
			'param_name'  => 'height_mode',
			'value'       => array(
				esc_html__( 'Aspect ratio', 'cph-elements' )            => 'ratio',
				esc_html__( 'Percentage of viewport height', 'cph-elements' ) => 'viewport',
				esc_html__( 'Fixed height', 'cph-elements' )            => 'fixed',
			),
			'std'         => 'ratio',
			'group'       => esc_html__( 'Layout', 'cph-elements' ),
		),
		array(
			'type'             => 'dropdown',
			'heading'          => esc_html__( 'Aspect Ratio', 'cph-elements' ),
			'param_name'       => 'ratio',
			'value'            => $cph_rs_ratios,
			'std'              => '3:2',
			'edit_field_class' => 'vc_col-sm-6',
			'group'            => esc_html__( 'Layout', 'cph-elements' ),
			'dependency'       => array(
				'element' => 'height_mode',
				'value'   => array( 'ratio' ),
			),
		),
		array(
			'type'             => 'dropdown',
			'heading'          => esc_html__( 'Phone Aspect Ratio', 'cph-elements' ),
			'param_name'       => 'ratio_phone',
			'value'            => array_merge(
				array( esc_html__( 'Same as desktop', 'cph-elements' ) => '' ),
				$cph_rs_ratios,
				array( '4:5' => '4:5' )
			),
			'std'              => '',
			'edit_field_class' => 'vc_col-sm-6',
			'group'            => esc_html__( 'Layout', 'cph-elements' ),
			'dependency'       => array(
				'element' => 'height_mode',
				'value'   => array( 'ratio' ),
			),
			'description'      => esc_html__( 'Screens 690px wide and under.', 'cph-elements' ),
		),
		array(
			'type'        => 'textfield',
			'heading'     => esc_html__( 'Viewport Height (%)', 'cph-elements' ),
			'param_name'  => 'vh',
			'value'       => '80',
			'group'       => esc_html__( 'Layout', 'cph-elements' ),
			'dependency'  => array(
				'element' => 'height_mode',
				'value'   => array( 'viewport' ),
			),
			'description' => esc_html__( '10 to 100. Uses the small-viewport unit so mobile browser bars do not make it jump.', 'cph-elements' ),
		),
		array(
			'type'        => 'textfield',
			'heading'     => esc_html__( 'Fixed Height (px)', 'cph-elements' ),
			'param_name'  => 'fixed_height',
			'value'       => '600',
			'group'       => esc_html__( 'Layout', 'cph-elements' ),
			'dependency'  => array(
				'element' => 'height_mode',
				'value'   => array( 'fixed' ),
			),
		),
		array(
			'type'             => 'textfield',
			'heading'          => esc_html__( 'Min Height (px)', 'cph-elements' ),
			'param_name'       => 'min_height',
			'value'            => '',
			'edit_field_class' => 'vc_col-sm-6',
			'group'            => esc_html__( 'Layout', 'cph-elements' ),
		),
		array(
			'type'             => 'textfield',
			'heading'          => esc_html__( 'Max Height', 'cph-elements' ),
			'param_name'       => 'max_height',
			'value'            => '',
			'edit_field_class' => 'vc_col-sm-6',
			'group'            => esc_html__( 'Layout', 'cph-elements' ),
			'description'      => esc_html__( 'Pixels (600) or a viewport height such as 80svh, 80vh or 80dvh. Caps the stage height; photos stay cover-cropped. Anything else is ignored.', 'cph-elements' ),
		),
		array(
			'type'        => 'checkbox',
			'heading'     => esc_html__( 'Near the Top of the Page', 'cph-elements' ),
			'param_name'  => 'above_fold',
			'value'       => array( esc_html__( 'Yes', 'cph-elements' ) => 'yes' ),
			'std'         => '',
			'group'       => esc_html__( 'Layout', 'cph-elements' ),
			'description' => esc_html__( 'Loads the first photo immediately with high priority. Leave off when the slider sits below the first screen.', 'cph-elements' ),
		),

		/*
		 * MOTION TAB
		 */
		array(
			'type'       => 'nectar_group_header',
			'heading'    => esc_html__( 'Transition', 'cph-elements' ),
			'param_name' => 'group_header_motion',
			'group'      => esc_html__( 'Motion', 'cph-elements' ),
		),
		array(
			'type'             => 'dropdown',
			'heading'          => esc_html__( 'Wipe Direction', 'cph-elements' ),
			'param_name'       => 'direction',
			'value'            => array(
				esc_html__( 'Horizontal', 'cph-elements' ) => 'horizontal',
				esc_html__( 'Vertical', 'cph-elements' )   => 'vertical',
			),
			'std'              => 'horizontal',
			'edit_field_class' => 'vc_col-sm-6',
			'group'            => esc_html__( 'Motion', 'cph-elements' ),
		),
		array(
			'type'        => 'textfield',
			'heading'     => esc_html__( 'Duration (ms)', 'cph-elements' ),
			'param_name'  => 'duration',
			'value'       => '1300',
			'group'       => esc_html__( 'Motion', 'cph-elements' ),
			'description' => esc_html__( '800 to 2400. Default 1300.', 'cph-elements' ),
		),
		array(
			'type'        => 'dropdown',
			'heading'     => esc_html__( 'Loop', 'cph-elements' ),
			'param_name'  => 'loop',
			'value'       => $cph_rs_yes_no,
			'std'         => 'yes',
			'group'       => esc_html__( 'Motion', 'cph-elements' ),
		),
		array(
			'type'       => 'nectar_group_header',
			'heading'    => esc_html__( 'Autoplay', 'cph-elements' ),
			'param_name' => 'group_header_autoplay',
			'group'      => esc_html__( 'Motion', 'cph-elements' ),
		),
		array(
			'type'             => 'checkbox',
			'heading'          => esc_html__( 'Autoplay', 'cph-elements' ),
			'param_name'       => 'autoplay',
			'value'            => array( esc_html__( 'Yes', 'cph-elements' ) => 'yes' ),
			'std'              => '',
			'edit_field_class' => 'vc_col-sm-6',
			'group'            => esc_html__( 'Motion', 'cph-elements' ),
			'description'      => esc_html__( 'Pauses on hover and focus, shows a pause button, and stays off for visitors who prefer reduced motion.', 'cph-elements' ),
		),
		array(
			'type'             => 'textfield',
			'heading'          => esc_html__( 'Interval (seconds)', 'cph-elements' ),
			'param_name'       => 'interval',
			'value'            => '6',
			'edit_field_class' => 'vc_col-sm-6',
			'group'            => esc_html__( 'Motion', 'cph-elements' ),
			'dependency'       => array(
				'element' => 'autoplay',
				'value'   => array( 'yes' ),
			),
		),

		/*
		 * CONTROLS TAB
		 */
		array(
			'type'       => 'nectar_group_header',
			'heading'    => esc_html__( 'Controls', 'cph-elements' ),
			'param_name' => 'group_header_controls',
			'group'      => esc_html__( 'Controls', 'cph-elements' ),
		),
		array(
			'type'             => 'dropdown',
			'heading'          => esc_html__( 'Show Caption Bar', 'cph-elements' ),
			'param_name'       => 'show_bar',
			'value'            => $cph_rs_yes_no,
			'std'              => 'yes',
			'edit_field_class' => 'vc_col-sm-4',
			'group'            => esc_html__( 'Controls', 'cph-elements' ),
		),
		array(
			'type'             => 'dropdown',
			'heading'          => esc_html__( 'Show Counter', 'cph-elements' ),
			'param_name'       => 'show_counter',
			'value'            => $cph_rs_yes_no,
			'std'              => 'yes',
			'edit_field_class' => 'vc_col-sm-4',
			'group'            => esc_html__( 'Controls', 'cph-elements' ),
		),
		array(
			'type'             => 'dropdown',
			'heading'          => esc_html__( 'Show Peek Tile', 'cph-elements' ),
			'param_name'       => 'show_peek',
			'value'            => $cph_rs_yes_no,
			'std'              => 'yes',
			'edit_field_class' => 'vc_col-sm-4',
			'group'            => esc_html__( 'Controls', 'cph-elements' ),
		),
		array(
			'type'             => 'dropdown',
			'heading'          => esc_html__( 'Peek Tile Corner', 'cph-elements' ),
			'param_name'       => 'peek_corner',
			'value'            => array(
				esc_html__( 'Bottom right', 'cph-elements' ) => 'bottom-right',
				esc_html__( 'Top right', 'cph-elements' )    => 'top-right',
				esc_html__( 'Bottom left', 'cph-elements' )  => 'bottom-left',
			),
			'std'              => 'bottom-right',
			'edit_field_class' => 'vc_col-sm-6',
			'group'            => esc_html__( 'Controls', 'cph-elements' ),
			'dependency'       => array(
				'element' => 'show_peek',
				'value'   => array( 'yes' ),
			),
		),
		array(
			'type'             => 'textfield',
			'heading'          => esc_html__( 'Peek Label', 'cph-elements' ),
			'param_name'       => 'peek_label',
			'value'            => '',
			'edit_field_class' => 'vc_col-sm-6',
			'group'            => esc_html__( 'Controls', 'cph-elements' ),
			'dependency'       => array(
				'element' => 'show_peek',
				'value'   => array( 'yes' ),
			),
			'description'      => esc_html__( 'Defaults to "Next".', 'cph-elements' ),
		),

		/*
		 * DESIGN TAB
		 */
		array(
			'type'       => 'nectar_group_header',
			'heading'    => esc_html__( 'Colors', 'cph-elements' ),
			'param_name' => 'group_header_colors',
			'group'      => esc_html__( 'Design', 'cph-elements' ),
		),
		array(
			'type'             => 'colorpicker',
			'heading'          => esc_html__( 'Text Color', 'cph-elements' ),
			'param_name'       => 'text_color',
			'value'            => '',
			'edit_field_class' => 'vc_col-sm-4',
			'group'            => esc_html__( 'Design', 'cph-elements' ),
			'description'      => esc_html__( 'Caption bar text. Blank inherits from the row.', 'cph-elements' ),
		),
		array(
			'type'             => 'colorpicker',
			'heading'          => esc_html__( 'Accent Color', 'cph-elements' ),
			'param_name'       => 'accent_color',
			'value'            => '',
			'edit_field_class' => 'vc_col-sm-4',
			'group'            => esc_html__( 'Design', 'cph-elements' ),
			'description'      => esc_html__( 'Focus rings and autoplay progress. Blank uses the text color.', 'cph-elements' ),
		),
		array(
			'type'             => 'colorpicker',
			'heading'          => esc_html__( 'Caption Bar Background', 'cph-elements' ),
			'param_name'       => 'bar_bg',
			'value'            => '',
			'edit_field_class' => 'vc_col-sm-4',
			'group'            => esc_html__( 'Design', 'cph-elements' ),
			'description'      => esc_html__( 'Blank is transparent (shows the row background).', 'cph-elements' ),
		),

		/*
		 * EXTRA TAB
		 */
		array(
			'type'       => 'nectar_group_header',
			'heading'    => esc_html__( 'Extra', 'cph-elements' ),
			'param_name' => 'group_header_extra',
			'group'      => esc_html__( 'Extra', 'cph-elements' ),
		),
		array(
			'type'        => 'textfield',
			'heading'     => esc_html__( 'Accessible Label', 'cph-elements' ),
			'param_name'  => 'aria_label',
			'value'       => '',
			'group'       => esc_html__( 'Extra', 'cph-elements' ),
			'description' => esc_html__( 'How screen readers announce this slider, e.g. "Amenities photos". Blank uses "Photo gallery".', 'cph-elements' ),
		),
		array(
			'type'        => 'textfield',
			'heading'     => esc_html__( 'Extra Class Name', 'cph-elements' ),
			'param_name'  => 'el_class',
			'value'       => '',
			'group'       => esc_html__( 'Extra', 'cph-elements' ),
		),
	),
);
