<?php
/**
 * Plugin Name:       Multi-location Google Reviews
 * Description:       Affiche sur chaque page établissement les avis de sa propre fiche Google (Places API New), synchronisés chaque jour et complétés par des avis saisis à la main.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Abdel Achakaj
 * License:           Tous droits réservés - lecture seule
 * Text Domain:       google-places-reviews
 *
 * @package GooglePlacesReviews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GPR_VERSION', '1.0.0' );
define( 'GPR_DIR', __DIR__ );

/*
 * Autoloader PSR-4 minimal : GooglePlacesReviews\Foo\Bar => src/Foo/Bar.php.
 * (Pas de dépendance Composer requise pour installer le plugin tel quel.)
 */
spl_autoload_register(
	static function ( $class ) {
		$prefix = 'GooglePlacesReviews\\';
		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}
		$file = GPR_DIR . '/src/' . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		( new GooglePlacesReviews\Plugin() )->boot();
	}
);
