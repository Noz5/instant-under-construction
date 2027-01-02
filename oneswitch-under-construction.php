<?php
/**
 * Plugin Name:       OneSwitch Under Construction
 * Description:       A clean, lightweight coming soon page you can switch on and off. No ads, no upsells, no fluff.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Ninos Hozaya
 * Author URI:        https://profiles.wordpress.org/hozaya/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       oneswitch-under-construction
 */

defined( 'ABSPATH' ) || exit;

/* Front end */

// Anyone who can edit posts can still see and work on the real site.
function oneswitch_uc_is_blocked() {
	$blocked = get_option( 'oneswitch_uc_enabled' ) && ! current_user_can( 'edit_posts' );

	/**
	 * Filters whether the current request is blocked. Return false to let it through.
	 *
	 * @param bool $blocked Whether the request is blocked.
	 */
	return (bool) apply_filters( 'oneswitch_uc_is_blocked', $blocked );
}

function oneswitch_uc_default_content() {
	return '<h1>' . esc_html__( 'Coming Soon', 'oneswitch-under-construction' ) . "</h1>\n"
		. '<p>' . esc_html__( 'Our website is under construction. Stay tuned!', 'oneswitch-under-construction' ) . '</p>';
}

// Priority 0 runs before core renders sitemaps or redirects to a guessed URL.
add_action( 'template_redirect', 'oneswitch_uc_maybe_show_page', 0 );
function oneswitch_uc_maybe_show_page() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview.
	if ( isset( $_GET['oneswitch_uc_preview'] ) && current_user_can( 'manage_options' ) ) {
		oneswitch_uc_render_page( 200 );
	}

	if ( oneswitch_uc_is_blocked() && ! is_robots() && ! is_favicon() ) {
		oneswitch_uc_render_page( 503 );
	}
}

