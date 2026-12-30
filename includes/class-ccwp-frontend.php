<?php
/**
 * Carga condicional y configuración del frontend de CopyClickWP.
 *
 * @package CopyClickWP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase encargada de detectar bloques de código y encolar los assets de forma eficiente.
 */
class CopyClickWP_Frontend {

	/**
	 * Opciones actuales del plugin.
	 *
	 * @var array<string, mixed>
	 */
	private $options;

	/**
	 * Constructor. Registra el encolado condicional de assets.
	 */
	public function __construct() {
		$this->options = ccwp_get_options();
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_assets' ) );
	}

	/**
	 * Determina si la vista actual contiene bloques <pre> o <code> que requieran CopyClickWP.
	 *
	 * @return bool
	 */
	private function should_load_assets() {
		if ( ! empty( $this->options['force_global_load'] ) ) {
			return (bool) apply_filters( 'ccwp_should_load_assets', true );
		}

		$found = false;

		if ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof WP_Post ) {
				$found = $this->post_has_code( $post );
			}
		} else {
			global $wp_query;
			if ( isset( $wp_query->posts ) && is_array( $wp_query->posts ) ) {
				foreach ( $wp_query->posts as $post_item ) {
					if ( $post_item instanceof WP_Post && $this->post_has_code( $post_item ) ) {
						$found = true;
						break;
					}
				}
			}
		}

		/**
		 * Permite a temas o plugins forzar o desactivar la carga de assets de CopyClickWP.
		 *
		 * @param bool $found Si se detectó código en la vista actual.
		 */
		return (bool) apply_filters( 'ccwp_should_load_assets', $found );
	}

	/**
	 * Comprueba si un post contiene bloques de código en Gutenberg, Classic, WPBakery o Elementor.
	 *
	 * @param WP_Post $post Objeto del post a inspeccionar.
	 * @return bool
	 */
	private function post_has_code( WP_Post $post ) {
		$content = (string) $post->post_content;

		// Bloques nativos de Gutenberg.
		if ( function_exists( 'has_block' ) ) {
			if ( has_block( 'core/code', $post ) || has_block( 'core/preformatted', $post ) ) {
				return true;
			}
		}

		// HTML directo en Classic Editor, Gutenberg o WPBakery.
		if ( false !== stripos( $content, '<pre' ) || false !== stripos( $content, '<code' ) ) {
			return true;
		}

		// WPBakery raw HTML (contenido en base64 que puede incluir bloques de código).
		if ( false !== stripos( $content, '[vc_raw_html' ) ) {
			return true;
		}

		// Datos guardados por Elementor.
		$elementor_data = get_post_meta( $post->ID, '_elementor_data', true );
		if ( is_string( $elementor_data ) && '' !== $elementor_data ) {
			if (
				false !== stripos( $elementor_data, '<pre' ) ||
				false !== stripos( $elementor_data, '<code' ) ||
				false !== stripos( $elementor_data, 'code-highlight' )
			) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Encola CSS y JS del frontend únicamente cuando es necesario.
	 *
	 * @return void
	 */
	public function maybe_enqueue_assets() {
		if ( ! $this->should_load_assets() ) {
			return;
		}

		wp_enqueue_style(
			'ccwp-frontend',
			CCWP_PLUGIN_URL . 'assets/css/copyclickwp.css',
			array(),
			CCWP_VERSION
		);

		// Variables CSS dinámicas para el tema personalizado.
		if ( 'custom' === $this->options['theme'] ) {
			$bg     = sanitize_hex_color( $this->options['custom_bg'] );
			$text   = sanitize_hex_color( $this->options['custom_text'] );
			$accent = sanitize_hex_color( $this->options['custom_accent'] );

			$bg     = $bg ? $bg : '#1e293b';
			$text   = $text ? $text : '#f8fafc';
			$accent = $accent ? $accent : '#22c55e';

			$custom_css = sprintf(
				':root{--ccwp-custom-bg:%1$s;--ccwp-custom-text:%2$s;--ccwp-custom-accent:%3$s;}',
				$bg,
				$text,
				$accent
			);

			wp_add_inline_style( 'ccwp-frontend', $custom_css );
		}

		$script_args = array(
			'in_footer' => true,
			'strategy'  => 'defer',
		);

		wp_enqueue_script(
			'ccwp-frontend',
			CCWP_PLUGIN_URL . 'assets/js/copyclickwp.js',
			array(),
			CCWP_VERSION,
			$script_args
		);

		wp_localize_script(
			'ccwp-frontend',
			'ccwpConfig',
			array(
				'selector'          => (string) $this->options['selector'],
				'preMode'           => (string) $this->options['pre_mode'],
				'enableInline'      => ! empty( $this->options['enable_inline'] ),
				'showLanguageBadge' => ! empty( $this->options['show_language_badge'] ),
				'stripLineNumbers'  => ! empty( $this->options['strip_line_numbers'] ),
				'stripPrompts'      => ! empty( $this->options['strip_prompts'] ),
				'buttonText'        => (string) $this->options['button_text'],
				'copiedText'        => (string) $this->options['copied_text'],
				'hoverTooltipText'  => (string) $this->options['hover_tooltip_text'],
				'theme'             => (string) $this->options['theme'],
				'ariaCopy'          => __( 'Copiar código al portapapeles', 'copyclickwp' ),
				'ariaCopyInline'    => __( 'Haz clic para copiar este fragmento de código', 'copyclickwp' ),
				'ariaCopied'        => __( 'Código copiado al portapapeles', 'copyclickwp' ),
				'ariaError'         => __( 'No se pudo copiar el código', 'copyclickwp' ),
			)
		);
	}
}
