<?php
/**
 * The thumbnails of the template lists, rendered by the server.
 *
 * @package    Acato\Block_Editor_Templates
 */

namespace Acato\Block_Editor_Templates;

use Acato\Block_Editor_Templates\Admin\Admin;
use WP_Post;

/**
 * Renders a template's blocks as the site does, for the thumbnails in the template lists.
 *
 * Each thumbnail is a lazily loaded iframe of this page, so the list screen loads no block editor at all.
 * The page is a front-end request, so the theme's own styles apply, as on the site. It holds no scripts,
 * and the iframe is sandboxed: tracking or block scripts don't run in a thumbnail.
 *
 * A theme can lay the page out with its own abet-preview.php, see templates/abet-preview.php.
 *
 * @package    Acato\Block_Editor_Templates
 */
class Preview {

	/**
	 * The query argument with the template's post ID.
	 */
	const QUERY_ARG = 'abet_template_preview';

	/**
	 * The nonce action, followed by the template's post ID.
	 */
	const NONCE_ACTION = 'abet_template_preview_';

	/**
	 * The width, in pixels, the template is laid out at before the list scales it down.
	 */
	const VIEWPORT_WIDTH = 1200;

	/**
	 * The singleton instance of this class.
	 *
	 * @var Preview|null $instance The singleton instance of this class.
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance of this class.
	 *
	 * @return Preview The singleton instance of this class.
	 */
	public static function get_instance() {
		if ( ! self::$instance ) {
			self::$instance = new Preview();
		}

		return self::$instance;
	}

	/**
	 * Register the hooks.
	 */
	private function __construct() {
		// Before canonical redirects and the theme's own template_redirect work.
		add_action( 'template_redirect', [ self::class, 'maybe_render' ], 0 );
	}

	/**
	 * The URL of a template's thumbnail.
	 *
	 * It changes when the template is saved, so the browser may keep a thumbnail until then.
	 *
	 * @param WP_Post $post The template post.
	 *
	 * @return string
	 */
	public static function url( $post ) {
		return add_query_arg(
			[
				self::QUERY_ARG => $post->ID,
				'ver'           => (string) strtotime( $post->post_modified_gmt ),
				'_wpnonce'      => wp_create_nonce( self::NONCE_ACTION . $post->ID ),
			],
			home_url( '/' )
		);
	}

	/**
	 * Render the thumbnail page when it is asked for, for a user who may edit the template.
	 *
	 * @return void
	 */
	public static function maybe_render() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified below, per template.
		if ( ! isset( $_GET[ self::QUERY_ARG ] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified below, per template.
		$post_id = absint( wp_unslash( $_GET[ self::QUERY_ARG ] ) );
		$nonce   = isset( $_GET['_wpnonce'] ) ? sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		$post    = get_post( $post_id );

		header( 'X-Robots-Tag: noindex, nofollow' );

		if (
			! $post instanceof WP_Post
			|| ! array_key_exists( $post->post_type, Admin::post_types() )
			|| ! current_user_can( 'edit_post', $post->ID )
			|| ! wp_verify_nonce( $nonce, self::NONCE_ACTION . $post->ID )
		) {
			nocache_headers();
			status_header( 403 );
			exit;
		}

		// Only this user may see it, and only in the template list's own frames. The URL changes with every
		// save, so the browser may keep it for a while.
		header( 'Cache-Control: private, max-age=' . DAY_IN_SECONDS );
		header( "Content-Security-Policy: script-src 'none'; frame-ancestors 'self'" );

		self::render( $post );
		exit;
	}

	/**
	 * Print the thumbnail page: the template's blocks with the theme's styles, without scripts.
	 *
	 * @param WP_Post $post The template post.
	 *
	 * @return void
	 */
	private static function render( $post ) {
		global $abet_template_post;

		$abet_template_post = $post;

		show_admin_bar( false );
		add_filter( 'wp_robots', 'wp_robots_no_robots' );

		// A picture of the template: no scripts, the head's or the footer's.
		add_filter( 'print_scripts_array', '__return_empty_array', PHP_INT_MAX );

		$template = locate_template( [ 'abet-preview.php' ] );
		if ( ! $template ) {
			$template = ABET_ABSPATH . 'templates/abet-preview.php';
		}

		// Themes and plugins also print scripts straight into wp_head and wp_footer, outside the queue above.
		ob_start( [ self::class, 'strip_scripts' ] );
		include $template;
		ob_end_flush();
	}

	/**
	 * Remove every script from the thumbnail page, and every noscript fallback.
	 *
	 * The sandbox would block the scripts anyway, but each blocked one is a warning in the browser's console.
	 * In a page that can't run scripts the browser shows the noscript fallbacks instead, such as a tag manager's
	 * tracking iframe, which would count every thumbnail as a visit.
	 *
	 * @param string $html The thumbnail page.
	 *
	 * @return string
	 */
	public static function strip_scripts( $html ) {
		return (string) preg_replace( '#<(script|noscript)\b[^>]*>.*?</\1\s*>#is', '', $html );
	}
}
