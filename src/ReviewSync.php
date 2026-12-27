<?php
/**
 * Synchronisation des avis Google d'un ou de tous les établissements.
 *
 * Principe de sûreté : une synchro qui échoue n'efface jamais rien. L'erreur est
 * mémorisée sur l'établissement (méta gpr_sync_error) et le cache précédent reste servi.
 *
 * @package GooglePlacesReviews
 */

namespace GooglePlacesReviews;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ReviewSync {

	public const META_PLACE_ID = 'gpr_place_id';
	public const META_ADDRESS  = 'gpr_address';
	public const META_CACHE    = 'gpr_reviews_cache';
	public const META_RATING   = 'gpr_rating';
	public const META_COUNT    = 'gpr_count';
	public const META_URL      = 'gpr_url';
	public const META_SYNCED   = 'gpr_synced';
	public const META_ERROR    = 'gpr_sync_error';

	/** @var PlacesClient */
	private $client;

	public function __construct( PlacesClient $client ) {
		$this->client = $client;
	}

	/**
	 * Synchronise tous les établissements publiés.
	 *
	 * @return array<int, int|WP_Error> ID => nombre d'avis enregistrés, ou erreur.
	 */
	public function sync_all(): array {
		$args = array(
			'post_type'      => Plugin::post_type(),
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		);
		// Site multilingue (Polylang) : on ne synchronise que la langue par défaut,
		// les traductions sont recopiées via le hook gpr_after_sync.
		if ( function_exists( 'pll_default_language' ) ) {
			$args['lang'] = pll_default_language();
		}

		$out = array();
		foreach ( get_posts( $args ) as $id ) {
			$out[ $id ] = $this->sync( (int) $id );
		}
		return $out;
	}

	/**
	 * Synchronise un établissement.
	 *
	 * @return int|WP_Error Nombre d'avis enregistrés.
	 */
	public function sync( int $post_id ) {
		$place = $this->place_id( $post_id );
		if ( is_wp_error( $place ) ) {
			return $this->fail( $post_id, $place );
		}

		$data = $this->client->place_details( $place );
		// Cas réel rencontré : HTTP 200 mais fiche vide. On le traite comme une erreur
		// pour ne pas remplacer de bonnes données par du vide.
		if ( ! is_wp_error( $data ) && empty( $data['id'] ) ) {
			$data = new WP_Error( 'gpr_empty', 'Réponse Google vide pour la fiche ' . $place . '.' );
		}
		if ( is_wp_error( $data ) ) {
			return $this->fail( $post_id, $data );
		}

		$rows = $this->normalize_reviews( $data );

		update_post_meta( $post_id, self::META_RATING, isset( $data['rating'] ) ? (float) $data['rating'] : '' );
		update_post_meta( $post_id, self::META_COUNT, isset( $data['userRatingCount'] ) ? (int) $data['userRatingCount'] : '' );
		update_post_meta( $post_id, self::META_URL, isset( $data['googleMapsUri'] ) ? esc_url_raw( $data['googleMapsUri'] ) : '' );
		update_post_meta( $post_id, self::META_SYNCED, time() );
		delete_post_meta( $post_id, self::META_ERROR );

		// Aucun avis exploitable : on garde le cache précédent plutôt que de vider la section.
		if ( $rows ) {
			update_post_meta( $post_id, self::META_CACHE, $rows );
		}

		/**
		 * Après une synchro réussie (ex. recopier les métas sur les traductions).
		 *
		 * @param int   $post_id Établissement.
		 * @param array $rows    Avis enregistrés.
		 */
		do_action( 'gpr_after_sync', $post_id, $rows );

		return count( $rows );
	}

	/**
	 * Avis synchronisés encore utilisables : une clé est configurée et la dernière synchro
	 * réussie date de moins de 30 jours (durée maximale de mise en cache selon les
	 * conditions Google). Sinon tableau vide → le site retombe sur les avis manuels.
	 */
	public static function active_reviews( int $post_id, bool $has_key ): array {
		$rows   = get_post_meta( $post_id, self::META_CACHE, true );
		$synced = (int) get_post_meta( $post_id, self::META_SYNCED, true );

		if ( ! $has_key || ! is_array( $rows ) || ! $rows || time() - $synced > 30 * DAY_IN_SECONDS ) {
			return array();
		}
		return $rows;
	}

	/**
	 * Place ID : champ de l'établissement, sinon recherche nom + adresse, puis mémorisé
	 * pour ne plus payer la recherche aux synchros suivantes.
	 *
	 * @return string|WP_Error
	 */
	private function place_id( int $post_id ) {
		$id = trim( (string) get_post_meta( $post_id, self::META_PLACE_ID, true ) );
		if ( '' !== $id ) {
			return $id;
		}

		$query = trim( get_the_title( $post_id ) . ', ' . get_post_meta( $post_id, self::META_ADDRESS, true ), ', ' );
		/** Permet d'ajouter un préfixe de marque, un pays, etc. */
		$query = (string) apply_filters( 'gpr_search_query', $query, $post_id );

		$data = $this->client->search_text( $query );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		if ( empty( $data['places'][0]['id'] ) ) {
			return new WP_Error( 'gpr_not_found', 'Aucune fiche Google trouvée pour « ' . $query . ' ».' );
		}

		$id = (string) $data['places'][0]['id'];
		update_post_meta( $post_id, self::META_PLACE_ID, $id );
		return $id;
	}

	/**
	 * Convertit la réponse Google en lignes au format du repeater manuel.
	 * Les avis sans texte (note seule) sont ignorés : rien à afficher.
	 */
	private function normalize_reviews( array $data ): array {
		$rows = array();
		foreach ( (array) ( $data['reviews'] ?? array() ) as $r ) {
			$text = trim( (string) ( $r['text']['text'] ?? '' ) );
			if ( '' === $text ) {
				continue;
			}
			$rating = (int) ( $r['rating'] ?? 0 );
			$rows[] = array(
				// Conditions Google : nom de l'auteur affiché tel quel.
				'name'   => $r['authorAttribution']['displayName'] ?? 'Client Google',
				'text'   => $text,
				'rating' => $rating,
				'stars'  => Stars::render( $rating ),
				'date'   => $r['relativePublishTimeDescription'] ?? '',
				'link'   => $r['googleMapsUri'] ?? ( $data['googleMapsUri'] ?? '' ),
			);
		}
		return $rows;
	}

	/**
	 * @return WP_Error
	 */
	private function fail( int $post_id, WP_Error $error ): WP_Error {
		update_post_meta( $post_id, self::META_ERROR, $error->get_error_message() );
		return $error;
	}
}
