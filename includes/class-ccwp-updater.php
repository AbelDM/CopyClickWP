<?php
/**
 * Sistema nativo de búsqueda de actualizaciones para CopyClickWP.
 *
 * Reemplaza la URL en la constante CCWP_UPDATE_URL por la URL Raw de tu archivo
 * update.json alojado en GitHub o en tu servidor propio.
 *
 * @package CopyClickWP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * URL remota del manifiesto JSON de actualizaciones (GitHub Raw o servidor propio).
 * Reemplaza "TU-USUARIO" por tu usuario u organización de GitHub.
 */
if ( ! defined( 'CCWP_UPDATE_URL' ) ) {
	define( 'CCWP_UPDATE_URL', 'https://raw.githubusercontent.com/AbelDM/wp-plugins-updates/main/copyclickwp/info.json' );
}

/**
 * Clase verificadora de actualizaciones integrada con la API nativa de WordPress.
 */
class CopyClickWP_Updater {

	/**
	 * Clave del transient donde se almacena la respuesta remota.
	 *
	 * @var string
	 */
	const TRANSIENT_KEY = 'ccwp_update_data';

	/**
	 * Duración de la caché de comprobación (12 horas).
	 *
	 * @var int
	 */
	const CACHE_TTL = 43200;

	/**
	 * Slug del plugin.
	 *
	 * @var string
	 */
	private $plugin_slug = 'copyclickwp';

