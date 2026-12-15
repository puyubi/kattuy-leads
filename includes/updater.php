<?php
/**
 * Actualizaciones desde GitHub Releases: cuando hay una versión nueva,
 * WordPress la muestra en Plugins con su botón "Actualizar ahora".
 *
 * Se toma la versión más alta entre el último release (etiqueta vX.Y.Z; adjunto kattuy-leads.zip
 * o, si no hay, el zip del código) y la cabecera "Version:" de kattuy-leads.php en la rama main.
 * Se puede cambiar el repositorio con define( 'KTL_UPDATE_REPO', 'usuario/repo' ) en wp-config.php.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'KTL_UPDATE_REPO' ) ) {
	define( 'KTL_UPDATE_REPO', 'puyubi/kattuy-leads' );
}

function ktl_release() {
	$cached = get_site_transient( 'ktl_release' );
	if ( false !== $cached ) {
		return $cached ?: null;
	}
	$r = wp_remote_get( 'https://api.github.com/repos/' . KTL_UPDATE_REPO . '/releases/latest', array(
		'timeout' => 8,
		'headers' => array(
			'Accept'     => 'application/vnd.github+json',
			'User-Agent' => 'kattuy-leads/' . KTL_VERSION,
		),
	) );
	$rel = null;
	if ( ! is_wp_error( $r ) && 200 === wp_remote_retrieve_response_code( $r ) ) {
		$j = json_decode( wp_remote_retrieve_body( $r ), true );
		if ( is_array( $j ) && ! empty( $j['tag_name'] ) ) {
			$zip = '';
			foreach ( (array) ( isset( $j['assets'] ) ? $j['assets'] : array() ) as $a ) {
				if ( isset( $a['name'] ) && 'kattuy-leads.zip' === $a['name'] ) {
					$zip = $a['browser_download_url'];
				}
			}
			// Sin archivo adjunto: se usa el zip del código de la versión (la carpeta se renombra al instalar).
			if ( ! $zip && ! empty( $j['zipball_url'] ) ) {
				$zip = $j['zipball_url'];
			}
			if ( $zip ) {
				$rel = array(
					'version' => ltrim( $j['tag_name'], 'vV' ),
					'zip'     => $zip,
					'notes'   => isset( $j['body'] ) ? (string) $j['body'] : '',
					'url'     => isset( $j['html_url'] ) ? $j['html_url'] : '',
					'date'    => isset( $j['published_at'] ) ? $j['published_at'] : '',
				);
			}
		}
	}
	// También se mira la rama main: la versión de la cabecera de kattuy-leads.php.
	// Así basta con subir el número de versión a main, sin crear un release.
	$m = wp_remote_get( 'https://raw.githubusercontent.com/' . KTL_UPDATE_REPO . '/main/kattuy-leads.php', array(
		'timeout' => 8,
		'headers' => array( 'User-Agent' => 'kattuy-leads/' . KTL_VERSION ),
	) );
	if ( ! is_wp_error( $m ) && 200 === wp_remote_retrieve_response_code( $m )
		&& preg_match( '/^[ \t\/*#@]*Version:\s*([0-9][0-9a-zA-Z.\-]*)/mi', wp_remote_retrieve_body( $m ), $mm ) ) {
		if ( ! $rel || version_compare( $mm[1], $rel['version'], '>' ) ) {
			$rel = array(
				'version' => $mm[1],
				'zip'     => 'https://github.com/' . KTL_UPDATE_REPO . '/archive/refs/heads/main.zip',
				'notes'   => '',
				'url'     => 'https://github.com/' . KTL_UPDATE_REPO,
				'date'    => '',
			);
		}
	}
	// Si GitHub no responde, se vuelve a intentar en 1 hora; si responde, en 6.
	set_site_transient( 'ktl_release', $rel ? $rel : 0, $rel ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
	return $rel;
}

add_filter( 'pre_set_site_transient_update_plugins', function ( $t ) {
	if ( ! is_object( $t ) ) {
		return $t;
	}
	$rel  = ktl_release();
	$base = plugin_basename( KTL_FILE );
	$item = (object) array(
		'id'          => KTL_UPDATE_REPO,
		'slug'        => 'kattuy-leads',
		'plugin'      => $base,
		'new_version' => $rel ? $rel['version'] : KTL_VERSION,
		'url'         => 'https://kattuy.com',
		'package'     => $rel ? $rel['zip'] : '',
		'icons'       => array( 'svg' => KTL_URL . 'assets/icon.svg' ),
		'tested'      => get_bloginfo( 'version' ),
	);
	if ( $rel && version_compare( $rel['version'], KTL_VERSION, '>' ) ) {
		$t->response[ $base ] = $item;
	} else {
		if ( ! isset( $t->no_update ) ) {
			$t->no_update = array();
		}
		$t->no_update[ $base ] = $item;
	}
	return $t;
} );

// Ventana "Ver detalles" con las notas de la versión.
add_filter( 'plugins_api', function ( $res, $action, $args ) {
	if ( 'plugin_information' !== $action || empty( $args->slug ) || 'kattuy-leads' !== $args->slug ) {
		return $res;
	}
	$rel = ktl_release();
	return (object) array(
		'name'          => 'Kattuy Leads',
		'slug'          => 'kattuy-leads',
		'version'       => $rel ? $rel['version'] : KTL_VERSION,
		'author'        => '<a href="https://puyu.ec">Puyu</a>',
		'homepage'      => 'https://kattuy.com',
		'download_link' => $rel ? $rel['zip'] : '',
		'last_updated'  => $rel ? $rel['date'] : '',
		'sections'      => array(
			'description' => 'Botón flotante de Kattuy para recibir leads por WhatsApp y formulario.',
			'changelog'   => $rel && $rel['notes'] ? wpautop( esc_html( $rel['notes'] ) ) : 'Sin notas.',
		),
	);
}, 10, 3 );

// Al terminar una actualización, limpiar la caché.
add_action( 'upgrader_process_complete', function () {
	delete_site_transient( 'ktl_release' );
} );

// Enlace "Buscar actualizaciones" en la fila del plugin.
add_filter( 'plugin_row_meta', function ( $meta, $file ) {
	if ( plugin_basename( KTL_FILE ) === $file && current_user_can( 'update_plugins' ) ) {
		$meta[] = '<a href="' . esc_url( wp_nonce_url( admin_url( 'plugins.php?ktl_check=1' ), 'ktl_check' ) ) . '">Buscar actualizaciones</a>';
		// Estado de la última revisión, para saber si el servidor llega a GitHub.
		$c = get_site_transient( 'ktl_release' );
		if ( 0 === $c || '0' === $c ) {
			$meta[] = '<span style="color:#b32d2e">GitHub no respondió; se reintenta en 1 hora</span>';
		} elseif ( is_array( $c ) && ! empty( $c['version'] ) ) {
			$meta[] = version_compare( $c['version'], KTL_VERSION, '>' )
				? '<strong>Versión ' . esc_html( $c['version'] ) . ' disponible</strong>'
				: 'Al día (última en GitHub: ' . esc_html( $c['version'] ) . ')';
		}
	}
	return $meta;
}, 10, 2 );

add_action( 'admin_init', function () {
	if ( isset( $_GET['ktl_check'] ) && current_user_can( 'update_plugins' ) && check_admin_referer( 'ktl_check' ) ) {
		delete_site_transient( 'ktl_release' );
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();
		wp_safe_redirect( admin_url( 'plugins.php?plugin_status=all' ) );
		exit;
	}
} );

// El zip de GitHub trae una carpeta "usuario-repo-abc123": se renombra a kattuy-leads/.
add_filter( 'upgrader_source_selection', function ( $source, $remote_source, $upgrader, $extra = array() ) {
	global $wp_filesystem;
	$is_ours = ( isset( $extra['plugin'] ) && plugin_basename( KTL_FILE ) === $extra['plugin'] )
		|| ( is_string( $source ) && file_exists( trailingslashit( $source ) . 'kattuy-leads.php' ) );
	if ( ! $is_ours || ! $wp_filesystem ) {
		return $source;
	}
	$want = trailingslashit( $remote_source ) . 'kattuy-leads/';
	if ( trailingslashit( $source ) === $want ) {
		return $source;
	}
	if ( $wp_filesystem->move( $source, $want, true ) ) {
		return $want;
	}
	return new WP_Error( 'ktl_rename', 'No se pudo preparar la carpeta del plugin.' );
}, 10, 4 );
