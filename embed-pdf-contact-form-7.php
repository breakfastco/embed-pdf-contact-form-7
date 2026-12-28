<?php
/**
 * Plugin Name: Embed PDF for Contact Form 7
 * Plugin URI: https://breakfastco.xyz/embed-pdf-contact-form-7/
 * Description: Add-on for Contact Form 7. Provides a PDF Viewer form-tag.
 * Author: Breakfast
 * Author URI: https://breakfastco.xyz
 * Version: 1.0.0
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * Requires Plugins: contact-form-7
 * License: GPLv3
 * Text Domain: embed-pdf-contact-form-7
 * GitHub Plugin URI: breakfastco/embed-pdf-contact-form-7
 * Primary Branch: main
 *
 * @author Corey Salzano <csalzano@duck.com>
 * @package embed-pdf-contact-form-7
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'EMBED_PDF_CONTACT_FORM_7_PATH' ) ) {
	define( 'EMBED_PDF_CONTACT_FORM_7_PATH', __FILE__ );
}
if ( ! defined( 'EMBED_PDF_CONTACT_FORM_7_VERSION' ) ) {
	define( 'EMBED_PDF_CONTACT_FORM_7_VERSION', '1.0.0' );
}

if ( ! function_exists( 'embed_pdf_contact_form_7_init' ) ) {
	add_action( 'plugins_loaded', 'embed_pdf_contact_form_7_init' );
	/**
	 * Loads the plugin files and features.
	 *
	 * @return void
	 */
	function embed_pdf_contact_form_7_init() {
		if ( ! defined( 'WPCF7_VERSION' ) ) {
			return;
		}
		require_once dirname( EMBED_PDF_CONTACT_FORM_7_PATH ) . '/includes/class-embed-pdf-cf7-form-tag.php';
		$form_tag = new Embed_PDF_CF7_Form_Tag();
		$form_tag->add_hooks();

		if ( is_admin() ) {
			require_once dirname( EMBED_PDF_CONTACT_FORM_7_PATH ) . '/includes/class-embed-pdf-cf7-tag-generator.php';
			$tag_generator = new Embed_PDF_CF7_Tag_Generator();
			$tag_generator->add_hooks();
		}
	}
}

if ( ! function_exists( 'embed_pdf_contact_form_7_load_textdomain' ) ) {
	// Add compatibility with language packs.
	add_action( 'init', 'embed_pdf_contact_form_7_load_textdomain' );

	/**
	 * Loads translated strings.
	 *
	 * @return void
	 */
	function embed_pdf_contact_form_7_load_textdomain() {
		load_plugin_textdomain( 'embed-pdf-contact-form-7', false, dirname( plugin_basename( EMBED_PDF_CONTACT_FORM_7_PATH ) ) . '/languages' );
	}
}
