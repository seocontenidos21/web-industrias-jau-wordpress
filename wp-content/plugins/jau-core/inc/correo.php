<?php
/**
 * Remitente de los correos que envía el sitio (avisos de los formularios, contraseñas, etc.).
 *
 * Salen como «Industrias JAU <no-responder@dominio-del-sitio>», con el remitente del envío
 * (Return-Path) en el mismo dominio. Así el SPF y el DKIM del dominio quedan alineados
 * con su DMARC y los avisos no caen en spam. No hace falta que exista el buzón: nadie lo lee,
 * y las respuestas a un aviso van a quien llenó el formulario (Reply-To).
 *
 * En local (dominio sin punto, p. ej. localhost) no cambia nada.
 *
 * @package jau-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Dirección del remitente según el dominio del sitio, o '' si el dominio no es público.
 *
 * @return string
 */
function jau_correo_remitente() {
	$host = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	return false !== strpos( $host, '.' ) ? 'no-responder@' . $host : '';
}

add_filter(
	'wp_mail_from',
	function ( $from ) {
		$remitente = jau_correo_remitente();
		// Solo reemplaza el remitente por defecto de WordPress (wordpress@…), no uno puesto a propósito.
		return ( '' !== $remitente && 0 === strpos( (string) $from, 'wordpress@' ) ) ? $remitente : $from;
	}
);

add_filter(
	'wp_mail_from_name',
	function ( $nombre ) {
		return 'WordPress' === $nombre ? wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) : $nombre;
	}
);

add_action(
	'phpmailer_init',
	function ( $mailer ) {
		$remitente = jau_correo_remitente();
		if ( '' !== $remitente && empty( $mailer->Sender ) && strtolower( $mailer->From ) === $remitente ) {
			$mailer->Sender = $remitente; // Return-Path en el dominio del sitio (alineación SPF/DMARC).
		}
	}
);
