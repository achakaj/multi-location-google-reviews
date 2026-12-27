<?php
/**
 * Réglages : page d'options ACF + champs de l'établissement, et lecture des valeurs.
 *
 * La clé API se résout dans cet ordre : constante GPR_GOOGLE_PLACES_KEY (wp-config.php),
 * variable d'environnement du même nom (.env), puis le champ de la page d'options.
 * Elle n'est donc jamais obligée de vivre en base de données.
 *
 * @package GooglePlacesReviews
 */

namespace GooglePlacesReviews;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Settings {

	public const KEY_CONSTANT = 'GPR_GOOGLE_PLACES_KEY';
	public const OPTIONS_SLUG = 'gpr-google-reviews';

	public function register(): void {
		add_action( 'acf/init', array( $this, 'register_fields' ) );
	}

	public function api_key(): string {
		if ( defined( self::KEY_CONSTANT ) && constant( self::KEY_CONSTANT ) ) {
			return (string) constant( self::KEY_CONSTANT );
		}
		$env = getenv( self::KEY_CONSTANT );
		if ( $env ) {
			return (string) $env;
		}
		return function_exists( 'get_field' ) ? trim( (string) get_field( 'gpr_api_key', 'option' ) ) : '';
	}

	public function has_api_key(): bool {
		return '' !== $this->api_key();
	}

	/** Note minimale affichée (1-5, 5 par défaut). */
	public function min_rating(): int {
		$min = function_exists( 'get_field' ) ? (int) get_field( 'gpr_min_rating', 'option' ) : 0;
		return $min ? $min : 5;
	}

	/** Nombre maximum d'avis affichés par établissement (10 par défaut). */
	public function max_reviews(): int {
		$max = function_exists( 'get_field' ) ? (int) get_field( 'gpr_max_reviews', 'option' ) : 0;
		return $max ? $max : 10;
	}

	public function register_fields(): void {
		if ( ! function_exists( 'acf_add_local_field_group' ) ) {
			return;
		}

		if ( function_exists( 'acf_add_options_page' ) ) {
			acf_add_options_page(
				array(
					'page_title' => 'Avis Google',
					'menu_slug'  => self::OPTIONS_SLUG,
					'icon_url'   => 'dashicons-star-filled',
					'capability' => 'manage_options',
				)
			);
		}

		acf_add_local_field_group(
			array(
				'key'      => 'group_gpr_settings',
				'title'    => 'Avis Google',
				'fields'   => array(
					array(
						'key'          => 'field_gpr_api_key',
						'label'        => 'Clé API Google Places',
						'name'         => 'gpr_api_key',
						'type'         => 'password',
						'instructions' => 'Clé Google Cloud avec « Places API (New) » activée. Ignorée si la constante ou la variable d’environnement ' . self::KEY_CONSTANT . ' est définie.',
					),
					array(
						'key'           => 'field_gpr_min_rating',
						'label'         => 'Note minimale affichée',
						'name'          => 'gpr_min_rating',
						'type'          => 'number',
						'min'           => 1,
						'max'           => 5,
						'default_value' => 5,
					),
					array(
						'key'           => 'field_gpr_max_reviews',
						'label'         => 'Nombre d’avis affichés par établissement',
						'name'          => 'gpr_max_reviews',
						'type'          => 'number',
						'min'           => 1,
						'max'           => 30,
						'default_value' => 10,
					),
				),
				'location' => array(
					array(
						array( 'param' => 'options_page', 'operator' => '==', 'value' => self::OPTIONS_SLUG ),
					),
				),
			)
		);

		acf_add_local_field_group(
			array(
				'key'      => 'group_gpr_location',
				'title'    => 'Avis Google',
				'fields'   => array(
					array(
						'key'          => 'field_gpr_reviews',
						'label'        => 'Avis clients (saisie manuelle)',
						'name'         => ReviewMerger::FIELD,
						'type'         => 'repeater',
						'layout'       => 'table',
						'button_label' => 'Ajouter un avis',
						'instructions' => 'Avis de réserve : affichés quand la synchronisation est absente ou trop ancienne, et en complément des avis Google. Jamais écrasés par la synchro.',
						'sub_fields'   => array(
							array( 'key' => 'field_gpr_r_name', 'label' => 'Nom', 'name' => 'name', 'type' => 'text' ),
							array( 'key' => 'field_gpr_r_text', 'label' => 'Texte', 'name' => 'text', 'type' => 'textarea', 'rows' => 2 ),
							array( 'key' => 'field_gpr_r_rating', 'label' => 'Note', 'name' => 'rating', 'type' => 'number', 'min' => 1, 'max' => 5 ),
							array( 'key' => 'field_gpr_r_stars', 'label' => 'Étoiles', 'name' => 'stars', 'type' => 'text' ),
							array( 'key' => 'field_gpr_r_date', 'label' => 'Date', 'name' => 'date', 'type' => 'text' ),
							array( 'key' => 'field_gpr_r_link', 'label' => 'Lien', 'name' => 'link', 'type' => 'url' ),
						),
					),
					array(
						'key'          => 'field_gpr_place_id',
						'label'        => 'Fiche Google (Place ID)',
						'name'         => ReviewSync::META_PLACE_ID,
						'type'         => 'text',
						'instructions' => 'Laisser vide : la fiche est trouvée automatiquement (nom + adresse) puis mémorisée.',
					),
					array(
						'key'   => 'field_gpr_address',
						'label' => 'Adresse (pour la recherche Google)',
						'name'  => ReviewSync::META_ADDRESS,
						'type'  => 'text',
					),
				),
				'location' => array(
					array(
						array( 'param' => 'post_type', 'operator' => '==', 'value' => Plugin::post_type() ),
					),
				),
			)
		);
	}
}
