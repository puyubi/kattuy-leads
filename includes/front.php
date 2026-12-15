<?php
/**
 * Botón y panel en el sitio (y en la vista previa de Ajustes).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ktl_should_show() {
	if ( is_admin() || ! ktl_opt( 'enabled' ) ) {
		return false;
	}
	$hide = array_filter( array_map( 'absint', explode( ',', (string) ktl_opt( 'hide_on' ) ) ) );
	if ( $hide && is_singular() && in_array( get_queried_object_id(), $hide, true ) ) {
		return false;
	}
	return (bool) ( ktl_opt( 'show_form' ) || ( ktl_opt( 'show_whatsapp' ) && ktl_opt( 'whatsapp' ) ) );
}

/** Variables CSS de color según los ajustes. */
function ktl_style_vars( $o ) {
	list( $on, $ink ) = ktl_tone( $o['accent'] );
	return sprintf( '--ktl-accent:%s;--ktl-head:%s;--ktl-on:%s;--ktl-acc-ink:%s', $o['accent'], $o['header'], $on, $ink );
}

/**
 * Colores legibles sobre el color principal: si es claro, el texto encima va oscuro
 * y los bordes/textos de las opciones usan una versión más oscura del mismo color.
 * (Misma fórmula en assets/kattuy-leads.js para la vista previa.)
 */
function ktl_tone( $hex ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
		return array( '#ffffff', '#' . $hex );
	}
	$c = array_map( 'hexdec', str_split( $hex, 2 ) );
	$l = array_map( function ( $v ) {
		$v /= 255;
		return $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
	}, $c );
	$lum = 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2];
	if ( $lum <= 0.35 ) {
		return array( '#ffffff', '#' . $hex );
	}
	$d   = array( 12, 27, 42 ); // #0c1b2a
	$k   = $lum > 0.6 ? 0.4 : 0.6; // cuánto del color original se conserva
	$ink = '#';
	foreach ( $c as $i => $v ) {
		$ink .= sprintf( '%02x', round( $v * $k + $d[ $i ] * ( 1 - $k ) ) );
	}
	return array( '#0c1b2a', $ink );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! ktl_should_show() ) {
		return;
	}
	wp_enqueue_style( 'kattuy-leads', KTL_URL . 'assets/kattuy-leads.css', array(), KTL_VERSION );
	wp_enqueue_script( 'kattuy-leads', KTL_URL . 'assets/kattuy-leads.js', array(), KTL_VERSION, true );
	wp_localize_script( 'kattuy-leads', 'KTL', ktl_js_config() );
} );

function ktl_js_config( $o = null ) {
	$o = $o ? $o : ktl_opt();
	return array(
		'endpoint'   => esc_url_raw( rest_url( 'kattuy-leads/v1/lead' ) ),
		'wa'         => $o['show_whatsapp'] ? $o['whatsapp'] : '',
		'waMsg'      => $o['wa_message'],
		'site'       => get_bloginfo( 'name' ),
		'delay'      => (int) $o['bubble_delay'],
		'brand'      => $o['brand'],
		'bot'        => $o['bot_name'],
		'greeting'   => $o['greeting'],
		'interests'  => array_values( array_filter( array_map( 'trim', explode( "\n", (string) $o['interests'] ) ) ) ),
		'form'       => (bool) $o['show_form'],
		'askEmail'   => (bool) $o['ask_email'],
		'askMessage' => (bool) $o['ask_message'],
		'privacy'    => $o['privacy_url'],
		'sound'      => ! empty( $o['sound'] ),
	);
}

function ktl_bot_svg() {
	return '<svg class="ktl-bot" viewBox="-20 -740 640 780" aria-hidden="true" focusable="false">'
		. '<g class="ktl-bot__top"><path fill="#356dc9" d="M112 -680H218A22 22 0 0 1 240 -658V-532H90V-658A22 22 0 0 1 112 -680Z M382 -680H488A22 22 0 0 1 510 -658V-532H360V-658A22 22 0 0 1 382 -680Z"/></g>'
		. '<g class="ktl-bot__low"><path fill="#356dc9" d="M90 -354H240V-22A22 22 0 0 1 218 0H112A22 22 0 0 1 90 -22Z M360 -354H510V-22A22 22 0 0 1 488 0H382A22 22 0 0 1 360 -22Z"/></g>'
		. '<g class="ktl-bot__face"><rect x="20" y="-518" width="560" height="150" rx="75" fill="#121c2b"/>'
		. '<g class="ktl-bot__eyes"><rect class="ktl-eye" x="216" y="-493" width="48" height="100" rx="24" fill="#c8f046"/><rect class="ktl-eye" x="336" y="-493" width="48" height="100" rx="24" fill="#c8f046"/></g></g></svg>';
}

