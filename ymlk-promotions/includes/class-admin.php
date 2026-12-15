<?php
/**
 * The campaign edit screen: one simple form, no page builder needed.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class YMLK_Promo_Admin {

	public static function init() {
		add_action( 'add_meta_boxes_' . YMLK_Promo_Campaigns::CPT, array( __CLASS__, 'boxes' ) );
		add_action( 'save_post_' . YMLK_Promo_Campaigns::CPT, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'manage_' . YMLK_Promo_Campaigns::CPT . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . YMLK_Promo_Campaigns::CPT . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );
		add_filter( 'post_updated_messages', array( __CLASS__, 'messages' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 90 );
	}

	public static function title_placeholder( $text, $post ) {
		return YMLK_Promo_Campaigns::CPT === $post->post_type ? 'Campaign name, e.g. Christmas Sale (only you see this)' : $text;
	}

	public static function assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || YMLK_Promo_Campaigns::CPT !== $screen->post_type ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'ymlk-promo-admin', YMLK_PROMO_URL . 'assets/admin.css', array(), YMLK_PROMO_VERSION );
		wp_enqueue_script( 'ymlk-promo-admin', YMLK_PROMO_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), YMLK_PROMO_VERSION, true );
	}

	public static function boxes() {
		add_meta_box( 'ymlkp_main', 'Campaign', array( __CLASS__, 'box_main' ), null, 'normal', 'high' );
		add_meta_box( 'ymlkp_status', 'Show on the website', array( __CLASS__, 'box_status' ), null, 'side', 'high' );
		add_meta_box( 'ymlkp_places', 'Where it shows', array( __CLASS__, 'box_places' ), null, 'side', 'default' );
	}

	private static function val( $c, $k ) {
		return isset( $c[ $k ] ) ? $c[ $k ] : '';
	}

	public static function box_status( $post ) {
		$c = YMLK_Promo_Campaigns::get( $post->ID );
		wp_nonce_field( 'ymlkp_save', 'ymlkp_nonce' );
		$opts = array(
			'off'     => array( 'Off', 'Hidden from everyone.' ),
			'preview' => array( 'Preview', 'Only you and other admins / shop managers see it while logged in. Visitors see the normal site.' ),
			'live'    => array( 'On (live)', 'Everyone sees it between the start and end dates. It switches itself off after the end date.' ),
		);
		echo '<div class="ymlkp-status">';
		foreach ( $opts as $k => $o ) {
			printf(
				'<label class="ymlkp-status__opt ymlkp-status__opt--%1$s"><input type="radio" name="ymlkp[status]" value="%1$s" %2$s> <strong>%3$s</strong><span>%4$s</span></label>',
				esc_attr( $k ),
				checked( $c['status'], $k, false ),
				esc_html( $o[0] ),
				esc_html( $o[1] )
			);
		}
		echo '</div><p class="description">Only one campaign can be on at a time. Turning this one on turns any other campaign off. Product prices are never changed by this plugin.</p>';
	}

	public static function box_places( $post ) {
		$c      = YMLK_Promo_Campaigns::get( $post->ID );
		$places = array(
			'show_topbar' => 'Top bar on every page',
			'show_hero'   => 'Homepage promo hero (replaces the normal hero while on)',
			'show_flash'  => 'Homepage on-sale products row',
			'show_pages'  => 'Countdown banner under the hero on other pages',
			'show_shop'   => 'Countdown banner on shop and category pages',
		);
		foreach ( $places as $k => $label ) {
			printf(
				'<p><label><input type="checkbox" name="ymlkp[%1$s]" value="1" %2$s> %3$s</label></p>',
				esc_attr( $k ),
				checked( (int) $c[ $k ], 1, false ),
				esc_html( $label )
			);
		}
	}

	public static function box_main( $post ) {
		$c   = YMLK_Promo_Campaigns::get( $post->ID );
		$img = $c['image_id'] ? wp_get_attachment_image_url( (int) $c['image_id'], 'medium' ) : '';
		?>
		<div class="ymlkp-form">
			<div class="ymlkp-row">
				<label for="ymlkp_eyebrow">Small label above the headline</label>
				<input type="text" id="ymlkp_eyebrow" name="ymlkp[eyebrow]" value="<?php echo esc_attr( $c['eyebrow'] ); ?>" placeholder="e.g. Christmas Sale · Online & In Store">
			</div>
			<div class="ymlkp-grid">
				<div class="ymlkp-row">
					<label for="ymlkp_headline">Headline</label>
					<input type="text" id="ymlkp_headline" name="ymlkp[headline]" value="<?php echo esc_attr( $c['headline'] ); ?>" placeholder="e.g. Christmas Deals:">
				</div>
				<div class="ymlkp-row">
					<label for="ymlkp_highlight">Highlighted words (shown in colour after the headline)</label>
					<input type="text" id="ymlkp_highlight" name="ymlkp[highlight]" value="<?php echo esc_attr( $c['highlight'] ); ?>" placeholder="e.g. 10% Off Everything">
				</div>
			</div>
			<div class="ymlkp-row">
				<label for="ymlkp_description">Description</label>
				<textarea id="ymlkp_description" name="ymlkp[description]" rows="3" placeholder="e.g. Every bottle, jar and accessory is 10% off until 26 December."><?php echo esc_textarea( $c['description'] ); ?></textarea>
			</div>
			<div class="ymlkp-grid ymlkp-grid--3">
				<div class="ymlkp-row">
					<label for="ymlkp_discount">Discount badge</label>
					<input type="text" id="ymlkp_discount" name="ymlkp[discount]" value="<?php echo esc_attr( $c['discount'] ); ?>" placeholder="e.g. 10% or Up to 30%">
					<span class="description">Display only. Prices are set on the products.</span>
				</div>
				<div class="ymlkp-row">
					<label for="ymlkp_button_text">Button text</label>
					<input type="text" id="ymlkp_button_text" name="ymlkp[button_text]" value="<?php echo esc_attr( $c['button_text'] ); ?>">
				</div>
				<div class="ymlkp-row">
					<label for="ymlkp_button_url">Button link</label>
					<input type="url" id="ymlkp_button_url" name="ymlkp[button_url]" value="<?php echo esc_attr( $c['button_url'] ); ?>" placeholder="<?php echo esc_attr( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) ); ?>">
					<span class="description">Leave empty to link to the shop.</span>
				</div>
			</div>
			<div class="ymlkp-grid">
				<div class="ymlkp-row">
					<label for="ymlkp_start">Starts</label>
					<input type="datetime-local" id="ymlkp_start" name="ymlkp[start]" value="<?php echo esc_attr( $c['start'] ); ?>">
				</div>
				<div class="ymlkp-row">
					<label for="ymlkp_end">Ends (the countdowns count down to this)</label>
					<input type="datetime-local" id="ymlkp_end" name="ymlkp[end]" value="<?php echo esc_attr( $c['end'] ); ?>">
				</div>
			</div>
			<div class="ymlkp-row">
				<label for="ymlkp_topbar">Top bar message</label>
				<input type="text" id="ymlkp_topbar" name="ymlkp[topbar]" value="<?php echo esc_attr( $c['topbar'] ); ?>" placeholder="e.g. 10% off all products · 15 – 26 December">
			</div>
			<div class="ymlkp-grid">
				<div class="ymlkp-row">
					<label>Hero image</label>
					<div class="ymlkp-image">
						<div class="ymlkp-image__preview"><?php echo $img ? '<img src="' . esc_url( $img ) . '" alt="">' : '<span>No image</span>'; ?></div>
						<input type="hidden" name="ymlkp[image_id]" class="ymlkp-image__id" value="<?php echo esc_attr( (int) $c['image_id'] ); ?>">
						<button type="button" class="button ymlkp-image__pick">Choose image</button>
						<button type="button" class="button-link ymlkp-image__remove"<?php echo $img ? '' : ' style="display:none"'; ?>>Remove</button>
					</div>
				</div>
				<div class="ymlkp-row">
					<label for="ymlkp_accent">Campaign colour</label>
					<input type="text" id="ymlkp_accent" name="ymlkp[accent]" class="ymlkp-color" value="<?php echo esc_attr( $c['accent'] ); ?>" data-default-color="">
					<span class="description">Leave empty to use the website's own main colour.</span>
				</div>
			</div>
		</div>
		<?php
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['ymlkp_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ymlkp_nonce'] ) ), 'ymlkp_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( YMLK_Promo_Campaigns::cap() ) ) {
			return;
		}
		$in = isset( $_POST['ymlkp'] ) && is_array( $_POST['ymlkp'] ) ? wp_unslash( $_POST['ymlkp'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		foreach ( YMLK_Promo_Campaigns::fields() as $key => $default ) {
			$raw = isset( $in[ $key ] ) ? $in[ $key ] : '';
			switch ( $key ) {
				case 'status':
					$v = in_array( $raw, array( 'off', 'preview', 'live' ), true ) ? $raw : 'off';
					break;
				case 'description':
					$v = sanitize_textarea_field( $raw );
					break;
				case 'button_url':
					$v = esc_url_raw( $raw );
					break;
				case 'image_id':
					$v = absint( $raw );
					break;
				case 'accent':
					$v = sanitize_hex_color( $raw ) ? sanitize_hex_color( $raw ) : '';
					break;
				case 'start':
				case 'end':
					$v = preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', (string) $raw ) ? $raw : '';
					break;
				default:
					$v = 0 === strpos( $key, 'show_' ) ? ( empty( $raw ) ? 0 : 1 ) : sanitize_text_field( $raw );
			}
			update_post_meta( $post_id, '_ymlkp_' . $key, $v );
		}
		// Only one campaign can be on (preview or live) at a time.
		$status = get_post_meta( $post_id, '_ymlkp_status', true );
		if ( in_array( $status, array( 'preview', 'live' ), true ) ) {
			$others = get_posts(
				array(
					'post_type'      => YMLK_Promo_Campaigns::CPT,
					'post_status'    => 'any',
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'exclude'        => array( $post_id ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams
					'meta_key'       => '_ymlkp_status', // phpcs:ignore WordPress.DB.SlowDBQuery
					'meta_value'     => array( 'preview', 'live' ), // phpcs:ignore WordPress.DB.SlowDBQuery
					'meta_compare'   => 'IN',
				)
			);
			foreach ( $others as $other ) {
				update_post_meta( $other, '_ymlkp_status', 'off' );
			}
		}
		self::purge_caches();
	}

	/** Clear page caches so the change shows straight away. */
	public static function purge_caches() {
		do_action( 'litespeed_purge_all' );
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
		}
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}
	}

	public static function columns( $cols ) {
		$new = array();
		foreach ( $cols as $k => $v ) {
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['ymlkp_status'] = 'Showing';
				$new['ymlkp_dates']  = 'Dates';
			}
		}
		unset( $new['date'] );
		return $new;
	}

	public static function column( $col, $post_id ) {
		$c = YMLK_Promo_Campaigns::get( $post_id );
		if ( 'ymlkp_status' === $col ) {
			$labels = array(
				'off'     => 'Off',
				'preview' => 'Preview (admins only)',
				'live'    => 'On (live)',
			);
			printf( '<span class="ymlkp-pill ymlkp-pill--%1$s">%2$s</span>', esc_attr( $c['status'] ), esc_html( $labels[ $c['status'] ] ?? 'Off' ) );
		}
		if ( 'ymlkp_dates' === $col ) {
			$fmt = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
			$s   = YMLK_Promo_Campaigns::ts( $c['start'] );
			$e   = YMLK_Promo_Campaigns::ts( $c['end'] );
			echo esc_html( ( $s ? wp_date( $fmt, $s ) : 'Any time' ) . ' → ' . ( $e ? wp_date( $fmt, $e ) : 'no end date' ) );
		}
	}

	public static function messages( $messages ) {
		$m = array( 1 => 'Campaign saved.', 4 => 'Campaign saved.', 6 => 'Campaign saved.', 7 => 'Campaign saved.', 10 => 'Campaign draft saved.' );
		$messages[ YMLK_Promo_Campaigns::CPT ] = $m + ( $messages['post'] ?? array() );
		return $messages;
	}

	/** A reminder on the campaign screens about what is currently showing. */
	public static function notice() {
		$screen = get_current_screen();
		if ( ! $screen || YMLK_Promo_Campaigns::CPT !== $screen->post_type ) {
			return;
		}
		$on = get_posts(
			array(
				'post_type'      => YMLK_Promo_Campaigns::CPT,
				'posts_per_page' => 1,
				'meta_key'       => '_ymlkp_status', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => array( 'preview', 'live' ), // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_compare'   => 'IN',
			)
		);
		if ( ! $on ) {
			echo '<div class="notice notice-info"><p><strong>No campaign is on.</strong> Visitors see the normal website.</p></div>';
			return;
		}
		$c   = YMLK_Promo_Campaigns::get( $on[0]->ID );
		$msg = 'preview' === $c['status']
			? sprintf( '<strong>%s</strong> is in <strong>Preview</strong>: only admins and shop managers see it while logged in. <a href="%s" target="_blank">View the website</a>', esc_html( $c['name'] ), esc_url( home_url( '/' ) ) )
			: sprintf( '<strong>%s</strong> is <strong>On</strong> for everyone during its dates. <a href="%s" target="_blank">View the website</a>', esc_html( $c['name'] ), esc_url( home_url( '/' ) ) );
		echo '<div class="notice notice-success"><p>' . wp_kses_post( $msg ) . '</p></div>';
	}

	/** "Promotion preview" flag in the admin bar so it's clear visitors don't see it yet. */
	public static function admin_bar( $bar ) {
		if ( is_admin() ) {
			return;
		}
		$c = YMLK_Promo_Campaigns::active();
		if ( ! $c || empty( $c['is_preview'] ) ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => 'ymlkp-preview',
				'title' => 'Promotion preview: ' . esc_html( $c['name'] ) . ' (visitors can’t see this)',
				'href'  => admin_url( 'post.php?post=' . (int) $c['id'] . '&action=edit' ),
				'meta'  => array( 'class' => 'ymlkp-adminbar-preview' ),
			)
		);
	}
}
