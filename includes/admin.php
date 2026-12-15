<?php
/**
 * Ajustes con vista previa en vivo (web y móvil).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_init', function () {
	register_setting( 'ktl', KTL_OPT, array( 'sanitize_callback' => 'ktl_sanitize' ) );
} );

function ktl_sanitize( $in ) {
	$d   = ktl_defaults();
	$out = array();
	foreach ( array( 'enabled', 'show_form', 'show_whatsapp', 'ask_email', 'ask_message', 'sound' ) as $k ) {
		$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
	}
	$out['whatsapp'] = preg_replace( '/\D+/', '', isset( $in['whatsapp'] ) ? $in['whatsapp'] : '' );
	foreach ( array( 'wa_message', 'brand', 'title', 'subtitle', 'bubble', 'bot_name', 'greeting' ) as $k ) {
		$out[ $k ] = sanitize_text_field( isset( $in[ $k ] ) ? $in[ $k ] : $d[ $k ] );
	}
	$out['bubble_delay'] = max( 0, min( 120, intval( isset( $in['bubble_delay'] ) ? $in['bubble_delay'] : 6 ) ) );
	$out['interests']    = sanitize_textarea_field( isset( $in['interests'] ) ? $in['interests'] : '' );
	$out['notify_email'] = implode( ',', array_filter( array_map( 'sanitize_email', explode( ',', isset( $in['notify_email'] ) ? $in['notify_email'] : '' ) ) ) );
	$out['webhook']      = esc_url_raw( isset( $in['webhook'] ) ? $in['webhook'] : '', array( 'https' ) );
	$out['privacy_url']  = esc_url_raw( isset( $in['privacy_url'] ) ? $in['privacy_url'] : '' );
	$out['position']     = ( isset( $in['position'] ) && 'left' === $in['position'] ) ? 'left' : 'right';
	$out['accent']       = sanitize_hex_color( isset( $in['accent'] ) ? $in['accent'] : '' ) ?: $d['accent'];
	$out['header']       = sanitize_hex_color( isset( $in['header'] ) ? $in['header'] : '' ) ?: $d['header'];
	$out['logo_id']      = absint( isset( $in['logo_id'] ) ? $in['logo_id'] : 0 );
	$out['fab_icon']     = ( isset( $in['fab_icon'] ) && 'logo' === $in['fab_icon'] ) ? 'logo' : 'bot';
	$out['hide_on']      = implode( ',', array_filter( array_map( 'absint', explode( ',', isset( $in['hide_on'] ) ? $in['hide_on'] : '' ) ) ) );
	return $out;
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( false === strpos( (string) $hook, 'ktl-settings' ) ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'kattuy-leads', KTL_URL . 'assets/kattuy-leads.css', array(), KTL_VERSION );
	wp_enqueue_style( 'kattuy-leads-admin', KTL_URL . 'assets/admin.css', array( 'kattuy-leads' ), KTL_VERSION );
	wp_enqueue_script( 'kattuy-leads', KTL_URL . 'assets/kattuy-leads.js', array(), KTL_VERSION, true );
	wp_enqueue_script( 'kattuy-leads-admin', KTL_URL . 'assets/admin.js', array( 'jquery', 'kattuy-leads' ), KTL_VERSION, true );
} );

function ktl_settings_page() {
	$o    = ktl_opt();
	$f    = function ( $k ) {
		return esc_attr( KTL_OPT . '[' . $k . ']' );
	};
	$logo = ktl_logo_url( $o );
	?>
	<div class="wrap ktl-admin">
		<h1>Kattuy Leads <span class="ktl-ver">v<?php echo esc_html( KTL_VERSION ); ?></span></h1>
		<p class="ktl-intro">Botón flotante con WhatsApp y formulario. Los leads quedan en <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=kattuy_lead' ) ); ?>">Kattuy Leads › Todos los leads</a>.</p>

		<div class="ktl-admin__grid">
			<form method="post" action="options.php" class="ktl-admin__form">
				<?php settings_fields( 'ktl' ); ?>

				<details class="ktl-box" open><summary>Marca y colores</summary>
					<div class="ktl-field"><label>Logo de la empresa</label>
						<div class="ktl-logo">
							<span class="ktl-logo__img"><img src="<?php echo esc_url( $logo ); ?>" alt="" <?php echo $logo ? '' : 'hidden'; ?>></span>
							<input type="hidden" name="<?php echo $f( 'logo_id' ); ?>" value="<?php echo esc_attr( $o['logo_id'] ); ?>" data-ktl-logo-id>
							<button type="button" class="button" data-ktl-logo-pick>Elegir logo</button>
							<button type="button" class="button-link" data-ktl-logo-clear <?php echo $logo ? '' : 'hidden'; ?>>Quitar</button>
						</div>
						<p class="description">Cuadrado o redondo, se muestra en la cabecera del panel. Sin logo se usa el bot de Kattuy.</p>
					</div>
					<div class="ktl-field"><label>Nombre de la empresa</label><input class="regular-text" name="<?php echo $f( 'brand' ); ?>" value="<?php echo esc_attr( $o['brand'] ); ?>" data-pv="brand"></div>
					<div class="ktl-row2">
						<div class="ktl-field"><label>Color principal</label><span class="ktl-color"><input type="color" name="<?php echo $f( 'accent' ); ?>" value="<?php echo esc_attr( $o['accent'] ); ?>" data-pv="accent"><code><?php echo esc_html( $o['accent'] ); ?></code></span><p class="description">Botón Enviar y detalles.</p></div>
						<div class="ktl-field"><label>Color de cabecera</label><span class="ktl-color"><input type="color" name="<?php echo $f( 'header' ); ?>" value="<?php echo esc_attr( $o['header'] ); ?>" data-pv="header"><code><?php echo esc_html( $o['header'] ); ?></code></span></div>
					</div>
					<div class="ktl-field"><label>Ícono del botón flotante</label>
						<label class="ktl-inline"><input type="radio" name="<?php echo $f( 'fab_icon' ); ?>" value="bot" <?php checked( 'bot', $o['fab_icon'] ); ?> data-pv="fab"> Bot de Kattuy</label>
						<label class="ktl-inline"><input type="radio" name="<?php echo $f( 'fab_icon' ); ?>" value="logo" <?php checked( 'logo', $o['fab_icon'] ); ?> data-pv="fab"> Logo de la empresa</label>
					</div>
				</details>

				<details class="ktl-box" open><summary>Conversación</summary>
					<div class="ktl-row2">
						<div class="ktl-field"><label>Nombre del asistente</label><input name="<?php echo $f( 'bot_name' ); ?>" value="<?php echo esc_attr( $o['bot_name'] ); ?>" data-pv="bot_name"><p class="description">"Hola, soy Kattuy, el asistente de…"</p></div>
						<div class="ktl-field"><label>Texto bajo el nombre</label><input name="<?php echo $f( 'subtitle' ); ?>" value="<?php echo esc_attr( $o['subtitle'] ); ?>" data-pv="subtitle"></div>
					</div>
					<div class="ktl-field"><label>Primera pregunta</label><textarea class="large-text ktl-grow" rows="1" name="<?php echo $f( 'greeting' ); ?>" data-pv="greeting"><?php echo esc_textarea( $o['greeting'] ); ?></textarea></div>
					<div class="ktl-field"><label>Respuestas rápidas a esa pregunta</label><textarea class="large-text" rows="4" name="<?php echo $f( 'interests' ); ?>" data-pv="interests"><?php echo esc_textarea( $o['interests'] ); ?></textarea><p class="description">Una por línea. El visitante también puede escribir con sus palabras.</p></div>
					<div class="ktl-field"><label>Globo de saludo (con el chat cerrado)</label><textarea class="large-text ktl-grow" rows="1" name="<?php echo $f( 'bubble' ); ?>" data-pv="bubble"><?php echo esc_textarea( $o['bubble'] ); ?></textarea>
						<p class="description">Aparece a los <input type="number" min="0" max="120" class="small-text" name="<?php echo $f( 'bubble_delay' ); ?>" value="<?php echo esc_attr( $o['bubble_delay'] ); ?>"> s (0 = nunca), una vez por visita.</p></div>
				</details>

				<details class="ktl-box" open><summary>WhatsApp y datos de contacto</summary>
					<div class="ktl-field">
						<label class="ktl-inline"><input type="checkbox" name="<?php echo $f( 'enabled' ); ?>" value="1" <?php checked( $o['enabled'] ); ?>> Mostrar el botón en el sitio</label>
						<label class="ktl-inline"><input type="checkbox" name="<?php echo $f( 'show_whatsapp' ); ?>" value="1" <?php checked( $o['show_whatsapp'] ); ?> data-pv="show_whatsapp"> Ofrecer seguir por WhatsApp</label>
						<label class="ktl-inline"><input type="checkbox" name="<?php echo $f( 'show_form' ); ?>" value="1" <?php checked( $o['show_form'] ); ?> data-pv="show_form"> Pedir datos de contacto en el chat</label>
					</div>
					<div class="ktl-row2">
						<div class="ktl-field"><label>Número de WhatsApp</label><input name="<?php echo $f( 'whatsapp' ); ?>" value="<?php echo esc_attr( $o['whatsapp'] ); ?>" placeholder="593978986111"><p class="description">Con código de país, sin + ni espacios.</p></div>
						</div>
					<div class="ktl-field"><label>Mensaje que llega a WhatsApp</label><textarea class="large-text ktl-grow" rows="2" name="<?php echo $f( 'wa_message' ); ?>"><?php echo esc_textarea( $o['wa_message'] ); ?></textarea><p class="description">Usa {sitio}, {pagina} o {nombre}.</p></div>
					<div class="ktl-field"><label>Además del teléfono, preguntar</label>
						<label class="ktl-inline"><input type="checkbox" name="<?php echo $f( 'ask_email' ); ?>" value="1" <?php checked( $o['ask_email'] ); ?> data-pv="ask_email"> Correo (opcional para el visitante)</label>
						<label class="ktl-inline"><input type="checkbox" name="<?php echo $f( 'ask_message' ); ?>" value="1" <?php checked( $o['ask_message'] ); ?> data-pv="ask_message"> "¿Algo más que quieras contarnos?"</label>
					</div>
					
				</details>

				<details class="ktl-box"><summary>Avisos, privacidad y más</summary>
					<div class="ktl-field"><label class="ktl-inline"><input type="checkbox" name="<?php echo $f( 'sound' ); ?>" value="1" <?php checked( ! empty( $o['sound'] ) ); ?> data-pv="sound"> Sonido de aviso cuando Kattuy escribe</label><p class="description">Suave, como un mensaje de chat. El navegador solo lo deja sonar después de que el visitante toca la página.</p></div>
					<div class="ktl-field"><label>Avisar por correo a</label><input class="regular-text" name="<?php echo $f( 'notify_email' ); ?>" value="<?php echo esc_attr( $o['notify_email'] ); ?>"><p class="description">Varios correos separados por coma.</p></div>
					<div class="ktl-field"><label>Webhook (opcional)</label><input class="large-text" name="<?php echo $f( 'webhook' ); ?>" value="<?php echo esc_attr( $o['webhook'] ); ?>" placeholder="https://..."><p class="description">Envía cada lead en JSON (por ejemplo, a Kattuy). Solo https.</p></div>
					<div class="ktl-field"><label>Página de privacidad</label><input class="large-text" name="<?php echo $f( 'privacy_url' ); ?>" value="<?php echo esc_attr( $o['privacy_url'] ); ?>" placeholder="https://"></div>
					<div class="ktl-row2">
						<div class="ktl-field"><label>Posición</label>
							<label class="ktl-inline"><input type="radio" name="<?php echo $f( 'position' ); ?>" value="right" <?php checked( 'right', $o['position'] ); ?> data-pv="position"> Derecha</label>
							<label class="ktl-inline"><input type="radio" name="<?php echo $f( 'position' ); ?>" value="left" <?php checked( 'left', $o['position'] ); ?> data-pv="position"> Izquierda</label></div>
						<div class="ktl-field"><label>Ocultar en páginas (IDs)</label><input name="<?php echo $f( 'hide_on' ); ?>" value="<?php echo esc_attr( $o['hide_on'] ); ?>" placeholder="12,345"></div>
					</div>
				</details>

				<?php submit_button( 'Guardar cambios' ); ?>
			</form>

			<aside class="ktl-admin__pv">
				<div class="ktl-pv__bar">
					<strong>Vista previa</strong>
					<span class="ktl-seg" role="group" aria-label="Dispositivo">
						<button type="button" class="is-on" data-ktl-dev="web">Web</button><button type="button" data-ktl-dev="mobile">Móvil</button>
					</span>
					<span class="ktl-seg" role="group" aria-label="Estado">
						<button type="button" class="is-on" data-ktl-state="open">Abierto</button><button type="button" data-ktl-state="closed">Cerrado</button>
					</span>
				</div>
				<div class="ktl-pv ktl-pv--web" data-ktl-pv>
					<div class="ktl-pv__site"><i></i><i></i><i></i><b></b><b></b><b></b></div>
					<?php ktl_render( $o, true ); ?>
				</div>
				<p class="description">Pruébalo aquí: responde como si fueras un visitante (no se guarda nada). Los cambios se ven al instante; guárdalos para publicarlos.</p>
			</aside>
		</div>
	</div>
	<?php
}

add_filter( 'plugin_action_links_' . plugin_basename( KTL_FILE ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'edit.php?post_type=kattuy_lead&page=ktl-settings' ) ) . '">Ajustes</a>' );
	return $links;
} );
