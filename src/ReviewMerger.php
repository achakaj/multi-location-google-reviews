<?php
/**
 * Fusion à l'affichage : avis Google synchronisés + avis manuels.
 *
 * Branché sur acf/load_value du repeater manuel : le thème (ou le page builder) lit
 * simplement ce champ comme d'habitude et reçoit automatiquement la liste fusionnée.
 * Aucun template à modifier. En wp-admin, le champ montre toujours les avis manuels.
 *
 * Règles :
 *   1. avis synchronisés valides d'abord (Google en renvoie 5 au plus), puis avis manuels ;
 *   2. un seul avis par auteur (comparaison sans casse ni accents) ;
 *   3. note >= note minimale réglée ;
 *   4. au plus N avis ;
 *   5. si rien ne passe les filtres, on renvoie les avis manuels tels quels plutôt
 *      qu'une section vide.
 *
 * @package GooglePlacesReviews
 */

namespace GooglePlacesReviews;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ReviewMerger {

	public const FIELD = 'gpr_reviews';

	/** @var Settings */
	private $settings;

	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	public function register(): void {
		add_filter( 'acf/load_value/name=' . self::FIELD, array( $this, 'filter' ), 20, 3 );
	}

	/**
	 * @param mixed      $value   Lignes brutes du repeater (clés = clés de sous-champs ACF).
	 * @param int|string $post_id Établissement.
	 * @param array      $field   Définition du champ.
	 * @return mixed
	 */
	public function filter( $value, $post_id, $field ) {
		if ( ( is_admin() && ! wp_doing_ajax() ) || empty( $field['sub_fields'] ) ) {
			return $value;
		}

		// ACF stocke les lignes par clé de sous-champ (field_xxx), pas par nom.
		$keys = wp_list_pluck( $field['sub_fields'], 'key', 'name' );

		$synced = array();
		foreach ( ReviewSync::active_reviews( (int) $post_id, $this->settings->has_api_key() ) as $r ) {
			$row = array();
			foreach ( $keys as $name => $key ) {
				$row[ $key ] = $r[ $name ] ?? '';
			}
			$synced[] = $row;
		}

		$manual = is_array( $value ) ? array_values( $value ) : array();
		$merged = $this->select(
			array_merge( $synced, $manual ),
			$keys['name'],
			$keys['rating'],
			$this->settings->min_rating(),
			$this->settings->max_reviews()
		);

		return $merged ? $merged : $value;
	}

	/**
	 * Dédoublonne par auteur, filtre par note, limite le nombre. Fonction pure.
	 *
	 * @param array  $rows       Lignes dans l'ordre de priorité.
	 * @param string $name_key   Clé du nom d'auteur.
	 * @param string $rating_key Clé de la note.
	 */
	public function select( array $rows, string $name_key, string $rating_key, int $min, int $max ): array {
		$out  = array();
		$seen = array();
		foreach ( $rows as $row ) {
			$author = strtolower( remove_accents( trim( (string) ( $row[ $name_key ] ?? '' ) ) ) );
			if ( (int) ( $row[ $rating_key ] ?? 0 ) < $min || isset( $seen[ $author ] ) ) {
				continue;
			}
			$seen[ $author ] = true;
			$out[]           = $row;
			if ( count( $out ) >= $max ) {
				break;
			}
		}
		return $out;
	}
}
