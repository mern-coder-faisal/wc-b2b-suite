<?php
/**
 * Custom role definitions.
 *
 * @package WC_B2B_Suite
 */

namespace WC_B2B_Suite;

defined( 'ABSPATH' ) || exit;

/**
 * Manages custom B2B user roles.
 */
class Roles {

	/** Role slugs. */
	const ROLE_B2B_PENDING  = 'b2b_pending';
	const ROLE_B2B_TIER1    = 'b2b_tier1';
	const ROLE_B2B_TIER2    = 'b2b_tier2';

	/** All approved B2B roles. */
	const APPROVED_ROLES = [
		self::ROLE_B2B_TIER1,
		self::ROLE_B2B_TIER2,
	];

	public static function init(): void {
		// Roles are created on activation; nothing to hook at runtime.
	}

	/** Create custom roles — called on plugin activation. */
	public static function create_roles(): void {
		// Pending B2B — awaiting admin approval.
		if ( ! get_role( self::ROLE_B2B_PENDING ) ) {
			add_role(
				self::ROLE_B2B_PENDING,
				__( 'B2B Pending Approval', 'wc-b2b-suite' ),
				[
					'read' => true,
				]
			);
		}

		// B2B Tier 1 — standard wholesale.
		if ( ! get_role( self::ROLE_B2B_TIER1 ) ) {
			add_role(
				self::ROLE_B2B_TIER1,
				__( 'B2B Wholesale (Tier 1)', 'wc-b2b-suite' ),
				[
					'read'           => true,
					'view_wc_prices' => true,
					'place_orders'   => true,
				]
			);
		}

		// B2B Tier 2 — premium wholesale.
		if ( ! get_role( self::ROLE_B2B_TIER2 ) ) {
			add_role(
				self::ROLE_B2B_TIER2,
				__( 'B2B Wholesale (Tier 2)', 'wc-b2b-suite' ),
				[
					'read'           => true,
					'view_wc_prices' => true,
					'place_orders'   => true,
				]
			);
		}
	}

	/** Check whether the given/current user is an approved B2B member. */
	public static function is_approved_b2b( int $user_id = 0 ): bool {
		$user = $user_id ? get_userdata( $user_id ) : wp_get_current_user();
		if ( ! $user || ! $user->exists() ) {
			return false;
		}
		return (bool) array_intersect( self::APPROVED_ROLES, (array) $user->roles );
	}

	/** Check whether the current user is pending. */
	public static function is_pending( int $user_id = 0 ): bool {
		$user = $user_id ? get_userdata( $user_id ) : wp_get_current_user();
		if ( ! $user || ! $user->exists() ) {
			return false;
		}
		return in_array( self::ROLE_B2B_PENDING, (array) $user->roles, true );
	}

	/** Return the pricing tier slug for the current/given user. */
	public static function get_pricing_tier( int $user_id = 0 ): string {
		$user = $user_id ? get_userdata( $user_id ) : wp_get_current_user();
		if ( ! $user || ! $user->exists() ) {
			return '';
		}
		if ( in_array( self::ROLE_B2B_TIER2, (array) $user->roles, true ) ) {
			return 'tier2';
		}
		if ( in_array( self::ROLE_B2B_TIER1, (array) $user->roles, true ) ) {
			return 'tier1';
		}
		return '';
	}
}