	/**
	 * Constructor. Registra los hooks de actualización y el enlace manual.
	 */
	public function __construct() {
		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'check_for_update' ) );
		add_filter( 'plugins_api', array( $this, 'plugin_info' ), 20, 3 );
		add_action( 'upgrader_process_complete', array( $this, 'purge_cache_after_upgrade' ), 10, 2 );
		add_filter( 'plugin_action_links_' . CCWP_PLUGIN_BASENAME, array( $this, 'add_check_update_link' ) );
		add_action( 'admin_init', array( $this, 'handle_manual_update_check' ) );
		add_action( 'admin_notices', array( $this, 'render_update_check_notice' ) );
	}

	/**
	 * Obtiene y valida los metadatos remotos desde CCWP_UPDATE_URL.
	 *
	 * @param bool $force_refresh Si es true, omite la caché y consulta de inmediato.
	 * @return object|false Objeto con los datos remotos o false si ocurre un error.
	 */
	public function get_remote_data( $force_refresh = false ) {
		if ( ! $force_refresh ) {
			$cached = get_transient( self::TRANSIENT_KEY );
			if ( false !== $cached ) {
				return 'error' === $cached ? false : $cached;
			}
		}

		$response = wp_remote_get(
			esc_url_raw( CCWP_UPDATE_URL ),
			array(
				'timeout' => 10,
				'headers' => array(
					'Accept' => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			set_transient( self::TRANSIENT_KEY, 'error', HOUR_IN_SECONDS );
			return false;
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$body        = wp_remote_retrieve_body( $response );

		if ( 200 !== $status_code || empty( $body ) ) {
			set_transient( self::TRANSIENT_KEY, 'error', HOUR_IN_SECONDS );
			return false;
		}

		$data = json_decode( $body );

		if ( ! is_object( $data ) || empty( $data->version ) || empty( $data->download_url ) ) {
			set_transient( self::TRANSIENT_KEY, 'error', HOUR_IN_SECONDS );
			return false;
		}

		set_transient( self::TRANSIENT_KEY, $data, self::CACHE_TTL );

		return $data;
	}

	/**
	 * Inyecta la actualización disponible en el transient nativo de WordPress.
	 *
	 * @param object $transient Transient update_plugins de WordPress.
	 * @return object
	 */
	public function check_for_update( $transient ) {
		if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
			return $transient;
		}

		$remote = $this->get_remote_data( false );
		if ( ! $remote ) {
			return $transient;
		}

		$plugin_data = (object) array(
			'id'            => CCWP_PLUGIN_BASENAME,
			'slug'          => $this->plugin_slug,
			'plugin'        => CCWP_PLUGIN_BASENAME,
			'new_version'   => sanitize_text_field( (string) $remote->version ),
			'url'           => ! empty( $remote->homepage ) ? esc_url_raw( (string) $remote->homepage ) : '',
			'package'       => esc_url_raw( (string) $remote->download_url ),
			'tested'        => ! empty( $remote->tested ) ? sanitize_text_field( (string) $remote->tested ) : '',
			'requires'      => ! empty( $remote->requires ) ? sanitize_text_field( (string) $remote->requires ) : '5.8',
			'requires_php'  => ! empty( $remote->requires_php ) ? sanitize_text_field( (string) $remote->requires_php ) : '7.4',
			'icons'         => $this->get_plugin_icons( $remote ),
		);

		if ( version_compare( CCWP_VERSION, (string) $remote->version, '<' ) ) {
			$transient->response[ CCWP_PLUGIN_BASENAME ] = $plugin_data;
			unset( $transient->no_update[ CCWP_PLUGIN_BASENAME ] );
		} else {
			$transient->no_update[ CCWP_PLUGIN_BASENAME ] = $plugin_data;
			unset( $transient->response[ CCWP_PLUGIN_BASENAME ] );
		}

		return $transient;
	}

	/**
	 * Proporciona los datos para el modal "Ver detalles" en el gestor de plugins.
	 *
	 * @param false|object|array $result Resultado previo del filtro.
	 * @param string             $action Acción solicitada a plugins_api.
	 * @param object             $args   Argumentos de la solicitud.
	 * @return false|object|array
	 */
	public function plugin_info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action ) {
			return $result;
		}

		if ( empty( $args->slug ) || $this->plugin_slug !== $args->slug ) {
			return $result;
		}

		$remote = $this->get_remote_data( false );
		if ( ! $remote ) {
			return $result;
		}

		$sections = array();
		if ( ! empty( $remote->sections ) && is_object( $remote->sections ) ) {
			foreach ( array( 'description', 'installation', 'changelog' ) as $section_key ) {
				if ( ! empty( $remote->sections->$section_key ) ) {
					$sections[ $section_key ] = wp_kses_post( (string) $remote->sections->$section_key );
				}
			}
		}

		$info                = new stdClass();
		$info->name          = ! empty( $remote->name ) ? sanitize_text_field( (string) $remote->name ) : 'CopyClickWP';
		$info->slug          = $this->plugin_slug;
		$info->version       = sanitize_text_field( (string) $remote->version );
		$info->author        = ! empty( $remote->author ) ? wp_kses_post( (string) $remote->author ) : 'Abel Daza';
		$info->homepage      = ! empty( $remote->homepage ) ? esc_url_raw( (string) $remote->homepage ) : '';
		$info->requires      = ! empty( $remote->requires ) ? sanitize_text_field( (string) $remote->requires ) : '5.8';
		$info->tested        = ! empty( $remote->tested ) ? sanitize_text_field( (string) $remote->tested ) : '';
		$info->requires_php  = ! empty( $remote->requires_php ) ? sanitize_text_field( (string) $remote->requires_php ) : '7.4';
		$info->last_updated  = ! empty( $remote->last_updated ) ? sanitize_text_field( (string) $remote->last_updated ) : '';
		$info->download_link = esc_url_raw( (string) $remote->download_url );
		$info->sections      = $sections;
		$info->icons         = $this->get_plugin_icons( $remote );

		if ( ! empty( $remote->banners ) && is_object( $remote->banners ) ) {
			$banners = array();
			if ( ! empty( $remote->banners->low ) ) {
				$banners['low'] = esc_url_raw( (string) $remote->banners->low );
			}
			if ( ! empty( $remote->banners->high ) ) {
				$banners['high'] = esc_url_raw( (string) $remote->banners->high );
			}
			if ( ! empty( $banners ) ) {
				$info->banners = $banners;
			}
		}

		return $info;
	}

	/**
	 * Devuelve los íconos del plugin para el modal y la pantalla de actualizaciones.
	 *
	 * @param object $remote Datos remotos del manifiesto.
	 * @return array<string, string>
	 */
	private function get_plugin_icons( $remote ) {
		$local_icon = CCWP_PLUGIN_URL . 'assets/images/icon.svg';
		$icons      = array(
			'svg'     => $local_icon,
			'1x'      => $local_icon,
			'2x'      => $local_icon,
			'default' => $local_icon,
		);

		if ( ! empty( $remote->icons ) && is_object( $remote->icons ) ) {
			foreach ( array( 'svg', '1x', '2x', 'default' ) as $size ) {
				if ( ! empty( $remote->icons->$size ) ) {
					$icons[ $size ] = esc_url_raw( (string) $remote->icons->$size );
				}
			}
		}

		return $icons;
	}

	/**
	 * Añade el enlace "Buscar actualizaciones" en la tabla de plugins.
	 *
	 * @param array<int, string> $links Enlaces existentes.
	 * @return array<int, string>
	 */
	public function add_check_update_link( $links ) {
		if ( ! current_user_can( 'update_plugins' ) ) {
			return $links;
		}

		$check_url = wp_nonce_url(
			add_query_arg( 'ccwp_check_update', '1', admin_url( 'plugins.php' ) ),
			'ccwp_check_update_nonce'
		);

		$links[] = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( $check_url ),
			esc_html__( 'Buscar actualizaciones', 'copyclickwp' )
		);

		return $links;
	}

	/**
	 * Procesa la comprobación manual de actualizaciones desde la tabla de plugins.
	 *
	 * @return void
	 */
	public function handle_manual_update_check() {
		if ( ! isset( $_GET['ccwp_check_update'] ) || '1' !== sanitize_text_field( wp_unslash( $_GET['ccwp_check_update'] ) ) ) {
			return;
		}

		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die(
				esc_html__( 'No tienes permisos suficientes para buscar actualizaciones.', 'copyclickwp' ),
				esc_html__( 'Acceso denegado', 'copyclickwp' ),
				array( 'response' => 403 )
			);
		}

		check_admin_referer( 'ccwp_check_update_nonce' );

		delete_transient( self::TRANSIENT_KEY );
		delete_site_transient( 'update_plugins' );

		$remote = $this->get_remote_data( true );

		// Fuerza a WordPress a recalcular los plugins con actualización disponible.
		wp_update_plugins();

		$args = array();
		if ( ! $remote ) {
			$args['ccwp_update_status'] = 'error';
		} elseif ( version_compare( CCWP_VERSION, (string) $remote->version, '<' ) ) {
			$args['ccwp_update_status'] = 'available';
			$args['ccwp_new_ver']       = sanitize_text_field( (string) $remote->version );
		} else {
			$args['ccwp_update_status'] = 'uptodate';
		}

		wp_safe_redirect( add_query_arg( $args, admin_url( 'plugins.php' ) ) );
		exit;
	}

	/**
	 * Muestra el aviso administrativo con el resultado de la búsqueda manual.
	 *
	 * @return void
	 */
	public function render_update_check_notice() {
		if ( ! current_user_can( 'update_plugins' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['ccwp_update_status'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status = sanitize_key( wp_unslash( $_GET['ccwp_update_status'] ) );

		if ( 'available' === $status ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$new_ver = isset( $_GET['ccwp_new_ver'] ) ? sanitize_text_field( wp_unslash( $_GET['ccwp_new_ver'] ) ) : '';
			$message = sprintf(
				/* translators: %s: nueva versión disponible */
				__( '¡Hay una nueva versión disponible de CopyClickWP (v%s)! Puedes actualizarla desde esta lista.', 'copyclickwp' ),
				$new_ver
			);
			$notice_class = 'notice-info';
		} elseif ( 'uptodate' === $status ) {
			$message = sprintf(
				/* translators: %s: versión actual instalada */
				__( 'CopyClickWP está actualizado. Tienes instalada la última versión (v%s).', 'copyclickwp' ),
				CCWP_VERSION
			);
			$notice_class = 'notice-success';
		} elseif ( 'error' === $status ) {
			$message      = __( 'No se pudo conectar con el servidor de actualizaciones de CopyClickWP. Verifica la URL configurada en CCWP_UPDATE_URL.', 'copyclickwp' );
			$notice_class = 'notice-warning';
		} else {
			return;
		}

		printf(
			'<div class="notice %1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $notice_class ),
			esc_html( $message )
		);
	}

	/**
	 * Limpia la caché del verificador cuando el plugin termina de actualizarse.
	 *
	 * @param WP_Upgrader          $upgrader Instancia del actualizador.
	 * @param array<string, mixed> $options  Información de la actualización.
	 * @return void
	 */
	public function purge_cache_after_upgrade( $upgrader, $options ) {
		if (
			isset( $options['action'], $options['type'] ) &&
			'update' === $options['action'] &&
			'plugin' === $options['type']
		) {
			delete_transient( self::TRANSIENT_KEY );
		}
	}
}
