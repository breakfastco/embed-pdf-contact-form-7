=== Embed PDF for Contact Form 7 ===

Contributors: salzano
Tags: contact form 7, cf7, pdf, pdf viewer
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

An add-on for Contact Form 7. Provides a PDF Viewer form-tag.


== Description ==

Embed PDF for Contact Form 7 provides a PDF viewer form-tag. Include PDF files in forms without requiring users to download the PDF. Supports multi-page documents for PDF flipbooks in Contact Form 7. Provides zoom controls.

= Features =

* Add a PDF viewer to any Contact Form 7 form
* Choose PDF from Media Library or provide local URL
* Set default zoom level
* Supports multi-page PDFs
* Show one page at a time or all pages stacked vertically
* Include the URL of the PDF in emails with a mail-tag
* Populate the PDF URL from a query string or shortcode attribute

= Demo =

[https://breakfastco.xyz/embed-pdf-contact-form-7/](https://breakfastco.xyz/embed-pdf-contact-form-7/)

Have an idea for a new feature? Please create an Issue on Github or Support Topic on wordpress.org.


== Installation ==

1. Search for Embed PDF for Contact Form 7 in the Add New tab of the dashboard plugins page and press the Install Now button
1. Activate the plugin through the 'Plugins' menu in WordPress
1. Open a form through the 'Contact' menu in WordPress
1. Press the 'PDF viewer' button above the form template, choose a PDF, and press Insert Tag

Contact Form 7 version 6.0 or newer is required.

= pdfjs-dist package =

This plugin includes https://www.npmjs.com/package/pdfjs-dist (Mozilla PDF.js). No unusual or additional action is required to download or install this plugin. To rebuild the vendored scripts from the plugin directory:

npm install
npm run build


== Frequently Asked Questions ==

= What options does the form-tag support? =

`[pdf_viewer pdf-1 scale:1.5 show_all_pages class:my-class "https://example.com/file.pdf"]`

* `scale:1.5` sets the initial zoom level, from 0.25 to 10. The default is 1.
* `show_all_pages` stacks pages vertically instead of showing one at a time.
* `class:my-class` adds a CSS class to the viewer.
* `default:get` loads the PDF URL found in a query string parameter that has the same name as the form-tag, like `?pdf-1=https://example.com/file.pdf`. The URL in the form-tag is used when the parameter is missing or is not a URL.
* `default:shortcode_attr` loads the PDF URL found in an attribute of the form's shortcode. Contact Form 7 requires [a code snippet](https://contactform7.com/getting-default-values-from-shortcode-attributes/) to allow the attribute.

Do not put the form-tag inside a label element. Browsers press the first button in a label when the label is clicked.

= Why won't a PDF on another website load? =

Browsers only allow it if the other website lists yours in a CORS header. Press the Download PDF into Media Library button in the form-tag generator to host the PDF on your website instead.

= How can I suggest a new feature for this plugin? =

Please create an [Issue on Github](https://github.com/breakfastco/embed-pdf-contact-form-7/issues) or Support Topic on wordpress.org.


== Screenshots ==

1. Screenshot of a PDF embedded in a Contact Form 7 form.
1. Screenshot of a PDF viewer form-tag in the Contact Form 7 form editor. The PDF viewer button above the form template creates it.
1. Screenshot of the form-tag generator showing the PDF viewer settings.


== Changelog ==

= 1.0.0 =
* [Added] First version.


== Upgrade Notice ==

= 1.0.0 =
First version.
