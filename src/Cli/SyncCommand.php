<?php
/**
 * Commande WP-CLI : synchronisation à la demande.
 *
 * @package GooglePlacesReviews
 */

namespace GooglePlacesReviews\Cli;

use GooglePlacesReviews\ReviewSync;
use WP_CLI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SyncCommand {

	/** @var ReviewSync */
	private $sync;

	public function __construct( ReviewSync $sync ) {
		$this->sync = $sync;
	}

	/**
	 * Synchronise les avis Google.
	 *
	 * ## OPTIONS
	 *
	 * [--post=<id>]
	 * : Un seul établissement. Par défaut : tous les établissements publiés.
	 *
	 * ## EXAMPLES
	 *
	 *     wp gpr sync
	 *     wp gpr sync --post=42
	 *
	 * @param array $args  Arguments positionnels.
	 * @param array $assoc Arguments nommés.
	 */
	public function __invoke( $args, $assoc ): void {
		$results = ! empty( $assoc['post'] )
			? array( (int) $assoc['post'] => $this->sync->sync( (int) $assoc['post'] ) )
			: $this->sync->sync_all();

		foreach ( $results as $id => $result ) {
			if ( is_wp_error( $result ) ) {
				WP_CLI::warning( get_the_title( $id ) . ' : ' . $result->get_error_message() );
				continue;
			}
			WP_CLI::log(
				sprintf(
					'%s : %d avis récupérés (note %s, %s avis Google)',
					get_the_title( $id ),
					$result,
					get_post_meta( $id, ReviewSync::META_RATING, true ),
					get_post_meta( $id, ReviewSync::META_COUNT, true )
				)
			);
		}
	}
}
