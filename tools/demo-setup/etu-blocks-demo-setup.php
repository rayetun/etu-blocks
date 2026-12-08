<?php
/**
 * Plugin Name:       Etu Blocks Demo Setup
 * Description:       One-off setup for the public Etu Blocks demo site. Go to Tools, Etu Blocks demo, press the button once, then delete this plugin.
 * Version:           1.0.0
 * Requires at least: 6.7
 * Requires PHP:      7.4
 * Author:            Rayhan Uddin
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * Builds the same landing page as the WordPress.org Live Preview, from the same
 * seed file (seed.php, which tools/build-blueprint.php also embeds in the blueprint), with
 * ETUBLOCKS_DEMO_PUBLIC on: "Edit this page" buttons point to the Live Preview,
 * because visitors to a public site are not logged in.
 *
 * Development tool: lives in /tools, which is excluded from the plugin zip.
 *
 * @package Etublocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	static function () {
		add_management_page(
			'Etu Blocks demo',
			'Etu Blocks demo',
			'manage_options',
			'etublocks-demo-setup',
			'etublocks_demo_setup_screen'
		);
	}
);

/**
 * The Tools screen: one button that runs the seed.
 *
 * @return void
 */
function etublocks_demo_setup_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	echo '<div class="wrap"><h1>Etu Blocks demo setup</h1>';

	$ran = false;
	if ( isset( $_POST['etublocks_demo_run'] ) ) {
		check_admin_referer( 'etublocks_demo_run' );
		if ( ! class_exists( '\Etublocks\CSS_Generator' ) ) {
			echo '<div class="notice notice-error"><p>Install and activate Etu Blocks first.</p></div>';
		} elseif ( get_option( 'etublocks_preview_seeded' ) ) {
			echo '<div class="notice notice-warning"><p>The demo is already set up. Nothing was changed.</p></div>';
		} else {
			if ( ! defined( 'ETUBLOCKS_DEMO_PUBLIC' ) ) {
				define( 'ETUBLOCKS_DEMO_PUBLIC', true );
			}
			if ( function_exists( 'set_time_limit' ) ) {
				@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Photo downloads can take a while.
			}
			require __DIR__ . '/seed.php';
			$ran = true;
		}
	}

	if ( get_option( 'etublocks_preview_seeded' ) ) {
		$front = (int) get_option( 'page_on_front' );
		echo '<div class="notice notice-success"><p>' . ( $ran ? 'Done. ' : '' ) . 'The demo page is the front page. '
			. '<a href="' . esc_url( home_url( '/' ) ) . '">View the site</a>'
			. ( $front ? ' · <a href="' . esc_url( (string) get_edit_post_link( $front ) ) . '">Edit the page</a>' : '' )
			. '</p><p>You can now deactivate and delete this plugin.</p></div>';
	} else {
		echo '<p>This builds the Etu Blocks landing page, sample posts and categories, downloads CC0 photos from the WordPress Photo Directory, and makes the page your front page. It also removes the default "Sample Page" and "Hello world!" post.</p>';
		echo '<form method="post">';
		wp_nonce_field( 'etublocks_demo_run' );
		echo '<p><button type="submit" name="etublocks_demo_run" value="1" class="button button-primary">Build the demo</button></p></form>';
	}

	echo '</div>';
}
