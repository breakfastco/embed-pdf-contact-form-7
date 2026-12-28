(function() {
	const { __ } = wp.i18n;
	const strings = epdf_cf7_form_editor_strings;

	document.addEventListener( 'DOMContentLoaded', function() {
		document.querySelectorAll( '.epdf-pdf-url' ).forEach( addHandlers );
	});

	/**
	 * Adds features to the PDF setting in the form-tag generator dialog.
	 *
	 * @param {HTMLElement} setting
	 * @returns void
	 */
	function addHandlers( setting ) {
		const urlEl = setting.querySelector( '[data-epdf="url"]' );
		const messageEl = setting.querySelector( '[data-epdf="message"]' );
		const dialog = setting.closest( 'dialog' );
		// Changes when the URL does, so slow answers about old URLs are ignored.
		var checkId = 0;

		setting.querySelector( '[data-epdf="choose"]' ).addEventListener( 'click', handleChooseClick );
		urlEl.addEventListener( 'input', checkUrl );
		// Contact Form 7 resets the form each time the dialog opens.
		urlEl.form.addEventListener( 'reset', function() {
			checkId++;
			setMessage();
		});

		/**
		 * Shows a message below the URL, or clears it.
		 *
		 * @param {...(string|Node)} content
		 */
		function setMessage( ...content ) {
			messageEl.replaceChildren( ...content );
			urlEl.classList.toggle( 'epdf-error', content.length > 0 );
		}

		function setUrl( url ) {
			urlEl.value = url;
			// Contact Form 7 updates the form-tag when settings change.
			urlEl.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			checkUrl();
		}

		// Warn about URLs that will not load in the viewer.
		function checkUrl() {
			const id = ++checkId;
			const value = urlEl.value.trim();
			setMessage();
			if ( '' === value ) {
				return;
			}

			// Is it a valid URL?
			const url = parseHttpUrl( value );
			if ( ! url ) {
				setMessage( __( 'Please enter a valid URL.', 'embed-pdf-contact-form-7' ) );
				return;
			}

			// Is it a local URL?
			if ( url.origin !== new URL( strings.site_url ).origin ) {
				showCorsMessage();
				return;
			}

			// Does the file exist?
			fetch( url, { method: 'HEAD', cache: 'no-store', credentials: 'omit' } )
				.then( response => response.ok, () => false )
				.then( exists => {
					if ( ! exists && id === checkId ) {
						setMessage( __( 'No file exists at the provided URL.', 'embed-pdf-contact-form-7' ) );
					}
				});
		}

		function showCorsMessage() {
			const link = document.createElement( 'a' );
			link.href = 'https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS';
			link.target = '_blank';
			link.textContent = __( 'Learn about CORS →', 'embed-pdf-contact-form-7' );
			const content = [
				__( 'Only PDFs hosted by this website and other websites listing this website in a CORS header ‘Access-Control-Allow-Origin’ can load in the viewer.', 'embed-pdf-contact-form-7' ),
				' ',
				link
			];
			// Can the user upload files into the Media Library?
			if ( strings.can_upload_files ) {
				const button = document.createElement( 'button' );
				button.type = 'button';
				button.className = 'button';
				button.textContent = __( 'Download PDF into Media Library', 'embed-pdf-contact-form-7' );
				button.addEventListener( 'click', handleDownloadClick );
				content.push( document.createElement( 'br' ), button );
			}
			setMessage( ...content );
		}

		function handleChooseClick() {
			if ( ! strings.can_upload_files ) {
				setMessage( __( 'Sorry, you do not have access to the Media Library.', 'embed-pdf-contact-form-7' ) );
				return;
			}
			const frame = wp.media({
				title: __( 'Choose PDF', 'embed-pdf-contact-form-7' ),
				button: {
					text: __( 'Load', 'embed-pdf-contact-form-7' )
				},
				library: { type: 'application/pdf' },
				multiple: false
			});
			frame.on( 'select', function() {
				setUrl( frame.state().get( 'selection' ).first().toJSON().url );
			});
			/*
			 * Modal dialogs cover everything else on the page, including the
			 * Media Library. Close ours while the library is open. The empty
			 * string tells Contact Form 7 not to insert a form-tag.
			 */
			frame.on( 'close', function() {
				if ( ! dialog.open ) {
					dialog.showModal();
				}
			});
			dialog.close( '' );
			frame.open();
		}

		function handleDownloadClick( e ) {
			const id = checkId;
			e.target.disabled = true;
			// Make an AJAX call to obtain the file.
			fetch( strings.ajax_url, {
				method: 'POST',
				body: new URLSearchParams({
					action: strings.action,
					_ajax_nonce: strings.nonce,
					url: urlEl.value.trim(),
				})
			})
			.then( response => response.json() )
			.then( response => {
				if ( id !== checkId ) {
					// The user changed the URL while waiting.
					return;
				}
				if ( response.success ) {
					setUrl( response.data.url );
				} else {
					setMessage( response.data.msg );
				}
			})
			.catch( error => {
				console.error( '[Embed PDF for Contact Form 7] Download failed.' );
				console.error( error );
				if ( id === checkId ) {
					setMessage( __( 'The download failed', 'embed-pdf-contact-form-7' ) );
				}
			});
		}
	}

	/**
	 * @param {string} string
	 * @returns {URL|null}
	 */
	function parseHttpUrl( string ) {
		try {
			const url = new URL( string );
			return [ 'http:', 'https:' ].includes( url.protocol ) ? url : null;
		} catch ( _ ) {
			return null;
		}
	}
}());
