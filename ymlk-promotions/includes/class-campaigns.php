<?php
/**
 * Campaign storage (a private post type) and "which campaign is showing right now".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class YMLK_Promo_Campaigns {

	const CPT = 'ymlk_campaign';

	/** Field keys stored as post meta (prefixed with _ymlkp_). */
	public static function fields() {
		return array(
			'status'      => 'off',      // off | preview | live.
			'eyebrow'     => '',
			'headline'    => '',
			'highlight'   => '',
			'description' => '',
			'discount'    => '',
			'button_text' => 'Shop the Sale',
			'button_url'  => '',
			'start'       => '',         // Y-m-d\TH:i (site time).
			'end'         => '',
			'topbar'      => '',
			'image_id'    => 0,
			'accent'      => '',         // Empty = site's main colour.
			'show_topbar' => 1,
			'show_hero'   => 1,
			'show_flash'  => 1,
			'show_pages'  => 1,
			'show_shop'   => 1,
		);
	}

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/** Who may manage promotions: shop managers and admins. */
	public static function cap() {
		return class_exists( 'WooCommerce' ) ? 'manage_woocommerce' : 'manage_options';
	}

	public static function register() {
		$cap = self::cap();
		register_post_type(
			self::CPT,
			array(
				'labels'          => array(
					'name'               => 'Promotions',
					'singular_name'      => 'Promotion',
					'menu_name'          => 'Promotions',
					'add_new'            => 'Add Campaign',
					'add_new_item'       => 'Add New Campaign',
					'edit_item'          => 'Edit Campaign',
					'new_item'           => 'New Campaign',
					'search_items'       => 'Search Campaigns',
					'not_found'          => 'No campaigns yet.',
					'not_found_in_trash' => 'No campaigns in Trash.',
					'all_items'          => 'All Campaigns',
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'menu_position'   => 56,
				'menu_icon'       => 'dashicons-megaphone',
				'supports'        => array( 'title' ),
				'map_meta_cap'    => false,
				'capabilities'    => array(
					'edit_post'              => $cap,
					'read_post'              => $cap,
					'delete_post'            => $cap,
					'edit_posts'             => $cap,
					'edit_others_posts'      => $cap,
					'edit_published_posts'   => $cap,
					'publish_posts'          => $cap,
					'read_private_posts'     => $cap,
					'delete_posts'           => $cap,
					'delete_others_posts'    => $cap,
					'delete_published_posts' => $cap,
					'create_posts'           => $cap,
				),
				'show_in_rest'    => false,
			)
		);
	}

	/** All saved values for a campaign, with defaults. */
	public static function get( $post_id ) {
		$out = array( 'id' => (int) $post_id, 'name' => get_the_title( $post_id ) );
		foreach ( self::fields() as $key => $default ) {
			$out[ $key ] = metadata_exists( 'post', $post_id, '_ymlkp_' . $key ) ? get_post_meta( $post_id, '_ymlkp_' . $key, true ) : $default;
		}
		return $out;
	}

	/** Site-time string (Y-m-d\TH:i) → Unix timestamp, or 0. */
	public static function ts( $value ) {
		if ( ! $value ) {
			return 0;
		}
		try {
			$dt = new DateTime( str_replace( 'T', ' ', $value ), wp_timezone() );
			return $dt->getTimestamp();
		} catch ( Exception $e ) {
			return 0;
		}
	}

	/** Can the current visitor see campaigns in preview mode? */
	public static function can_preview() {
		return is_user_logged_in() && current_user_can( self::cap() );
	}

	/**
	 * The campaign to show on this request, or null.
	 * Live: shown to everyone between the start and end dates.
	 * Preview: shown only to logged-in admins / shop managers (dates ignored so it can be checked any time).
	 */
	public static function active() {
		static $cache = false;
		if ( false !== $cache ) {
			return $cache;
		}
		$cache = null;
		$ids   = get_posts(
			array(
				'post_type'      => self::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => 20,
				'fields'         => 'ids',
				'meta_key'       => '_ymlkp_status', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => array( 'live', 'preview' ), // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_compare'   => 'IN',
				'orderby'        => 'modified',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);
		$now   = time();
		foreach ( $ids as $id ) {
			$c = self::get( $id );
			if ( 'preview' === $c['status'] ) {
				if ( self::can_preview() ) {
					$c['is_preview'] = true;
					$cache           = $c;
					break;
				}
				continue;
			}
			$start = self::ts( $c['start'] );
			$end   = self::ts( $c['end'] );
			if ( ( $start && $now < $start ) || ( $end && $now > $end ) ) {
				continue;
			}
			$c['is_preview'] = false;
			$cache           = $c;
			break;
		}
		return $cache;
	}
}
