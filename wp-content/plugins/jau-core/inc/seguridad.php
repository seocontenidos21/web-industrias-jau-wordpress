<?php
/**
 * Oculta los nombres de usuario del sitio, para que no se sepa con qué usuario se entra al admin.
 *
 * - Las páginas de autor (/author/…) y ?author=N redirigen al inicio.
 * - El mapa del sitio no incluye usuarios.
 * - La API pública de usuarios (/wp-json/wp/v2/users) solo responde a quien inició sesión.
 * - Los datos para insertar la web en otros sitios (oEmbed) no incluyen el autor.
 * - Al fallar el inicio de sesión, el mensaje no dice si el usuario existe.
 *
 * @package jau-core
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'template_redirect',
	function () {
		// Prioridad 1: antes de la redirección canónica de WordPress (?author=1 → /author/usuario/).
		if ( is_author() || isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	},
	1
);

add_filter(
	'wp_sitemaps_add_provider',
	function ( $provider, $nombre ) {
		return 'users' === $nombre ? false : $provider;
	},
	10,
	2
);

add_filter(
	'rest_pre_dispatch',
	function ( $resultado, $servidor, $peticion ) {
		if ( 0 === strpos( $peticion->get_route(), '/wp/v2/users' ) && ! is_user_logged_in() ) {
			return new WP_Error( 'rest_forbidden', 'No autorizado.', array( 'status' => 401 ) );
		}
		return $resultado;
	},
	10,
	3
);

add_filter(
	'oembed_response_data',
	function ( $datos ) {
		unset( $datos['author_name'], $datos['author_url'] );
		return $datos;
	}
);

add_filter(
	'authenticate',
	function ( $usuario ) {
		if ( is_wp_error( $usuario ) && array_intersect( $usuario->get_error_codes(), array( 'invalid_username', 'invalid_email', 'incorrect_password' ) ) ) {
			return new WP_Error( 'credenciales_incorrectas', '<strong>Error:</strong> el usuario o la contraseña no son correctos.' );
		}
		return $usuario;
	},
	99
);
