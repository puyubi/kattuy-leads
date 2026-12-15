<?php
/**
 * Plugin Name:       Kattuy Leads
 * Plugin URI:        https://kattuy.com
 * Description:       Botón flotante de Kattuy para recibir leads: formulario de contacto y acceso directo a WhatsApp. Guarda cada lead, avisa por correo y puede enviarlo a Kattuy por webhook.
 * Version:           1.3.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Puyu
 * Author URI:        https://puyu.ec
 * License:           GPL-2.0-or-later
 * Text Domain:       kattuy-leads
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KTL_VERSION', '1.3.0' );
define( 'KTL_DIR', plugin_dir_path( __FILE__ ) );
define( 'KTL_FILE', __FILE__ );
define( 'KTL_URL', plugin_dir_url( __FILE__ ) );
define( 'KTL_OPT', 'kattuy_leads_options' );

/* -------------------------------------------------------------------------
 * Opciones
 * ---------------------------------------------------------------------- */

function ktl_defaults() {
	return array(
		'enabled'        => 1,
		'show_form'      => 1,
		'show_whatsapp'  => 1,
		'whatsapp'       => '593978986111',
		'wa_message'     => 'Hola, vengo de {sitio} ({pagina}) y quiero información.',
		'brand'          => get_bloginfo( 'name' ),
		'title'          => '¿Hablamos?',
		'subtitle'       => 'En línea ahora',
		'bot_name'       => 'Kattuy',
		'greeting'       => '¿En qué te puedo ayudar hoy?',
		'bubble'         => 'Hola 👋 ¿Te ayudo?',
		'bubble_delay'   => 6,
		'interests'      => "Kattuy CRM\nKattuy para inmobiliarias\nDesarrollo a medida (ERP, CRM, web)\nTienda en línea y pagos\nConsultoría comercial\nOtro",
		'ask_email'      => 1,
		'ask_message'    => 0,
		'sound'          => 1,
		'notify_email'   => get_option( 'admin_email' ),
		'webhook'        => '',
		'privacy_url'    => '',
		'position'       => 'right',
		'accent'         => '#1c6dd0',
		'header'         => '#0c1b2a',
		'logo_id'        => 0,
		'fab_icon'       => 'bot',
		'hide_on'        => '',
	);
}

function ktl_opt( $key = null ) {
	$o = wp_parse_args( get_option( KTL_OPT, array() ), ktl_defaults() );
	return null === $key ? $o : ( isset( $o[ $key ] ) ? $o[ $key ] : null );
}

register_activation_hook( __FILE__, function () {
	if ( false === get_option( KTL_OPT ) ) {
		add_option( KTL_OPT, ktl_defaults() );
	}
	ktl_register_cpt();
	flush_rewrite_rules();
} );

/* -------------------------------------------------------------------------
 * Tipo de contenido "Lead" (privado, solo en el escritorio)
 * ---------------------------------------------------------------------- */

function ktl_register_cpt() {
	register_post_type( 'kattuy_lead', array(
		'labels'          => array(
			'name'          => 'Leads',
			'singular_name' => 'Lead',
			'menu_name'     => 'Kattuy Leads',
			'all_items'     => 'Todos los leads',
			'edit_item'     => 'Ver lead',
			'search_items'  => 'Buscar leads',
			'not_found'     => 'Aún no hay leads.',
		),
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => true,
		'menu_position'   => 26,
		'menu_icon'       => 'dashicons-format-chat',
		'supports'        => array( 'title' ),
		'capability_type' => 'post',
		'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'    => true,
	) );
}
add_action( 'init', 'ktl_register_cpt' );

/* Columnas del listado */
add_filter( 'manage_kattuy_lead_posts_columns', function ( $cols ) {
	return array(
		'cb'        => $cols['cb'],
		'title'     => 'Nombre',
		'ktl_phone' => 'Teléfono',
		'ktl_email' => 'Correo',
		'ktl_int'   => 'Interés',
		'ktl_src'   => 'Origen',
		'ktl_ch'    => 'Canal',
		'date'      => 'Fecha',
	);
} );

