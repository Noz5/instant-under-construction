<?php
/**
 * Plugin Name:       Instant Under Construction
 * Plugin URI:        https://www.oakmonts.com.au/instant-under-construction
 * Description:       A clean, lightweight coming soon page you can switch on and off. No ads, no upsells, no fluff.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Ninos Hozaya
 * Author URI:        https://www.oakmonts.com.au/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       instant-under-construction
 */

defined( 'ABSPATH' ) || exit;

/* Front end */

// Anyone who can edit posts can still see and work on the real site.
function instant_uc_is_blocked() {
	$blocked = get_option( 'instant_uc_enabled' ) && ! current_user_can( 'edit_posts' );

	/**
	 * Filters whether the current request is blocked. Return false to let it through.
	 *
	 * @param bool $blocked Whether the request is blocked.
	 */
	return (bool) apply_filters( 'instant_uc_is_blocked', $blocked );
}

function instant_uc_default_content() {
	return '<h1>' . esc_html__( 'Coming Soon', 'instant-under-construction' ) . "</h1>\n"
		. '<p>' . esc_html__( 'Our website is under construction. Stay tuned!', 'instant-under-construction' ) . '</p>';
}

// Priority 0 runs before core renders sitemaps or redirects to a guessed URL.
add_action( 'template_redirect', 'instant_uc_maybe_show_page', 0 );
function instant_uc_maybe_show_page() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview.
	if ( isset( $_GET['instant_uc_preview'] ) && current_user_can( 'manage_options' ) ) {
		instant_uc_render_page( 200 );
	}

	if ( instant_uc_is_blocked() && ! is_robots() && ! is_favicon() ) {
		instant_uc_render_page( 503 );
	}
}

function instant_uc_render_page( $status ) {
	$content = get_option( 'instant_uc_content' );
	if ( ! $content ) {
		$content = instant_uc_default_content();
	}

	status_header( $status );
	nocache_headers();
	header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
	if ( 503 === $status ) {
		header( 'Retry-After: 3600' );
	}

	wp_register_style( 'instant-uc', false, array(), '1.0.0' );
	wp_add_inline_style(
		'instant-uc',
		'body{margin:0;min-height:100vh;display:grid;place-items:center;font:18px/1.6 system-ui,sans-serif;color:#1d2327;background:#fff}'
		. 'main{box-sizing:border-box;width:100%;max-width:720px;padding:32px;text-align:center}'
		. 'h1{font-size:clamp(2rem,6vw,3.5rem);line-height:1.15;margin:0 0 16px}'
		. 'img{max-width:100%;height:auto}'
	);
	?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php bloginfo( 'name' ); ?></title>
	<?php
	wp_site_icon();
	wp_print_styles( 'instant-uc' );
	?>
</head>
<body>
	<main><?php echo wp_kses_post( $content ); ?></main>
</body>
</html>
	<?php
	exit;
}

// Stop hidden content leaking through the REST API.
// Priority 200 runs after core has worked out who the user is.
add_filter( 'rest_authentication_errors', 'instant_uc_block_rest', 200 );
function instant_uc_block_rest( $result ) {
	if ( ! is_wp_error( $result ) && instant_uc_is_blocked() ) {
		return new WP_Error(
			'instant_uc_enabled',
			__( 'This website is under construction.', 'instant-under-construction' ),
			array( 'status' => 503 )
		);
	}
	return $result;
}

/* Admin */

add_action( 'admin_init', 'instant_uc_register_settings' );
function instant_uc_register_settings() {
	register_setting(
		'instant_uc',
		'instant_uc_enabled',
		array(
			'type'              => 'boolean',
			'sanitize_callback' => 'rest_sanitize_boolean',
		)
	);
	register_setting(
		'instant_uc',
		'instant_uc_content',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'instant_uc_sanitize_content',
		)
	);
}

function instant_uc_sanitize_content( $content ) {
	return trim( wp_kses_post( (string) $content ) );
}

add_action( 'admin_menu', 'instant_uc_add_settings_page' );
function instant_uc_add_settings_page() {
	$title = __( 'Under Construction', 'instant-under-construction' );
	add_options_page( $title, $title, 'manage_options', 'instant-under-construction', 'instant_uc_settings_page' );
}

function instant_uc_settings_url() {
	return admin_url( 'options-general.php?page=instant-under-construction' );
}

