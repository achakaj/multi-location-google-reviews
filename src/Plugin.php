<?php
/**
 * Point d'entrée : assemble les services et branche les hooks WordPress.
 *
 * @package GooglePlacesReviews
 */

namespace GooglePlacesReviews;

use GooglePlacesReviews\Cli\SyncCommand;
use GooglePlacesReviews\Shortcode\ReviewSummary;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {

	/** Type de contenu qui représente un établissement (filtrable). */
	public static function post_type(): string {
		return (string) apply_filters( 'gpr_post_type', 'location' );
	}

	public function boot(): void {
		$settings = new Settings();
		$client   = new PlacesClient( $settings );
		$sync     = new ReviewSync( $client );

		$settings->register();
		( new ReviewMerger( $settings ) )->register();
		( new Scheduler( $settings, $sync ) )->register();
		( new ReviewSummary() )->register();

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'gpr sync', new SyncCommand( $sync ) );
		}
	}
}