add_action( 'manage_kattuy_lead_posts_custom_column', function ( $col, $id ) {
	switch ( $col ) {
		case 'ktl_phone':
			$p = get_post_meta( $id, '_ktl_phone', true );
			if ( $p ) {
				$wa = preg_replace( '/\D+/', '', $p );
				printf( '%s <a href="%s" target="_blank" rel="noopener">WhatsApp</a>', esc_html( $p ), esc_url( 'https://wa.me/' . $wa ) );
			}
			break;
		case 'ktl_email':
			$e = get_post_meta( $id, '_ktl_email', true );
			if ( $e ) {
				printf( '<a href="mailto:%1$s">%1$s</a>', esc_attr( $e ) );
			}
			break;
		case 'ktl_ch':
			echo 'whatsapp' === get_post_meta( $id, '_ktl_channel', true ) ? 'WhatsApp' : 'Chat';
			break;
		case 'ktl_int':
			echo esc_html( get_post_meta( $id, '_ktl_interest', true ) );
			break;
		case 'ktl_src':
			$u = get_post_meta( $id, '_ktl_page', true );
			if ( $u ) {
				printf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( $u ), esc_html( wp_parse_url( $u, PHP_URL_PATH ) ?: '/' ) );
			}
			break;
	}
}, 10, 2 );

/* Ficha del lead */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'ktl_lead', 'Datos del lead', function ( $post ) {
		$rows = array(
			'Teléfono' => get_post_meta( $post->ID, '_ktl_phone', true ),
			'Correo'   => get_post_meta( $post->ID, '_ktl_email', true ),
			'Interés'  => get_post_meta( $post->ID, '_ktl_interest', true ),
			'Mensaje'  => get_post_meta( $post->ID, '_ktl_message', true ),
			'Página'   => get_post_meta( $post->ID, '_ktl_page', true ),
			'Webhook'  => get_post_meta( $post->ID, '_ktl_webhook', true ),
		);
		echo '<table class="widefat striped"><tbody>';
		foreach ( $rows as $k => $v ) {
			printf( '<tr><th style="width:140px">%s</th><td>%s</td></tr>', esc_html( $k ), nl2br( esc_html( $v ) ) );
		}
		echo '</tbody></table>';
	}, 'kattuy_lead', 'normal', 'high' );
} );

/* Exportar CSV */
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=kattuy_lead', 'Ajustes de Kattuy Leads', 'Ajustes', 'manage_options', 'ktl-settings', 'ktl_settings_page' );
	add_submenu_page( 'edit.php?post_type=kattuy_lead', 'Exportar leads', 'Exportar CSV', 'manage_options', 'ktl-export', '__return_null' );
} );

add_action( 'admin_init', function () {
	if ( isset( $_GET['page'] ) && 'ktl-export' === $_GET['page'] && current_user_can( 'manage_options' ) ) {
		$posts = get_posts( array( 'post_type' => 'kattuy_lead', 'numberposts' => -1, 'post_status' => 'any' ) );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=kattuy-leads-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" );
		fputcsv( $out, array( 'fecha', 'nombre', 'telefono', 'correo', 'interes', 'mensaje', 'pagina' ) );
		foreach ( $posts as $p ) {
			fputcsv( $out, array(
				$p->post_date,
				$p->post_title,
				get_post_meta( $p->ID, '_ktl_phone', true ),
				get_post_meta( $p->ID, '_ktl_email', true ),
				get_post_meta( $p->ID, '_ktl_interest', true ),
				get_post_meta( $p->ID, '_ktl_message', true ),
				get_post_meta( $p->ID, '_ktl_page', true ),
			) );
		}
		fclose( $out );
		exit;
	}
} );


/* Ajustes, vista previa y actualizaciones */
require_once KTL_DIR . 'includes/admin.php';
require_once KTL_DIR . 'includes/updater.php';
require_once KTL_DIR . 'includes/front.php';

/* -------------------------------------------------------------------------
 * API: recibir lead
 * ---------------------------------------------------------------------- */

add_action( 'rest_api_init', function () {
	register_rest_route( 'kattuy-leads/v1', '/lead', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'ktl_receive_lead',
	) );
} );

