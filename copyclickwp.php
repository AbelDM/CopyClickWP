<?php
/**
 * Plugin Name:       CopyClickWP
 * Plugin URI:        https://github.com/AbelDM/CopyClickWP
 * Description:       Botón moderno de copiar código con un clic para bloques &lt;pre&gt; y etiquetas &lt;code&gt; en línea. Accesible (A11y), optimizado para WPO, compatible con Gutenberg, Classic Editor, WPBakery y Elementor.
 * Version:           1.0.1
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Abel Daza
 * Author URI:        https://wa.me/51994447715
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       copyclickwp
 * Domain Path:       /languages
 *
 * @package CopyClickWP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Constantes principales del plugin.
 */
define( 'CCWP_VERSION', '1.0.1' );
define( 'CCWP_PLUGIN_FILE', __FILE__ );
define( 'CCWP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CCWP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CCWP_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'CCWP_OPTION_KEY', 'ccwp_settings' );
define( 'CCWP_SUPPORT_WHATSAPP', 'https://wa.me/51994447715' );
define( 'CCWP_SUPPORT_PHONE', '+51 994447715' );

/**
 * Devuelve los valores por defecto de configuración de CopyClickWP.
 *
 * @return array<string, mixed>
 */
function ccwp_get_default_options() {
	return array(
		'selector'            => 'pre, code',
		'pre_mode'            => 'hover',
		'enable_inline'       => 1,
		'show_language_badge' => 1,
		'strip_line_numbers'  => 1,
		'strip_prompts'       => 0,
		'force_global_load'   => 0,
		'button_text'         => __( 'Copiar', 'copyclickwp' ),
		'copied_text'         => __( '¡Copiado!', 'copyclickwp' ),
		'hover_tooltip_text'  => __( 'Este texto se puede copiar', 'copyclickwp' ),
		'theme'               => 'dark',
		'custom_bg'           => '#1e293b',
		'custom_text'         => '#f8fafc',
		'custom_accent'       => '#22c55e',
	);
}

/**
 * Obtiene la configuración guardada combinada con los valores por defecto.
 *
 * @return array<string, mixed>
 */
function ccwp_get_options() {
	$saved = get_option( CCWP_OPTION_KEY, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}

	return wp_parse_args( $saved, ccwp_get_default_options() );
}

/**
 * Devuelve el SVG minimalista del plugin listo para incrustar o codificar.
 *
 * @param string $stroke_color Color hexadecimal del trazo del SVG.
 * @return string
 */
function ccwp_get_icon_svg( $stroke_color = '#a7aaad' ) {
	$safe_color = sanitize_hex_color( $stroke_color );
	if ( empty( $safe_color ) ) {
		$safe_color = '#a7aaad';
	}

	return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="' . esc_attr( $safe_color ) . '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
		. '<rect x="9" y="9" width="13" height="13" rx="2.5" ry="2.5"/>'
		. '<path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>'
		. '<path d="m13.5 15.5 1.75 1.75L18.5 14"/>'
		. '</svg>';
}

/**
 * Devuelve el ícono SVG del plugin en formato data URI base64 (dashicon personalizado).
 *
 * @param string $stroke_color Color hexadecimal del trazo.
 * @return string
 */
function ccwp_get_icon_data_uri( $stroke_color = '#a7aaad' ) {
	$svg = ccwp_get_icon_svg( $stroke_color );
	// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	return 'data:image/svg+xml;base64,' . base64_encode( $svg );
}

/**
 * Carga de clases modulares del plugin.
 */
require_once CCWP_PLUGIN_DIR . 'includes/class-ccwp-settings.php';
require_once CCWP_PLUGIN_DIR . 'includes/class-ccwp-frontend.php';
require_once CCWP_PLUGIN_DIR . 'includes/class-ccwp-updater.php';

/**
 * Inicializa el plugin cuando WordPress carga todos los plugins.
 *
 * @return void
 */
function ccwp_init_plugin() {
	load_plugin_textdomain(
		'copyclickwp',
		false,
		dirname( CCWP_PLUGIN_BASENAME ) . '/languages'
	);

	if ( is_admin() ) {
		new CopyClickWP_Settings();
		new CopyClickWP_Updater();
	} else {
		new CopyClickWP_Frontend();
	}
}
add_action( 'plugins_loaded', 'ccwp_init_plugin' );

/**
 * Hook de activación: guarda opciones por defecto si no existen.
 *
 * @return void
 */
function ccwp_activate() {
	if ( false === get_option( CCWP_OPTION_KEY, false ) ) {
		add_option( CCWP_OPTION_KEY, ccwp_get_default_options() );
	}
}
register_activation_hook( CCWP_PLUGIN_FILE, 'ccwp_activate' );

/**
 * Hook de desactivación: limpia transients temporales de actualización.
 *
 * @return void
 */
function ccwp_deactivate() {
	delete_transient( CopyClickWP_Updater::TRANSIENT_KEY );
}
register_deactivation_hook( CCWP_PLUGIN_FILE, 'ccwp_deactivate' );
