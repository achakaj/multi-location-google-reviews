<?php
/**
 * Synchro quotidienne par WP-Cron, active seulement quand une clé API est configurée.
 *
 * L'événement se planifie tout seul dès qu'une clé apparaît et se retire dès qu'elle
 * disparaît : rien à faire à l'activation ni à la désactivation de la clé.
 *
 * @package GooglePlacesReviews
 */

namespace GooglePlacesReviews;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Scheduler {

	public const HOOK = 'gpr_daily_sync';

	/** @var Settings */
	private $settings;

	/** @var ReviewSync */
	private $sync;

	public function __construct( Settings $settings, ReviewSync $sync ) {
		$this->settings = $settings;
		$this->sync     = $sync;
	}

	public function register(): void {
		add_action( self::HOOK, array( $this->sync, 'sync_all' ) );
		add_action( 'init', array( $this, 'maybe_schedule' ) );
		register_deactivation_hook( GPR_DIR . '/google-places-reviews.php', array( self::class, 'unschedule' ) );
	}

	public function maybe_schedule(): void {
		$has_key = $this->settings->has_api_key();
		$next    = wp_next_scheduled( self::HOOK );

		if ( $has_key && ! $next ) {
			wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, 'daily', self::HOOK );
		} elseif ( ! $has_key && $next ) {
			wp_unschedule_event( $next, self::HOOK );
		}
	}

	public static function unschedule(): void {
		wp_clear_scheduled_hook( self::HOOK );
	}
}