// Show a notice once, right after the page is switched on.
add_action( 'update_option_instant_uc_enabled', 'instant_uc_queue_notice', 10, 2 );
function instant_uc_queue_notice( $old, $new ) {
	if ( $new && ! $old ) {
		set_transient( 'instant_uc_notice', 1, MINUTE_IN_SECONDS );
	}
}

// The very first save adds the option instead of updating it.
add_action( 'add_option_instant_uc_enabled', 'instant_uc_queue_first_notice', 10, 2 );
function instant_uc_queue_first_notice( $option, $value ) {
	instant_uc_queue_notice( false, $value );
}

function instant_uc_show_notice() {
	if ( ! get_transient( 'instant_uc_notice' ) ) {
		return;
	}
	delete_transient( 'instant_uc_notice' );
	?>
	<div class="notice notice-warning is-dismissible">
		<p><strong><?php esc_html_e( 'Your website is now under construction.', 'instant-under-construction' ); ?></strong></p>
		<ul class="ul-disc">
			<li><?php esc_html_e( 'Visitors see your under construction page. Only logged-in users who can edit posts see the real site.', 'instant-under-construction' ); ?></li>
			<li><?php esc_html_e( 'Using a caching plugin? Clear its cache now so the change shows straight away.', 'instant-under-construction' ); ?></li>
			<li><?php esc_html_e( 'To see what visitors see, open your site in a private window.', 'instant-under-construction' ); ?></li>
		</ul>
	</div>
	<?php
}

function instant_uc_settings_page() {
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
		<?php instant_uc_show_notice(); ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'instant_uc' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Status', 'instant-under-construction' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="instant_uc_enabled" value="1" <?php checked( get_option( 'instant_uc_enabled' ) ); ?>>
							<?php esc_html_e( 'Show the under construction page to visitors', 'instant-under-construction' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Using a cache? Clear it after switching on or off.', 'instant-under-construction' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="instant_uc_content"><?php esc_html_e( 'Page content', 'instant-under-construction' ); ?></label></th>
					<td>
						<textarea name="instant_uc_content" id="instant_uc_content" class="large-text code" rows="10" placeholder="<?php echo esc_attr( instant_uc_default_content() ); ?>"><?php echo esc_textarea( get_option( 'instant_uc_content', '' ) ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Text or HTML. Leave empty to use the default message.', 'instant-under-construction' ); ?>
							<a href="<?php echo esc_url( home_url( '/?instant_uc_preview=1' ) ); ?>" target="_blank"><?php esc_html_e( 'Preview saved page', 'instant-under-construction' ); ?></a>
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'instant_uc_action_links' );
function instant_uc_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( instant_uc_settings_url() ) . '">' . esc_html__( 'Settings', 'instant-under-construction' ) . '</a>' );
	return $links;
}

// One-click switch in the toolbar, which also reminds you the site is hidden.
add_action( 'admin_bar_menu', 'instant_uc_admin_bar', 100 );
function instant_uc_admin_bar( $bar ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$enabled = (bool) get_option( 'instant_uc_enabled' );
	$url     = admin_url( 'admin-post.php?action=instant_uc_switch&to=' . ( $enabled ? 'off' : 'on' ) );

	$bar->add_node(
		array(
			'id'    => 'instant-uc',
			'title' => $enabled
				? esc_html__( 'Under Construction: On', 'instant-under-construction' )
				: esc_html__( 'Under Construction: Off', 'instant-under-construction' ),
			'href'  => wp_nonce_url( $url, 'instant_uc_switch' ),
			'meta'  => array(
				'title' => $enabled
					? esc_attr__( 'Click to switch off', 'instant-under-construction' )
					: esc_attr__( 'Click to switch on', 'instant-under-construction' ),
			),
		)
	);
}

add_action( 'admin_post_instant_uc_switch', 'instant_uc_switch' );
function instant_uc_switch() {
	check_admin_referer( 'instant_uc_switch' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'instant-under-construction' ), 403 );
	}

	$enable = isset( $_GET['to'] ) && 'on' === $_GET['to'];
	update_option( 'instant_uc_enabled', $enable );

	// Switching on goes to the settings page, where the notice is shown.
	$back = $enable ? false : wp_get_referer();
	wp_safe_redirect( $back ? $back : instant_uc_settings_url() );
	exit;
}
