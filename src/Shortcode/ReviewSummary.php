<?php
/**
 * [gpr_summary] : note moyenne, étoiles, nombre d'avis et lien « Voir sur Google ».
 *
 * Couvre aussi l'obligation d'attribution de Google (mention de la source + lien
 * vers la fiche). Ne rend rien tant qu'aucune synchro n'a réussi.
 *
 * @package GooglePlacesReviews
 */

namespace GooglePlacesReviews\Shortcode;

use GooglePlacesReviews\ReviewSync;
use GooglePlacesReviews\Stars;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ReviewSummary {

	public function register(): void {
		add_shortcode( 'gpr_summary', array( $this, 'render' ) );
	}

	/**
	 * @param array|string $atts Attributs : post (ID, défaut = post courant).
	 */
	public function render( $atts ): string {
		$atts = shortcode_atts( array( 'post' => get_the_ID() ), $atts, 'gpr_summary' );
		$id   = (int) $atts['post'];

		$rating = (float) get_post_meta( $id, ReviewSync::META_RATING, true );
		$count  = (int) get_post_meta( $id, ReviewSync::META_COUNT, true );
		$url    = (string) get_post_meta( $id, ReviewSync::META_URL, true );
		if ( ! $rating || ! $count ) {
			return '';
		}

		/* translators: %s: nombre d'avis. */
		$label = sprintf( __( '%s avis Google', 'google-places-reviews' ), number_format_i18n( $count ) );

		$html  = '<p class="gpr-summary">';
		$html .= '<span class="gpr-rating">' . esc_html( number_format_i18n( $rating, 1 ) ) . '</span>';
		$html .= '<span class="gpr-stars" aria-hidden="true">' . esc_html( Stars::render( $rating ) ) . '</span>';
		$html .= '<span class="gpr-count">' . esc_html( $label ) . '</span>';
		if ( $url ) {
			$html .= '<a class="gpr-link" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">'
				. esc_html__( 'Voir sur Google', 'google-places-reviews' ) . '</a>';
		}
		return $html . '</p>';
	}
}