function ktl_receive_lead( WP_REST_Request $req ) {
	$p = $req->get_json_params();
	if ( ! is_array( $p ) ) {
		$p = $req->get_body_params();
	}

	// Antispam: campo trampa y tiempo mínimo para llenar.
	if ( ! empty( $p['website'] ) ) {
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}
	if ( isset( $p['t'] ) && intval( $p['t'] ) > 0 && intval( $p['t'] ) < 2500 ) {
		return new WP_REST_Response( array( 'ok' => false, 'error' => 'Intenta de nuevo en unos segundos.' ), 400 );
	}

	// Límite: 5 envíos por IP cada 10 minutos.
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'ktl_rl_' . md5( $ip );
	$n   = (int) get_transient( $key );
	if ( $n >= 5 ) {
		return new WP_REST_Response( array( 'ok' => false, 'error' => 'Recibimos varios mensajes desde tu conexión. Escríbenos por WhatsApp, por favor.' ), 429 );
	}
	set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );

	$name     = sanitize_text_field( isset( $p['name'] ) ? $p['name'] : '' );
	$phone    = sanitize_text_field( isset( $p['phone'] ) ? $p['phone'] : '' );
	$email    = sanitize_email( isset( $p['email'] ) ? $p['email'] : '' );
	$interest = sanitize_text_field( isset( $p['interest'] ) ? $p['interest'] : '' );
	$message  = sanitize_textarea_field( isset( $p['message'] ) ? $p['message'] : '' );
	$page     = esc_url_raw( isset( $p['page'] ) ? $p['page'] : '' );
	$consent  = ! empty( $p['consent'] );
	$channel  = ( isset( $p['channel'] ) && 'whatsapp' === $p['channel'] ) ? 'whatsapp' : 'form';

	// Por WhatsApp basta el nombre (la conversación sigue en WhatsApp); por el chat se pide teléfono o correo y permiso.
	if ( '' === $name || ( 'form' === $channel && '' === $phone && '' === $email ) ) {
		return new WP_REST_Response( array( 'ok' => false, 'error' => 'Faltan tu nombre y un teléfono o correo.' ), 400 );
	}
	if ( 'form' === $channel && ! $consent ) {
		return new WP_REST_Response( array( 'ok' => false, 'error' => 'Necesitamos tu permiso para contactarte.' ), 400 );
	}
	$name     = mb_substr( $name, 0, 120 );
	$message  = mb_substr( $message, 0, 2000 );

	$id = wp_insert_post( array(
		'post_type'   => 'kattuy_lead',
		'post_status' => 'publish',
		'post_title'  => $name,
	), true );
	if ( is_wp_error( $id ) ) {
		return new WP_REST_Response( array( 'ok' => false, 'error' => 'No pudimos guardar tu mensaje. Escríbenos por WhatsApp.' ), 500 );
	}
	update_post_meta( $id, '_ktl_phone', $phone );
	update_post_meta( $id, '_ktl_email', $email );
	update_post_meta( $id, '_ktl_interest', $interest );
	update_post_meta( $id, '_ktl_message', $message );
	update_post_meta( $id, '_ktl_page', $page );
	update_post_meta( $id, '_ktl_channel', $channel );

	$lead = array(
		'id'       => $id,
		'name'     => $name,
		'phone'    => $phone,
		'email'    => $email,
		'interest' => $interest,
		'message'  => $message,
		'page'     => $page,
		'site'     => home_url(),
		'source'   => 'kattuy-leads',
		'channel'  => $channel,
		'date'     => current_time( 'c' ),
	);

	// Aviso por correo.
	$to = ktl_opt( 'notify_email' );
	if ( $to ) {
		$body  = "Nuevo lead desde " . wp_parse_url( home_url(), PHP_URL_HOST ) . "\n\n";
		$body .= "Nombre: $name\nTeléfono: $phone\nCorreo: $email\nInterés: $interest\nPágina: $page\n\nMensaje:\n$message\n\n";
		if ( $phone ) {
			$body .= 'Responder por WhatsApp: https://wa.me/' . preg_replace( '/\D+/', '', $phone ) . "\n";
		}
		$body   .= 'Ver en el sitio: ' . admin_url( 'post.php?post=' . $id . '&action=edit' ) . "\n";
		$headers = array();
		if ( $email ) {
			$headers[] = 'Reply-To: ' . $name . ' <' . $email . '>';
		}
		wp_mail( $to, ( 'whatsapp' === $channel ? 'Nuevo lead (va a WhatsApp): ' : 'Nuevo lead: ' ) . $name . ( $interest ? ' · ' . $interest : '' ), $body, $headers );
	}

	// Webhook opcional (por ejemplo, a Kattuy).
	$hook = ktl_opt( 'webhook' );
	if ( $hook ) {
		$r = wp_remote_post( $hook, array(
			'timeout' => 6,
			'headers' => array( 'Content-Type' => 'application/json' ),
			'body'    => wp_json_encode( $lead ),
		) );
		update_post_meta( $id, '_ktl_webhook', is_wp_error( $r ) ? 'Error: ' . $r->get_error_message() : 'HTTP ' . wp_remote_retrieve_response_code( $r ) );
	}

	do_action( 'kattuy_leads_new_lead', $lead );

	return new WP_REST_Response( array( 'ok' => true ), 200 );
}

