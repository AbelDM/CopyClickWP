<?php
/**
 * Panel de ajustes y vista previa en vivo de CopyClickWP.
 *
 * @package CopyClickWP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase encargada de gestionar los ajustes del plugin en el administrador.
 */
class CopyClickWP_Settings {

	/**
	 * Slug de la página de opciones.
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'copyclickwp';

	/**
	 * Grupo de opciones para la Settings API.
	 *
	 * @var string
	 */
	const OPTION_GROUP = 'ccwp_settings_group';

	/**
	 * Constructor. Registra los hooks de administración.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_head', array( $this, 'render_menu_icon_styles' ) );
		add_action( 'admin_post_ccwp_reset_settings', array( $this, 'handle_reset_settings' ) );
		add_filter( 'plugin_action_links_' . CCWP_PLUGIN_BASENAME, array( $this, 'add_settings_action_link' ) );
	}

	/**
	 * Registra la página bajo Ajustes > CopyClickWP.
	 *
	 * @return void
	 */
	public function register_settings_page() {
		add_options_page(
			__( 'CopyClickWP — Ajustes', 'copyclickwp' ),
			__( 'CopyClickWP', 'copyclickwp' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Agrega un dashicon SVG personalizado en base64 al enlace del submenú en el admin.
	 *
	 * @return void
	 */
	public function render_menu_icon_styles() {
		$icon_uri = ccwp_get_icon_data_uri( '#a7aaad' );
		?>
		<style id="ccwp-admin-menu-icon">
			#adminmenu a[href="options-general.php?page=copyclickwp"] {
				display: flex;
				align-items: center;
				gap: 6px;
			}
			#adminmenu a[href="options-general.php?page=copyclickwp"]::before {
				content: "";
				display: inline-block;
				width: 15px;
				height: 15px;
				flex-shrink: 0;
				background-image: url("<?php echo esc_attr( $icon_uri ); ?>");
				background-repeat: no-repeat;
				background-position: center;
				background-size: contain;
				opacity: 0.85;
			}
			#adminmenu a[href="options-general.php?page=copyclickwp"]:hover::before,
			#adminmenu li.current a[href="options-general.php?page=copyclickwp"]::before {
				opacity: 1;
			}
		</style>
		<?php
	}

	/**
	 * Añade enlace directo a Ajustes en la tabla de plugins.
	 *
	 * @param array<int, string> $links Enlaces existentes.
	 * @return array<int, string>
	 */
	public function add_settings_action_link( $links ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $links;
		}