function ktl_wa_svg() {
	return '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12.04 2a9.9 9.9 0 0 0-8.5 14.98L2 22l5.16-1.5A9.93 9.93 0 1 0 12.04 2Zm0 18.1a8.2 8.2 0 0 1-4.18-1.15l-.3-.18-3.06.89.9-2.98-.2-.31a8.17 8.17 0 1 1 6.84 3.73Zm4.49-6.12c-.25-.12-1.46-.72-1.69-.8-.23-.08-.39-.12-.55.12-.17.25-.64.8-.78.96-.14.17-.29.19-.53.06-.25-.12-1.04-.38-1.98-1.22-.73-.65-1.23-1.46-1.37-1.7-.14-.25-.02-.38.11-.5.11-.11.25-.29.37-.43.12-.15.16-.25.25-.41.08-.17.04-.31-.02-.43-.06-.13-.55-1.33-.76-1.82-.2-.48-.4-.41-.55-.42h-.47a.9.9 0 0 0-.66.31c-.22.25-.86.85-.86 2.06 0 1.22.88 2.39 1 2.56.12.16 1.74 2.65 4.2 3.72.59.25 1.05.4 1.4.52.6.19 1.13.16 1.56.1.48-.07 1.46-.6 1.67-1.17.2-.58.2-1.07.14-1.17-.06-.1-.22-.17-.47-.29Z"/></svg>';
}

function ktl_logo_url( $o ) {
	if ( ! empty( $o['logo_id'] ) ) {
		$src = wp_get_attachment_image_src( (int) $o['logo_id'], 'thumbnail' );
		if ( $src ) {
			return $src[0];
		}
	}
	return '';
}

/**
 * Dibuja el chat. La conversación la arma assets/kattuy-leads.js.
 */
function ktl_render( $o, $preview = false ) {
	$logo     = ktl_logo_url( $o );
	$fab_logo = 'logo' === $o['fab_icon'] && $logo;
	$classes  = 'ktl ktl--' . $o['position'] . ( $preview ? ' ktl--preview is-open' : '' );
	$avatar   = '<img src="' . esc_url( $logo ) . '" alt="" data-ktl-logo' . ( $logo ? '' : ' hidden' ) . '><span class="ktl-av-bot" data-ktl-botav' . ( $logo ? ' hidden' : '' ) . '>' . ktl_bot_svg() . '</span>';
	?>
	<div class="<?php echo esc_attr( $classes ); ?>" style="<?php echo esc_attr( ktl_style_vars( $o ) ); ?>" data-ktl<?php echo $preview ? " data-ktl-preview='" . esc_attr( wp_json_encode( ktl_js_config( $o ) ) ) . "'" : ''; ?>>
		<div class="ktl-bubble" data-ktl-bubble hidden>
			<button type="button" class="ktl-bubble__x" data-ktl-bubble-close aria-label="Cerrar saludo">×</button>
			<span data-pv-bubble><?php echo esc_html( $o['bubble'] ); ?></span>
		</div>

		<section class="ktl-panel" data-ktl-panel data-lenis-prevent role="dialog" aria-modal="false" aria-label="<?php echo esc_attr( 'Chat con ' . $o['brand'] ); ?>" <?php echo $preview ? '' : 'hidden'; ?>>
			<header class="ktl-head">
				<div class="ktl-head__av"><?php echo $avatar; // phpcs:ignore ?></div>
				<div class="ktl-head__txt">
					<strong data-pv-brand><?php echo esc_html( $o['brand'] ); ?></strong>
					<span><i class="ktl-dot"></i><em data-pv-subtitle><?php echo esc_html( $o['subtitle'] ); ?></em></span>
				</div>
				<button type="button" class="ktl-ic" data-ktl-restart aria-label="Empezar de nuevo" title="Empezar de nuevo">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
				</button>
				<button type="button" class="ktl-ic" data-ktl-close aria-label="Cerrar">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
				</button>
			</header>

			<div class="ktl-chat" data-ktl-chat role="log" aria-live="polite"></div>
			<div class="ktl-quick" data-ktl-quick></div>

			<form class="ktl-compose" data-ktl-compose autocomplete="on">
				<textarea class="ktl-compose__in" data-ktl-input rows="1" placeholder="Escribe aquí…" aria-label="Escribe tu respuesta" maxlength="600"></textarea>
				<input class="ktl-hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
				<button type="submit" class="ktl-compose__send" aria-label="Enviar">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12 20 4l-4 16-4-7-8-1Z" fill="currentColor"/></svg>
				</button>
			</form>
			<footer class="ktl-foot">Con la tecnología de <a href="https://kattuy.com" target="_blank" rel="noopener">Kattuy</a></footer>
		</section>

		<button type="button" class="ktl-fab" data-ktl-toggle aria-expanded="false" aria-label="Abrir chat">
			<span class="ktl-fab__pulse"></span>
			<span class="ktl-fab__bot"><?php echo $fab_logo ? '<img src="' . esc_url( $logo ) . '" alt="">' : ktl_bot_svg(); // phpcs:ignore ?></span>
			<span class="ktl-fab__x"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" fill="none"/></svg></span>
		</button>
	</div>
	<?php
}

add_action( 'wp_footer', function () {
	if ( ktl_should_show() ) {
		ktl_render( ktl_opt() );
	}
} );
