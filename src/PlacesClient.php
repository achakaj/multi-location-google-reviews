<?php
/**
 * Client HTTP minimal pour Google Places API (New), via l'API HTTP de WordPress.
 *
 * Toutes les erreurs (clé absente, réseau, HTTP ≠ 200, JSON invalide) remontent sous
 * forme de WP_Error : l'appelant n'a jamais d'exception à gérer.
 *
 * @package GooglePlacesReviews
 */

namespace GooglePlacesReviews;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PlacesClient {

	private const BASE_URL = 'https://places.googleapis.com/v1/';

	/** @var Settings */
	private $settings;

	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Appel générique.
	 *
	 * @param string     $method GET|POST.
	 * @param string     $path   Ex. « places:searchText » ou « places/<id> ».
	 * @param string     $mask   X-Goog-FieldMask : seuls ces champs sont renvoyés (et facturés).
	 * @param array|null $body   Corps JSON (POST).
	 * @param array      $query  Paramètres d'URL.
	 * @return array|WP_Error
	 */
	public function request( string $method, string $path, string $mask, ?array $body = null, array $query = array() ) {
		$key = $this->settings->api_key();
		if ( '' === $key ) {
			return new WP_Error( 'gpr_no_key', 'Clé API Google Places absente.' );
		}

		$args = array(
			'method'  => $method,
			'timeout' => 15,
			'headers' => array(
				'X-Goog-Api-Key'   => $key,
				'X-Goog-FieldMask' => $mask,
				'Content-Type'     => 'application/json',
			),
		);
		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}

		$res = wp_remote_request( add_query_arg( $query, self::BASE_URL . $path ), $args );
		if ( is_wp_error( $res ) ) {
			return $res;
		}

		$code = (int) wp_remote_retrieve_response_code( $res );
		$data = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( 200 !== $code || ! is_array( $data ) ) {
			$msg = isset( $data['error']['message'] ) ? $data['error']['message'] : 'HTTP ' . $code;
			return new WP_Error( 'gpr_http', $msg );
		}
		return $data;
	}

	/**
	 * Recherche textuelle d'une fiche (Text Search).
	 *
	 * @return array|WP_Error
	 */
	public function search_text( string $text_query ) {
		return $this->request(
			'POST',
			'places:searchText',
			'places.id,places.displayName,places.formattedAddress',
			array(
				'textQuery'    => $text_query,
				'languageCode' => $this->language(),
				'regionCode'   => (string) apply_filters( 'gpr_region_code', 'FR' ),
			)
		);
	}

	/**
	 * Détails d'une fiche : note, nombre d'avis, lien Maps et (au plus 5) avis.
	 *
	 * @return array|WP_Error
	 */
	public function place_details( string $place_id ) {
		return $this->request(
			'GET',
			'places/' . rawurlencode( $place_id ),
			'id,displayName,rating,userRatingCount,googleMapsUri,reviews',
			null,
			array( 'languageCode' => $this->language() )
		);
	}

	private function language(): string {
		return (string) apply_filters( 'gpr_language_code', 'fr' );
	}
}
