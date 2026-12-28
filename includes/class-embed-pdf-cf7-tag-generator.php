<?php
/**
 * PDF Viewer form-tag generator
 *
 * @package embed-pdf-contact-form-7
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Embed_PDF_CF7_Tag_Generator' ) ) {
	/**
	 * Adds a PDF viewer button and dialog to the Contact Form 7 form editor.
	 */
	class Embed_PDF_CF7_Tag_Generator {

		/**
		 * AJAX action name. Also the nonce action.
		 *
		 * @var string
		 */
		const DOWNLOAD_ACTION = 'epdf_cf7_download_pdf_media';

		/**
		 * Adds hooks that power the generator.
		 *
		 * @return void
		 */
		public function add_hooks() {
			// After the generators in Contact Form 7, which use priorities up to 55.
			add_action( 'wpcf7_admin_init', array( $this, 'add_tag_generator' ), 60 );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

			// AJAX handler for the Download PDF into Media Library button.
			add_action( 'wp_ajax_' . self::DOWNLOAD_ACTION, array( $this, 'ajax_handler_download_pdf_media' ) );
		}

		/**
		 * Registers the generator with Contact Form 7.
		 *
		 * @return void
		 */
		public function add_tag_generator() {
			// Version 2 generators need this class, added in Contact Form 7 6.0.
			if ( ! class_exists( 'WPCF7_TagGeneratorGenerator' ) ) {
				return;
			}
			WPCF7_TagGenerator::get_instance()->add(
				Embed_PDF_CF7_Form_Tag::TAG_TYPE,
				__( 'PDF viewer', 'embed-pdf-contact-form-7' ),
				array( $this, 'render' ),
				array( 'version' => '2' )
			);
		}

		/**
		 * Outputs the contents of the generator dialog. Contact Form 7 builds
		 * the form-tag from elements that have data-tag-part attributes.
		 *
		 * @param WPCF7_ContactForm $contact_form The form being edited.
		 * @param array             $options      Generator options.
		 * @return void
		 */
		public function render( $contact_form, $options ) {
			$tgg = new WPCF7_TagGeneratorGenerator( $options['content'] );
			?>
			<header class="description-box">
				<h3><?php esc_html_e( 'PDF viewer form-tag generator', 'embed-pdf-contact-form-7' ); ?></h3>
				<p><?php esc_html_e( 'Generates a form-tag for a PDF viewer.', 'embed-pdf-contact-form-7' ); ?></p>
			</header>
			<div class="control-box">
				<input type="hidden" data-tag-part="basetype" value="<?php echo esc_attr( Embed_PDF_CF7_Form_Tag::TAG_TYPE ); ?>" />
				<?php $tgg->print( 'field_name' ); ?>
				<fieldset class="epdf-pdf-url">
					<legend id="<?php echo esc_attr( $tgg->ref( 'url-legend' ) ); ?>"><?php esc_html_e( 'PDF', 'embed-pdf-contact-form-7' ); ?></legend>
					<button type="button" class="button" data-epdf="choose"><?php esc_html_e( 'Choose PDF', 'embed-pdf-contact-form-7' ); ?></button>
					<input type="text" required pattern="\s*https?:\/\/.+" placeholder="https://" autocomplete="off" data-tag-part="value" data-epdf="url" aria-labelledby="<?php echo esc_attr( $tgg->ref( 'url-legend' ) ); ?>" />
					<div class="epdf-message" data-epdf="message" role="status"></div>
				</fieldset>
				<fieldset>
					<legend id="<?php echo esc_attr( $tgg->ref( 'scale-legend' ) ); ?>"><?php esc_html_e( 'Initial Scale', 'embed-pdf-contact-form-7' ); ?></legend>
					<input type="number" min="0.25" max="10" step="any" placeholder="<?php echo esc_attr( Embed_PDF_CF7_Form_Tag::DEFAULT_SCALE_VALUE ); ?>" data-tag-part="option" data-tag-option="scale:" aria-labelledby="<?php echo esc_attr( $tgg->ref( 'scale-legend' ) ); ?>" />
					<br /><small><?php esc_html_e( 'Loading too small to read? Increase this value to zoom in.', 'embed-pdf-contact-form-7' ); ?></small>
				</fieldset>
				<fieldset>
					<legend><?php esc_html_e( 'Pages', 'embed-pdf-contact-form-7' ); ?></legend>
					<label><input type="checkbox" data-tag-part="option" data-tag-option="show_all_pages" /> <?php esc_html_e( 'Show all pages', 'embed-pdf-contact-form-7' ); ?></label>
					<br /><small><?php esc_html_e( 'Stacks pages vertically instead of showing one at a time.', 'embed-pdf-contact-form-7' ); ?></small>
				</fieldset>
				<?php $tgg->print( 'class_attr' ); ?>
			</div>
			<footer class="insert-box">
				<?php
				$tgg->print( 'insert_box_content' );
				?>
				<p class="mail-tag-tip">
				<?php
				printf(
					/* translators: %s: mail-tag corresponding to the form-tag */
					esc_html__( 'To include the URL of the PDF in the email, insert the corresponding mail-tag %s into the email template.', 'embed-pdf-contact-form-7' ),
					'<strong data-tag-part="mail-tag"></strong>'
				);
				?>
				</p>
			</footer>
			<?php
		}

		/**
		 * Enqueues scripts and styles in the Contact Form 7 form editor.
		 *
		 * @param string $hook_suffix The current dashboard page.
		 * @return void
		 */
		public function enqueue_assets( $hook_suffix ) {
			// Contact Form 7 sets the current form only on its edit and add new pages.
			if ( false === strpos( $hook_suffix, 'wpcf7' ) || ! wpcf7_get_current_contact_form() ) {
				return;
			}

			$can_upload_files = current_user_can( 'upload_files' );
			if ( $can_upload_files ) {
				wp_enqueue_media();
			}

			$min = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
			wp_enqueue_script(
				'epdf_cf7_form_editor',
				plugins_url( "js/form-editor{$min}.js", EMBED_PDF_CONTACT_FORM_7_PATH ),
				array( 'wp-i18n' ),
				EMBED_PDF_CONTACT_FORM_7_VERSION,
				true
			);
			wp_add_inline_script(
				'epdf_cf7_form_editor',
				'const epdf_cf7_form_editor_strings = ' . wp_json_encode(
					array(
						'action'           => self::DOWNLOAD_ACTION,
						'ajax_url'         => admin_url( 'admin-ajax.php' ),
						'can_upload_files' => $can_upload_files,
						'nonce'            => wp_create_nonce( self::DOWNLOAD_ACTION ),
						'site_url'         => site_url(),
					)
				) . ';',
				'before'
			);
			wp_set_script_translations( 'epdf_cf7_form_editor', 'embed-pdf-contact-form-7' );

			wp_enqueue_style(
				'embed-pdf-contact-form-7-editor',
				plugins_url( "css/editor{$min}.css", EMBED_PDF_CONTACT_FORM_7_PATH ),
				array(),
				EMBED_PDF_CONTACT_FORM_7_VERSION
			);
		}

		/**
		 * AJAX handler for the Download PDF into Media Library button.
		 *
		 * @return void
		 */
		public function ajax_handler_download_pdf_media() {
			check_ajax_referer( self::DOWNLOAD_ACTION );

			$url       = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ), array( 'http', 'https' ) ) : '';
			$file_name = sanitize_file_name( rawurldecode( basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) );
			$mimes     = array( 'pdf' => 'application/pdf' );

			if ( ! current_user_can( 'upload_files' ) || ! wp_check_filetype( $file_name, $mimes )['type'] ) {
				wp_send_json_error( array( 'msg' => __( 'The download failed', 'embed-pdf-contact-form-7' ) ) );
			}

			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';

			// Download the file.
			$tmp_file = download_url( $url );
			if ( is_wp_error( $tmp_file ) ) {
				$this->send_download_error( $tmp_file );
			}

			// Is it really a PDF?
			if ( ! wp_check_filetype_and_ext( $tmp_file, $file_name, $mimes )['type'] ) {
				wp_delete_file( $tmp_file );
				wp_send_json_error( array( 'msg' => __( 'The download failed because the file is not a PDF', 'embed-pdf-contact-form-7' ) ) );
			}

			// Move from a temp file to the uploads directory and add to the database.
			$media_id = media_handle_sideload(
				array(
					'name'     => $file_name,
					'tmp_name' => $tmp_file,
				),
				0,
				null,
				array(
					'meta_input' => array(
						/* translators: 1. An external URL. */
						'_source' => sprintf( __( 'Downloaded from %s by Embed PDF for Contact Form 7', 'embed-pdf-contact-form-7' ), $url ),
					),
				)
			);
			if ( is_wp_error( $media_id ) ) {
				wp_delete_file( $tmp_file );
				$this->send_download_error( $media_id );
			}
			wp_send_json_success( array( 'url' => wp_get_attachment_url( $media_id ) ) );
		}

		/**
		 * Sends an error to the browser and exits.
		 *
		 * @param WP_Error $error What went wrong.
		 * @return void
		 */
		protected function send_download_error( $error ) {
			wp_send_json_error(
				array(
					/* translators: 1. An error message. */
					'msg' => sprintf( __( 'The download failed with error "%s"', 'embed-pdf-contact-form-7' ), $error->get_error_message() ),
				)
			);
		}
	}
}
