<?php
/**
 * PDF Viewer form-tag
 *
 * @package embed-pdf-contact-form-7
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Embed_PDF_CF7_Form_Tag' ) ) {
	/**
	 * Adds a [pdf_viewer] form-tag to Contact Form 7.
	 *
	 * Example: [pdf_viewer pdf-1 scale:1.5 show_all_pages "https://example.com/file.pdf"]
	 */
	class Embed_PDF_CF7_Form_Tag {

		/**
		 * Default value for the Initial Scale setting.
		 *
		 * @var string
		 */
		const DEFAULT_SCALE_VALUE = '1';

		/**
		 * Form-tag type.
		 *
		 * @var string
		 */
		const TAG_TYPE = 'pdf_viewer';

		/**
		 * Adds hooks that power the form-tag.
		 *
		 * @return void
		 */
		public function add_hooks() {
			add_action( 'wpcf7_init', array( $this, 'add_form_tag' ) );

			// pdf.js ships as ESM; force type="module" on its script tag.
			add_filter( 'script_loader_tag', array( $this, 'script_loader_tag_module' ), 10, 2 );
		}

		/**
		 * Registers the form-tag with Contact Form 7.
		 *
		 * @return void
		 */
		public function add_form_tag() {
			wpcf7_add_form_tag(
				self::TAG_TYPE,
				array( $this, 'render' ),
				array(
					'name-attr'     => true,
					'display-block' => true,
				)
			);
		}

		/**
		 * Creates the HTML that replaces the form-tag in forms.
		 *
		 * @param WPCF7_FormTag $tag The form-tag.
		 * @return string
		 */
		public function render( $tag ) {
			if ( empty( $tag->name ) ) {
				return '';
			}

			$url = $this->get_url( $tag );
			if ( '' === $url ) {
				if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
					// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
					error_log( sprintf( '[Embed PDF for Contact Form 7] No PDF to load into form-tag %s', $tag->name ) );
				}
				return '';
			}

			// Forms load their assets here so pages without viewers don't.
			$this->enqueue_assets();

			$contact_form   = wpcf7_get_current_contact_form();
			$unit_tag       = $contact_form ? $contact_form->unit_tag() : '';
			$unit_tag       = $unit_tag ? $unit_tag : 'wpcf7-f0';
			$canvas_id      = $unit_tag . '-canvas_' . $tag->name;
			$field_id       = $unit_tag . '-field_' . $tag->name;
			$show_all_pages = $tag->has_option( 'show_all_pages' );

			if ( $show_all_pages ) {
				// Every page is visible, so there is nothing to page through.
				$paging = sprintf(
					'<span class="paging">%2$s <span id="%1$s_page_count"></span></span> ',
					esc_attr( $canvas_id ),
					esc_html__( 'Pages:', 'embed-pdf-contact-form-7' )
				);
			} else {
				$paging = sprintf(
					'<span class="page">%2$s %3$s</span> <span class="paging">%4$s <span id="%1$s_page_num"></span> / <span id="%1$s_page_count"></span></span> ',
					/* 1 */ esc_attr( $canvas_id ),
					/* 2 */ $this->button( $canvas_id . '_prev', __( 'Previous', 'embed-pdf-contact-form-7' ), $tag->name, $unit_tag ),
					/* 3 */ $this->button( $canvas_id . '_next', __( 'Next', 'embed-pdf-contact-form-7' ), $tag->name, $unit_tag ),
					/* 4 */ esc_html__( 'Page:', 'embed-pdf-contact-form-7' )
				);
			}

			return sprintf(
				'<div id="%1$s-container" class="%2$s">'
					. '<div class="epdf-controls-container">'
					// Paging controls.
					. '%3$s'
					// Zoom controls.
					. '<span class="zoom">%4$s %5$s</span>'
					. '</div>'
					. '<div class="epdf-container%6$s"><canvas id="%7$s" class="epdf" data-initial-scale="%8$s" data-page-num="1" data-field="%9$s" data-form="%10$s"%11$s></canvas></div>'
					// Saves the URL with the submission.
					. '<input id="%1$s" type="hidden" class="wpcf7-form-control wpcf7-hidden" name="%9$s" value="%12$s" />'
					. '</div>',
				/* 1 */ esc_attr( $field_id ),
				/* 2 */ esc_attr( $tag->get_class_option( 'epdf-viewer' ) ),
				/* 3 */ $paging,
				/* 4 */ $this->button( $canvas_id . '_zoom_out', __( 'Zoom Out', 'embed-pdf-contact-form-7' ), $tag->name, $unit_tag ),
				/* 5 */ $this->button( $canvas_id . '_zoom_in', __( 'Zoom In', 'embed-pdf-contact-form-7' ), $tag->name, $unit_tag ),
				/* 6 */ $show_all_pages ? ' epdf-stacked' : '',
				/* 7 */ esc_attr( $canvas_id ),
				/* 8 */ esc_attr( $this->get_initial_scale( $tag ) ),
				/* 9 */ esc_attr( $tag->name ),
				/*10 */ esc_attr( $unit_tag ),
				/*11 */ $show_all_pages ? ' data-show-all-pages="true"' : '',
				/*12 */ esc_attr( $url )
			);
		}

		/**
		 * Creates the HTML for one of the viewer's control buttons.
		 *
		 * @param string $id       Element ID.
		 * @param string $label    Button text.
		 * @param string $name     Form-tag name.
		 * @param string $unit_tag Identifies the form on the page.
		 * @return string
		 */
		protected function button( $id, $label, $name, $unit_tag ) {
			return sprintf(
				'<button type="button" class="epdf-button" id="%1$s" data-field="%2$s" data-form="%3$s" title="%4$s">%4$s</button>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $unit_tag ),
				esc_attr( $label )
			);
		}

		/**
		 * What is the PDF URL? It is the form-tag's value, unless the default
		 * option provides another, like default:get or default:shortcode_attr.
		 *
		 * @param WPCF7_FormTag $tag The form-tag.
		 * @return string A URL or empty string.
		 */
		protected function get_url( $tag ) {
			$saved = (string) reset( $tag->values );
			$url   = $this->sanitize_pdf_url( $tag->get_default_option( $saved ) );
			// Is the populated value a URL?
			return '' !== $url ? $url : $this->sanitize_pdf_url( $saved );
		}

		/**
		 * Returns the URL, or an empty string if it is not an http(s) URL.
		 *
		 * @param mixed $url A possible URL.
		 * @return string
		 */
		protected function sanitize_pdf_url( $url ) {
			$url = is_string( $url ) ? trim( $url ) : '';
			// Validate first because esc_url_raw() adds http:// to anything without a protocol.
			return filter_var( $url, FILTER_VALIDATE_URL ) ? esc_url_raw( $url, array( 'http', 'https' ) ) : '';
		}

		/**
		 * Returns the scale:n option, limited to the scales the zoom buttons allow.
		 *
		 * @param WPCF7_FormTag $tag The form-tag.
		 * @return string|float
		 */
		protected function get_initial_scale( $tag ) {
			$scale = (float) $tag->get_option( 'scale', '[0-9]*[.]?[0-9]+', true );
			return $scale > 0 ? min( 10, max( 0.25, $scale ) ) : self::DEFAULT_SCALE_VALUE;
		}

		/**
		 * Marks the pdf.js bootstrap script as an ES module.
		 *
		 * @param string $tag    The script tag.
		 * @param string $handle The script handle.
		 * @return string
		 */
		public function script_loader_tag_module( $tag, $handle ) {
			if ( 'epdf_cf7_pdfjs' !== $handle ) {
				return $tag;
			}

			/*
			 * script_loader_tag receives inline before/after scripts concatenated
			 * with the external tag. Only mark the external src script as a module.
			 */
			return preg_replace(
				'/<script(?![^>]*\btype=)([^>]*\bsrc=)/',
				'<script type="module"$1',
				$tag,
				1
			);
		}

		/**
		 * Enqueues the viewer's scripts and styles.
		 *
		 * @return void
		 */
		protected function enqueue_assets() {
			// Avoid adding inline scripts twice when a page has two viewers.
			if ( wp_script_is( 'epdf_cf7_pdf_viewer', 'enqueued' ) ) {
				return;
			}

			$min = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

			/*
			 * js/pdfjs-bootstrap.js
			 * js/pdfjs/pdf.min.js
			 * js/pdfjs/pdf.worker.min.js
			 *
			 * These files come from the pdfjs-dist package at
			 * https://www.npmjs.com/package/pdfjs-dist (Mozilla PDF.js).
			 * Rebuild with: npm install && npm run build
			 */
			wp_enqueue_script(
				'epdf_cf7_pdfjs',
				plugins_url( 'js/pdfjs-bootstrap.js', EMBED_PDF_CONTACT_FORM_7_PATH ),
				array(),
				EMBED_PDF_CONTACT_FORM_7_VERSION,
				true
			);
			wp_add_inline_script(
				'epdf_cf7_pdfjs',
				'window.epdf_cf7_pdfjs_strings = ' . wp_json_encode(
					array(
						'url_worker'        => add_query_arg(
							'ver',
							EMBED_PDF_CONTACT_FORM_7_VERSION,
							plugins_url( 'js/pdfjs/pdf.worker.min.js', EMBED_PDF_CONTACT_FORM_7_PATH )
						),
						'is_user_logged_in' => is_user_logged_in(),
					)
				) . ';',
				'before'
			);

			wp_enqueue_script(
				'epdf_cf7_pdf_viewer',
				plugins_url( "js/field-pdf-viewer{$min}.js", EMBED_PDF_CONTACT_FORM_7_PATH ),
				array( 'wp-i18n', 'epdf_cf7_pdfjs' ),
				EMBED_PDF_CONTACT_FORM_7_VERSION,
				true
			);
			wp_add_inline_script(
				'epdf_cf7_pdf_viewer',
				'const epdf_cf7_pdf_viewer_strings = ' . wp_json_encode(
					array(
						'script_debug' => defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG,
					)
				) . ';',
				'before'
			);
			wp_set_script_translations( 'epdf_cf7_pdf_viewer', 'embed-pdf-contact-form-7' );

			wp_enqueue_style(
				'embed-pdf-contact-form-7',
				plugins_url( "css/viewer{$min}.css", EMBED_PDF_CONTACT_FORM_7_PATH ),
				array(),
				EMBED_PDF_CONTACT_FORM_7_VERSION
			);
		}
	}
}
