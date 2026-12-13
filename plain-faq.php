<?php
/**
 * Plugin Name:       Plain FAQ
 * Plugin URI:        https://github.com/0xfemi/plain-faq
 * Description:       A server-rendered FAQ block built on native details elements. No front-end JavaScript.
 * Version:           0.1.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            Oluwafemi Adenigba
 * Author URI:        https://github.com/0xfemi
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       plain-faq
 * Domain Path:       /languages
 *
 * @package PlainFAQ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PLAIN_FAQ_VERSION', '0.1.0' );
define( 'PLAIN_FAQ_DIR', plugin_dir_path( __FILE__ ) );

require_once PLAIN_FAQ_DIR . 'includes/functions.php';

/**
 * Registers the block from its built block.json.
 *
 * The block.json file is the single source of truth for attributes,
 * supports and assets. Its render.php (copied into build/ by
 * `npm run build`) produces the front-end markup.
 *
 * @return void
 */
function plain_faq_register_block() {
	load_plugin_textdomain( 'plain-faq', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

	$block_type = register_block_type( PLAIN_FAQ_DIR . 'build/faq' );

	// WordPress sets script translations from block.json's textdomain, but
	// only looks in wp-content/languages. Point it at the bundled files too.
	if ( $block_type && ! empty( $block_type->editor_script_handles ) ) {
		foreach ( $block_type->editor_script_handles as $handle ) {
			wp_set_script_translations( $handle, 'plain-faq', PLAIN_FAQ_DIR . 'languages' );
		}
	}
}
add_action( 'init', 'plain_faq_register_block' );