		$settings_url  = admin_url( 'options-general.php?page=' . self::PAGE_SLUG );
		$settings_link = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( $settings_url ),
			esc_html__( 'Ajustes', 'copyclickwp' )
		);

		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Registra la opción y su función de sanitización en WordPress.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			self::OPTION_GROUP,
			CCWP_OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_options' ),
				'default'           => ccwp_get_default_options(),
			)
		);
	}

	/**
	 * Sanitiza y valida estrictamente todas las opciones antes de guardar.
	 *
	 * @param mixed $input Datos enviados desde el formulario.
	 * @return array<string, mixed>
	 */
	public function sanitize_options( $input ) {
		$defaults = ccwp_get_default_options();

		if ( ! is_array( $input ) ) {
			return $defaults;
		}

		$clean = array();

		// Selector CSS objetivo (limpia caracteres potencialmente peligrosos).
		$raw_selector = isset( $input['selector'] ) ? sanitize_text_field( wp_unslash( $input['selector'] ) ) : '';
		$raw_selector = preg_replace( '/[<>{};"\'\\\\]/', '', $raw_selector );
		$raw_selector = trim( (string) $raw_selector );
		$clean['selector'] = '' !== $raw_selector ? $raw_selector : $defaults['selector'];

		// Modo para bloques <pre> (lista blanca estricta).
		$allowed_modes     = array( 'always', 'hover', 'click' );
		$raw_mode          = isset( $input['pre_mode'] ) ? sanitize_key( wp_unslash( $input['pre_mode'] ) ) : '';
		$clean['pre_mode'] = in_array( $raw_mode, $allowed_modes, true ) ? $raw_mode : $defaults['pre_mode'];

		// Casillas booleanas.
		$boolean_fields = array(
			'enable_inline',
			'show_language_badge',
			'strip_line_numbers',
			'strip_prompts',
			'force_global_load',
		);

		foreach ( $boolean_fields as $field ) {
			$clean[ $field ] = ! empty( $input[ $field ] ) ? 1 : 0;
		}

		// Textos personalizables con longitud máxima acotada.
		$button_text = isset( $input['button_text'] ) ? sanitize_text_field( wp_unslash( $input['button_text'] ) ) : '';
		$button_text = function_exists( 'mb_substr' ) ? mb_substr( $button_text, 0, 40 ) : substr( $button_text, 0, 40 );
		$clean['button_text'] = '' !== trim( $button_text ) ? trim( $button_text ) : $defaults['button_text'];

		$copied_text = isset( $input['copied_text'] ) ? sanitize_text_field( wp_unslash( $input['copied_text'] ) ) : '';
		$copied_text = function_exists( 'mb_substr' ) ? mb_substr( $copied_text, 0, 40 ) : substr( $copied_text, 0, 40 );
		$clean['copied_text'] = '' !== trim( $copied_text ) ? trim( $copied_text ) : $defaults['copied_text'];

		if ( isset( $input['hover_tooltip_text'] ) ) {
			$hover_tooltip = sanitize_text_field( wp_unslash( $input['hover_tooltip_text'] ) );
			$hover_tooltip = function_exists( 'mb_substr' ) ? mb_substr( $hover_tooltip, 0, 80 ) : substr( $hover_tooltip, 0, 80 );
			$clean['hover_tooltip_text'] = trim( $hover_tooltip );
		} else {
			$clean['hover_tooltip_text'] = $defaults['hover_tooltip_text'];
		}

		// Tema visual (lista blanca estricta).
		$allowed_themes = array( 'light', 'dark', 'custom' );
		$raw_theme      = isset( $input['theme'] ) ? sanitize_key( wp_unslash( $input['theme'] ) ) : '';
		$clean['theme'] = in_array( $raw_theme, $allowed_themes, true ) ? $raw_theme : $defaults['theme'];

		// Colores personalizados validados en formato hexadecimal.
		$color_fields = array( 'custom_bg', 'custom_text', 'custom_accent' );
		foreach ( $color_fields as $color_field ) {
			$raw_color             = isset( $input[ $color_field ] ) ? sanitize_hex_color( wp_unslash( $input[ $color_field ] ) ) : '';
			$clean[ $color_field ] = ! empty( $raw_color ) ? $raw_color : $defaults[ $color_field ];
		}

		return $clean;
	}

	/**
	 * Procesa la restauración de los valores por defecto con verificación de nonce y permisos.
	 *
	 * @return void
	 */
	public function handle_reset_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die(
				esc_html__( 'No tienes permisos suficientes para realizar esta acción.', 'copyclickwp' ),
				esc_html__( 'Acceso denegado', 'copyclickwp' ),
				array( 'response' => 403 )
			);
		}

		check_admin_referer( 'ccwp_reset_settings_action', 'ccwp_reset_nonce' );

		update_option( CCWP_OPTION_KEY, ccwp_get_default_options() );

		$redirect_url = add_query_arg(
			array(
				'page'       => self::PAGE_SLUG,
				'ccwp_reset' => '1',
			),
			admin_url( 'options-general.php' )
		);

		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Encola los assets de administración únicamente en la página de ajustes del plugin.
	 *
	 * @param string $hook_suffix Sufijo de la pantalla actual del admin.
	 * @return void
	 */
	public function enqueue_admin_assets( $hook_suffix ) {
		if ( 'settings_page_' . self::PAGE_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'ccwp-frontend-preview',
			CCWP_PLUGIN_URL . 'assets/css/copyclickwp.css',
			array(),
			CCWP_VERSION
		);

		wp_enqueue_style(
			'ccwp-admin',
			CCWP_PLUGIN_URL . 'assets/css/admin.css',
			array( 'ccwp-frontend-preview' ),
			CCWP_VERSION
		);

		wp_enqueue_script(
			'ccwp-admin',
			CCWP_PLUGIN_URL . 'assets/js/admin.js',
			array(),
			CCWP_VERSION,
			true
		);

		wp_localize_script(
			'ccwp-admin',
			'ccwpAdminL10n',
			array(
				'confirmReset' => __( '¿Seguro que deseas restaurar todos los ajustes de CopyClickWP a sus valores por defecto?', 'copyclickwp' ),
				'copyAria'     => __( 'Copiar código al portapapeles', 'copyclickwp' ),
			)
		);
	}

	/**
	 * Renderiza la página de ajustes con vista previa en vivo.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$options  = ccwp_get_options();
		$icon_uri = ccwp_get_icon_data_uri( '#ffffff' );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$was_reset = isset( $_GET['ccwp_reset'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['ccwp_reset'] ) );
		?>
		<div class="wrap ccwp-admin-wrap">
			<div class="ccwp-admin-header">
				<div class="ccwp-admin-brand">
					<span class="ccwp-admin-logo" aria-hidden="true">
						<img src="<?php echo esc_attr( $icon_uri ); ?>" alt="" width="24" height="24" />
					</span>
					<div>
						<h1><?php esc_html_e( 'CopyClickWP', 'copyclickwp' ); ?></h1>
						<p class="ccwp-admin-subtitle">
							<?php esc_html_e( 'Copia de código profesional, accesible y ultraligera para WordPress.', 'copyclickwp' ); ?>
						</p>
					</div>
				</div>
				<span class="ccwp-version-pill">
					<?php
					/* translators: %s: versión actual del plugin */
					echo esc_html( sprintf( __( 'v%s', 'copyclickwp' ), CCWP_VERSION ) );
					?>
				</span>
			</div>

			<?php if ( $was_reset ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Los ajustes de CopyClickWP se han restaurado a sus valores por defecto.', 'copyclickwp' ); ?></p>
				</div>
			<?php endif; ?>

			<div class="ccwp-admin-grid">
				<div class="ccwp-admin-main">
					<form method="post" action="options.php" id="ccwp-settings-form">
						<?php settings_fields( self::OPTION_GROUP ); ?>

						<!-- Tarjeta 1: Selector y Comportamiento -->
						<div class="ccwp-card">
							<h2 class="ccwp-card-title"><?php esc_html_e( 'Selector y comportamiento', 'copyclickwp' ); ?></h2>

							<div class="ccwp-field">
								<label for="ccwp_selector" class="ccwp-label">
									<?php esc_html_e( 'Selector CSS objetivo', 'copyclickwp' ); ?>
								</label>
								<input
									type="text"
									id="ccwp_selector"
									name="<?php echo esc_attr( CCWP_OPTION_KEY ); ?>[selector]"
									value="<?php echo esc_attr( $options['selector'] ); ?>"
									class="regular-text code"
									placeholder="pre, code"
								/>
								<p class="description">
									<?php esc_html_e( 'Por defecto: pre, code. Los bloques con la clase .no-copy se excluyen automáticamente.', 'copyclickwp' ); ?>
								</p>
							</div>

							<div class="ccwp-field">
								<label for="ccwp_pre_mode" class="ccwp-label">
									<?php esc_html_e( 'Modo para bloques <pre>', 'copyclickwp' ); ?>
								</label>
								<select
									id="ccwp_pre_mode"
									name="<?php echo esc_attr( CCWP_OPTION_KEY ); ?>[pre_mode]"
									class="ccwp-select"
								>
									<option value="always" <?php selected( $options['pre_mode'], 'always' ); ?>>
										<?php esc_html_e( 'Botón flotante siempre visible', 'copyclickwp' ); ?>
									</option>
									<option value="hover" <?php selected( $options['pre_mode'], 'hover' ); ?>>
										<?php esc_html_e( 'Botón flotante al pasar el cursor (hover)', 'copyclickwp' ); ?>
									</option>
									<option value="click" <?php selected( $options['pre_mode'], 'click' ); ?>>
										<?php esc_html_e( 'Clic directo sobre todo el bloque', 'copyclickwp' ); ?>
									</option>
								</select>
							</div>

							<div class="ccwp-toggle-list">
								<label class="ccwp-toggle" for="ccwp_enable_inline">
									<input
										type="checkbox"
										id="ccwp_enable_inline"
										name="<?php echo esc_attr( CCWP_OPTION_KEY ); ?>[enable_inline]"
										value="1"
										<?php checked( 1, (int) $options['enable_inline'] ); ?>
									/>
									<span>
										<strong><?php esc_html_e( 'Activar copia en <code> en línea', 'copyclickwp' ); ?></strong>
										<small><?php esc_html_e( 'Permite hacer clic directo en etiquetas <code> dentro de párrafos con un tooltip discreto.', 'copyclickwp' ); ?></small>
									</span>
								</label>

								<label class="ccwp-toggle" for="ccwp_show_language_badge">
									<input
										type="checkbox"
										id="ccwp_show_language_badge"
										name="<?php echo esc_attr( CCWP_OPTION_KEY ); ?>[show_language_badge]"
										value="1"
										<?php checked( 1, (int) $options['show_language_badge'] ); ?>
									/>
									<span>
										<strong><?php esc_html_e( 'Mostrar badge de lenguaje', 'copyclickwp' ); ?></strong>
										<small><?php esc_html_e( 'Detecta clases como language-php, language-js o language-css y muestra una etiqueta discreta (PHP, JS, CSS).', 'copyclickwp' ); ?></small>
									</span>
								</label>
							</div>
						</div>

						<!-- Tarjeta 2: Limpieza Inteligente y WPO -->
						<div class="ccwp-card">
							<h2 class="ccwp-card-title"><?php esc_html_e( 'Limpieza inteligente y rendimiento (WPO)', 'copyclickwp' ); ?></h2>

							<div class="ccwp-toggle-list">
								<label class="ccwp-toggle" for="ccwp_strip_line_numbers">
									<input
										type="checkbox"
										id="ccwp_strip_line_numbers"
										name="<?php echo esc_attr( CCWP_OPTION_KEY ); ?>[strip_line_numbers]"
										value="1"
										<?php checked( 1, (int) $options['strip_line_numbers'] ); ?>
									/>
									<span>
										<strong><?php esc_html_e( 'Ignorar números de línea al copiar', 'copyclickwp' ); ?></strong>
										<small><?php esc_html_e( 'Omite numeración generada por Prism, Highlight.js y otros resaltadores de sintaxis.', 'copyclickwp' ); ?></small>
									</span>
								</label>

								<label class="ccwp-toggle" for="ccwp_strip_prompts">
									<input
										type="checkbox"
										id="ccwp_strip_prompts"
										name="<?php echo esc_attr( CCWP_OPTION_KEY ); ?>[strip_prompts]"
										value="1"
										<?php checked( 1, (int) $options['strip_prompts'] ); ?>
									/>
									<span>
										<strong><?php esc_html_e( 'Limpiar símbolos de prompt de terminal ($ y >)', 'copyclickwp' ); ?></strong>
										<small><?php esc_html_e( 'Elimina prefijos "$ " o "> " al inicio de cada línea copiada para pegar comandos directamente.', 'copyclickwp' ); ?></small>
									</span>
								</label>

								<label class="ccwp-toggle" for="ccwp_force_global_load">
									<input
										type="checkbox"
										id="ccwp_force_global_load"
										name="<?php echo esc_attr( CCWP_OPTION_KEY ); ?>[force_global_load]"
										value="1"
										<?php checked( 1, (int) $options['force_global_load'] ); ?>
									/>
									<span>
										<strong><?php esc_html_e( 'Forzar carga global de CSS y JS', 'copyclickwp' ); ?></strong>
										<small><?php esc_html_e( 'Por defecto los archivos solo se cargan si la página contiene bloques <pre> o <code>. Actívalo si usas código en widgets, footer o carga AJAX.', 'copyclickwp' ); ?></small>
									</span>
								</label>
							</div>
						</div>

						<!-- Tarjeta 3: Textos y Estilo Visual -->
						<div class="ccwp-card">
							<h2 class="ccwp-card-title"><?php esc_html_e( 'Textos y estilo visual', 'copyclickwp' ); ?></h2>

							<div class="ccwp-field-row">
								<div class="ccwp-field">
									<label for="ccwp_button_text" class="ccwp-label">
										<?php esc_html_e( 'Texto del botón', 'copyclickwp' ); ?>
									</label>
									<input
										type="text"
										id="ccwp_button_text"
										name="<?php echo esc_attr( CCWP_OPTION_KEY ); ?>[button_text]"
										value="<?php echo esc_attr( $options['button_text'] ); ?>"
										maxlength="40"
										class="regular-text"
									/>
								</div>

								<div class="ccwp-field">
									<label for="ccwp_copied_text" class="ccwp-label">
										<?php esc_html_e( 'Mensaje al copiar', 'copyclickwp' ); ?>
									</label>
									<input
										type="text"
										id="ccwp_copied_text"
										name="<?php echo esc_attr( CCWP_OPTION_KEY ); ?>[copied_text]"
										value="<?php echo esc_attr( $options['copied_text'] ); ?>"
										maxlength="40"
										class="regular-text"
									/>
								</div>
							</div>

							<div class="ccwp-field">
								<label for="ccwp_hover_tooltip_text" class="ccwp-label">
									<?php esc_html_e( 'Tooltip al pasar el cursor', 'copyclickwp' ); ?>
								</label>
								<input
									type="text"
									id="ccwp_hover_tooltip_text"
									name="<?php echo esc_attr( CCWP_OPTION_KEY ); ?>[hover_tooltip_text]"
									value="<?php echo esc_attr( $options['hover_tooltip_text'] ); ?>"
									maxlength="80"
									class="regular-text"
									placeholder="<?php esc_attr_e( 'Este texto se puede copiar', 'copyclickwp' ); ?>"
								/>
								<p class="description">
									<?php esc_html_e( 'Se muestra al pasar el cursor sobre cualquier bloque o código copiable. Déjalo vacío para ocultarlo.', 'copyclickwp' ); ?>
								</p>
							</div>

							<div class="ccwp-field">
								<label for="ccwp_theme" class="ccwp-label">
									<?php esc_html_e( 'Tema visual', 'copyclickwp' ); ?>
								</label>
								<select
									id="ccwp_theme"
									name="<?php echo esc_attr( CCWP_OPTION_KEY ); ?>[theme]"
									class="ccwp-select"
								>
									<option value="light" <?php selected( $options['theme'], 'light' ); ?>>
										<?php esc_html_e( 'Claro (Minimalista)', 'copyclickwp' ); ?>
									</option>
									<option value="dark" <?php selected( $options['theme'], 'dark' ); ?>>
										<?php esc_html_e( 'Oscuro (GitHub Dark / VS Code)', 'copyclickwp' ); ?>
									</option>
									<option value="custom" <?php selected( $options['theme'], 'custom' ); ?>>
										<?php esc_html_e( 'Personalizado', 'copyclickwp' ); ?>
									</option>
								</select>
							</div>

							<div
								id="ccwp_custom_colors"
								class="ccwp-color-grid<?php echo 'custom' === $options['theme'] ? '' : ' is-hidden'; ?>"
							>
								<div class="ccwp-color-item">
									<label for="ccwp_custom_bg"><?php esc_html_e( 'Fondo del botón', 'copyclickwp' ); ?></label>
									<div class="ccwp-color-input-wrap">
										<input
											type="color"
											id="ccwp_custom_bg"
											name="<?php echo esc_attr( CCWP_OPTION_KEY ); ?>[custom_bg]"
											value="<?php echo esc_attr( $options['custom_bg'] ); ?>"
										/>
										<code class="ccwp-color-hex" data-for="ccwp_custom_bg"><?php echo esc_html( $options['custom_bg'] ); ?></code>
									</div>
								</div>

								<div class="ccwp-color-item">
									<label for="ccwp_custom_text"><?php esc_html_e( 'Color de texto', 'copyclickwp' ); ?></label>
									<div class="ccwp-color-input-wrap">
										<input
											type="color"
											id="ccwp_custom_text"
											name="<?php echo esc_attr( CCWP_OPTION_KEY ); ?>[custom_text]"
											value="<?php echo esc_attr( $options['custom_text'] ); ?>"
										/>
										<code class="ccwp-color-hex" data-for="ccwp_custom_text"><?php echo esc_html( $options['custom_text'] ); ?></code>
									</div>
								</div>

								<div class="ccwp-color-item">
									<label for="ccwp_custom_accent"><?php esc_html_e( 'Color de acento (Copiado)', 'copyclickwp' ); ?></label>
									<div class="ccwp-color-input-wrap">
										<input
											type="color"
											id="ccwp_custom_accent"
											name="<?php echo esc_attr( CCWP_OPTION_KEY ); ?>[custom_accent]"
											value="<?php echo esc_attr( $options['custom_accent'] ); ?>"
										/>
										<code class="ccwp-color-hex" data-for="ccwp_custom_accent"><?php echo esc_html( $options['custom_accent'] ); ?></code>
									</div>
								</div>
							</div>
						</div>

						<div class="ccwp-actions-bar">
							<?php submit_button( __( 'Guardar cambios', 'copyclickwp' ), 'primary large', 'submit', false ); ?>
						</div>
					</form>

					<!-- Formulario separado y protegido con nonce para restaurar valores por defecto -->
					<form
						method="post"
						action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
						id="ccwp-reset-form"
						class="ccwp-reset-box"
					>
						<input type="hidden" name="action" value="ccwp_reset_settings" />
						<?php wp_nonce_field( 'ccwp_reset_settings_action', 'ccwp_reset_nonce' ); ?>
						<div>
							<strong><?php esc_html_e( 'Restaurar configuración inicial', 'copyclickwp' ); ?></strong>
							<p class="description">
								<?php esc_html_e( 'Devuelve todos los selectores, textos y colores a los valores recomendados de fábrica.', 'copyclickwp' ); ?>
							</p>
						</div>
						<button type="submit" class="button button-secondary ccwp-reset-btn">
							<?php esc_html_e( 'Restaurar valores por defecto', 'copyclickwp' ); ?>
						</button>
					</form>
				</div>

				<!-- Columna derecha: Vista previa en vivo -->
				<aside class="ccwp-admin-sidebar" aria-label="<?php esc_attr_e( 'Vista previa en vivo', 'copyclickwp' ); ?>">
					<div class="ccwp-card ccwp-preview-card">
						<div class="ccwp-preview-header">
							<h2 class="ccwp-card-title"><?php esc_html_e( 'Vista previa en vivo', 'copyclickwp' ); ?></h2>
							<span class="ccwp-preview-hint"><?php esc_html_e( 'Interactiva', 'copyclickwp' ); ?></span>
						</div>
						<p class="description">
							<?php esc_html_e( 'Prueba el botón o haz clic en el código para ver cómo responderá en tu sitio antes de guardar.', 'copyclickwp' ); ?>
						</p>

						<div
							id="ccwp-live-preview-stage"
							class="ccwp-preview-stage ccwp-theme-<?php echo esc_attr( $options['theme'] ); ?>"
							data-mode="<?php echo esc_attr( $options['pre_mode'] ); ?>"
						>
							<div
								id="ccwp-preview-block"
								class="ccwp-block-wrap ccwp-mode-<?php echo esc_attr( $options['pre_mode'] ); ?> ccwp-theme-<?php echo esc_attr( $options['theme'] ); ?><?php echo ! empty( $options['show_language_badge'] ) ? ' ccwp-has-badge' : ''; ?>"
								data-ccwp-hover-tooltip="<?php echo esc_attr( $options['hover_tooltip_text'] ); ?>"
							>
								<span
									id="ccwp-preview-badge"
									class="ccwp-lang-badge<?php echo empty( $options['show_language_badge'] ) ? ' is-hidden' : ''; ?>"
									aria-hidden="true"
								>PHP</span>

								<button
									type="button"
									id="ccwp-preview-btn"
									class="ccwp-copy-btn"
									aria-label="<?php esc_attr_e( 'Copiar código de ejemplo', 'copyclickwp' ); ?>"
								>
									<span class="ccwp-icon-copy" aria-hidden="true">
										<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
									</span>
									<span class="ccwp-icon-check" aria-hidden="true">
										<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
									</span>
									<span id="ccwp-preview-btn-label" class="ccwp-btn-label"><?php echo esc_html( $options['button_text'] ); ?></span>
								</button>

								<pre class="ccwp-preview-pre"><code class="language-php">&lt;?php
// Ejemplo de bloque de código
function ccwp_saludo( $nombre ) {
    return sprintf( 'Hola, %s', esc_html( $nombre ) );
}</code></pre>
							</div>

							<div class="ccwp-preview-inline-box">
								<p class="ccwp-preview-inline-label"><?php esc_html_e( 'Ejemplo de <code> en línea:', 'copyclickwp' ); ?></p>
								<p class="ccwp-preview-paragraph">
									<?php esc_html_e( 'Ejecuta', 'copyclickwp' ); ?>
									<code
										id="ccwp-preview-inline-code"
										class="ccwp-inline-code ccwp-theme-<?php echo esc_attr( $options['theme'] ); ?><?php echo empty( $options['enable_inline'] ) ? ' is-disabled' : ''; ?>"
										tabindex="0"
										role="button"
										data-ccwp-tooltip="<?php echo esc_attr( $options['hover_tooltip_text'] ); ?>"
									>wp cache flush</code>
									<?php esc_html_e( 'en tu terminal para limpiar la caché.', 'copyclickwp' ); ?>
								</p>
							</div>
						</div>
					</div>
				</aside>
			</div>

			<footer class="ccwp-admin-footer">
				<p>
					<?php
					echo wp_kses(
						sprintf(
							/* translators: 1: nombre del autor, 2: enlace de soporte de WhatsApp, 3: teléfono de soporte */
							__( 'Desarrollado por <strong>%1$s</strong> &middot; Soporte técnico por WhatsApp: <a href="%2$s" target="_blank" rel="noopener noreferrer">%3$s</a>', 'copyclickwp' ),
							'Abel Daza',
							esc_url( CCWP_SUPPORT_WHATSAPP ),
							esc_html( CCWP_SUPPORT_PHONE )
						),
						array(
							'strong' => array(),
							'a'      => array(
								'href'   => array(),
								'target' => array(),
								'rel'    => array(),
							),
						)
					);
					?>
				</p>
			</footer>
		</div>
		<?php
	}
}
