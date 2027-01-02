=== OneSwitch Under Construction ===
Contributors: hozaya
Tags: coming soon, under construction, maintenance mode, launch page, lightweight
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A clean, lightweight coming soon page you can switch on and off. No ads, no upsells, no fluff.

== Description ==

Put your website under construction with one switch. That's the whole plugin.

**What makes it different**

* **One switch.** Turn it on or off from the toolbar with one click. No setup wizard, no templates, no page builder.
* **Nothing to sell you.** No ads, no upsells, no premium version, no tracking and no external requests.
* **Your content stays hidden.** It closes the REST API, feeds and sitemaps to visitors as well as your pages, so unfinished content doesn't leak early.
* **Tiny.** One small PHP file does all the work. No JavaScript and no extra database tables.

**How it works**

* Write your message in text or HTML, or leave it empty for a simple default.
* Visitors see your page. Anyone who can edit posts sees the real site.
* Search engines get a proper "503 temporarily unavailable" response.

== Installation ==

1. Install and activate the plugin.
2. Go to Settings > Under Construction.
3. Tick the box and save, or use the switch in the toolbar.

== Frequently Asked Questions ==

= Who can still see the real site? =

Logged-in users who can edit posts: administrators, editors, authors and contributors.

= How do I log in while it is on? =

Go to /wp-admin or /wp-login.php as usual.

= I turned it on but visitors still see the old site. Why? =

Your caching plugin, host or CDN is serving saved pages. Clear the cache after switching it on or off.

= Can I use CSS and JavaScript? =

Inline styles work, such as `<h1 style="color:red">`. Script and style tags are removed for security.

= Does it affect other plugins? =

While it is on, the REST API is closed to visitors. Services that call your site through it, such as payment webhooks, will not get through until you switch it off.

Developers can let requests through with the `oneswitch_uc_is_blocked` filter:

`add_filter( 'oneswitch_uc_is_blocked', function ( $blocked ) {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '';
	return 0 === strpos( $uri, '/wp-json/my-plugin/webhook' ) ? false : $blocked;
} );`

= Should I use it on a site that is already live? =

For short periods, yes. If it stays on for a long time, search engines may drop your pages from their results.

= What happens to my content if I deactivate it? =

It is kept. Your settings are removed only when you delete the plugin.

== Screenshots ==

1. The settings page: one checkbox and one text box.
2. The default page visitors see.

== Changelog ==

= 1.0.0 =
* First release.
