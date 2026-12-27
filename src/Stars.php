<?php
/**
 * Affichage d'une note sous forme d'étoiles texte.
 *
 * @package GooglePlacesReviews
 */

namespace GooglePlacesReviews;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Stars {

	/**
	 * « ★★★★☆ » pour une note de 0 à 5 (arrondie, bornée).
	 *
	 * @param int|float $rating Note.
	 */
	public static function render( $rating ): string {
		$n = max( 0, min( 5, (int) round( (float) $rating ) ) );
		return str_repeat( '★', $n ) . str_repeat( '☆', 5 - $n );
	}
}