function oneswitch_uc_render_page( $status ) {
	$content = get_option( 'oneswitch_uc_content' );
	if ( ! $content ) {
		$content = oneswitch_uc_default_content();
	}

	status_header( $status );
	nocache_headers();
	header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
	if ( 503 === $status ) {
		header( 'Retry-After: 3600' );
	}

	wp_register_style( 'oneswitch-uc', false, array(), '1.0.0' );
	wp_add_inline_style(
		'oneswitch-uc',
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
	wp_print_styles( 'oneswitch-uc' );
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
add_filter( 'rest_authentication_errors', 'oneswitch_uc_block_rest', 200 );
function oneswitch_uc_block_rest( $result ) {
	if ( ! is_wp_error( $result ) && oneswitch_uc_is_blocked() ) {
		return new WP_Error(
			'oneswitch_uc_enabled',
			__( 'This website is under construction.', 'oneswitch-under-construction' ),
			array( 'status' => 503 )
		);
	}
	return $result;
}

/* Admin */

add_action( 'admin_init', 'oneswitch_uc_register_settings' );
function oneswitch_uc_register_settings() {
	register_setting(
		'oneswitch_uc',
		'oneswitch_uc_enabled',
		array(
			'type'              => 'boolean',
			'sanitize_callback' => 'rest_sanitize_boolean',
		)
	);
	register_setting(
		'oneswitch_uc',
		'oneswitch_uc_content',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'oneswitch_uc_sanitize_content',
		)
	);
}

function oneswitch_uc_sanitize_content( $content ) {
	return trim( wp_kses_post( (string) $content ) );
}

add_action( 'admin_menu', 'oneswitch_uc_add_settings_page' );
function oneswitch_uc_add_settings_page() {
	$title = __( 'Under Construction', 'oneswitch-under-construction' );
	add_options_page( $title, $title, 'manage_options', 'oneswitch-under-construction', 'oneswitch_uc_settings_page' );
}

function oneswitch_uc_settings_url() {
	return admin_url( 'options-general.php?page=oneswitch-under-construction' );
}

// Show a notice once, right after the page is switched on.
add_action( 'update_option_oneswitch_uc_enabled', 'oneswitch_uc_queue_notice', 10, 2 );
function oneswitch_uc_queue_notice( $old, $new ) {
	if ( $new && ! $old ) {
		set_transient( 'oneswitch_uc_notice', 1, MINUTE_IN_SECONDS );
	}
}

// The very first save adds the option instead of updating it.
add_action( 'add_option_oneswitch_uc_enabled', 'oneswitch_uc_queue_first_notice', 10, 2 );
function oneswitch_uc_queue_first_notice( $option, $value ) {
	oneswitch_uc_queue_notice( false, $value );
}

function oneswitch_uc_show_notice() {
	if ( ! get_transient( 'oneswitch_uc_notice' ) ) {
		return;
	}
	delete_transient( 'oneswitch_uc_notice' );
	?>
	<div class="notice notice-warning is-dismissible">
		<p><strong><?php esc_html_e( 'Your website is now under construction.', 'oneswitch-under-construction' ); ?></strong></p>
		<ul class="ul-disc">
			<li><?php esc_html_e( 'Visitors see your under construction page. Only logged-in users who can edit posts see the real site.', 'oneswitch-under-construction' ); ?></li>
			<li><?php esc_html_e( 'Using a caching plugin? Clear its cache now so the change shows straight away.', 'oneswitch-under-construction' ); ?></li>
			<li><?php esc_html_e( 'To see what visitors see, open your site in a private window.', 'oneswitch-under-construction' ); ?></li>
		</ul>
	</div>
	<?php
}

function oneswitch_uc_settings_page() {
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
		<?php oneswitch_uc_show_notice(); ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'oneswitch_uc' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Status', 'oneswitch-under-construction' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="oneswitch_uc_enabled" value="1" <?php checked( get_option( 'oneswitch_uc_enabled' ) ); ?>>
							<?php esc_html_e( 'Show the under construction page to visitors', 'oneswitch-under-construction' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Using a cache? Clear it after switching on or off.', 'oneswitch-under-construction' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="oneswitch_uc_content"><?php esc_html_e( 'Page content', 'oneswitch-under-construction' ); ?></label></th>
					<td>
						<textarea name="oneswitch_uc_content" id="oneswitch_uc_content" class="large-text code" rows="10" placeholder="<?php echo esc_attr( oneswitch_uc_default_content() ); ?>"><?php echo esc_textarea( get_option( 'oneswitch_uc_content', '' ) ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Text or HTML. Leave empty to use the default message.', 'oneswitch-under-construction' ); ?>
							<a href="<?php echo esc_url( home_url( '/?oneswitch_uc_preview=1' ) ); ?>" target="_blank"><?php esc_html_e( 'Preview saved page', 'oneswitch-under-construction' ); ?></a>
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'oneswitch_uc_action_links' );
function oneswitch_uc_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( oneswitch_uc_settings_url() ) . '">' . esc_html__( 'Settings', 'oneswitch-under-construction' ) . '</a>' );
	return $links;
}

// One-click switch in the toolbar, which also reminds you the site is hidden.
add_action( 'admin_bar_menu', 'oneswitch_uc_admin_bar', 100 );
function oneswitch_uc_admin_bar( $bar ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$enabled = (bool) get_option( 'oneswitch_uc_enabled' );
	$url     = admin_url( 'admin-post.php?action=oneswitch_uc_switch&to=' . ( $enabled ? 'off' : 'on' ) );

	$bar->add_node(
		array(
			'id'    => 'oneswitch-uc',
			'title' => $enabled
				? esc_html__( 'Under Construction: On', 'oneswitch-under-construction' )
				: esc_html__( 'Under Construction: Off', 'oneswitch-under-construction' ),
			'href'  => wp_nonce_url( $url, 'oneswitch_uc_switch' ),
			'meta'  => array(
				'title' => $enabled
					? esc_attr__( 'Click to switch off', 'oneswitch-under-construction' )
					: esc_attr__( 'Click to switch on', 'oneswitch-under-construction' ),
			),
		)
	);
}

add_action( 'admin_post_oneswitch_uc_switch', 'oneswitch_uc_switch' );
function oneswitch_uc_switch() {
	check_admin_referer( 'oneswitch_uc_switch' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'oneswitch-under-construction' ), 403 );
	}

	$enable = isset( $_GET['to'] ) && 'on' === $_GET['to'];
	update_option( 'oneswitch_uc_enabled', $enable );

	// Switching on goes to the settings page, where the notice is shown.
	$back = $enable ? false : wp_get_referer();
	wp_safe_redirect( $back ? $back : oneswitch_uc_settings_url() );
	exit;
}
