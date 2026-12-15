<?php
/**
 * Puts the active campaign on the website. Nothing is printed when no campaign is on.
 *
 * Places:
 * - Top bar: every page (wp_body_open).
 * - Homepage: the promo hero replaces the page's first section; the on-sale products row follows it.
 * (Done on the finished page HTML, so it works even when Elementor serves cached sections.)
 * - Other pages: a countdown banner right after the page's first section (the hero).
 * - Shop and product category pages: the countdown banner above the products.
 * Checkout, My Account and single product pages only get the top bar.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class YMLK_Promo_Front {

	private static $first_done  = false;
	private static $shop_done   = false;

	public static function init() {
		add_action( 'wp', array( __CLASS__, 'setup' ) );
	}

	public static function setup() {
		if ( is_admin() || wp_doing_ajax() || ! YMLK_Promo_Campaigns::active() ) {
			return;
		}
		$c = YMLK_Promo_Campaigns::active();
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		if ( ! empty( $c['show_topbar'] ) ) {
			add_action( 'wp_body_open', array( __CLASS__, 'topbar' ), 5 );
		}
		add_filter( 'elementor/frontend/the_content', array( __CLASS__, 'elementor_content' ), 20 );
		if ( ! empty( $c['show_shop'] ) && self::is_shop_view() ) {
			if ( defined( 'ASTRA_THEME_VERSION' ) ) {
				add_action( 'astra_content_before', array( __CLASS__, 'shop_banner' ), 20 );
			}
			add_action( 'woocommerce_before_main_content', array( __CLASS__, 'shop_banner' ), 5 );
		}
	}

	public static function body_class( $classes ) {
		$c         = YMLK_Promo_Campaigns::active();
		$classes[] = 'ymlkp-on';
		if ( ! empty( $c['is_preview'] ) ) {
			$classes[] = 'ymlkp-is-preview';
		}
		return $classes;
	}

	public static function assets() {
		$c = YMLK_Promo_Campaigns::active();
		wp_enqueue_style( 'ymlk-promotions', YMLK_PROMO_URL . 'assets/front.css', array(), YMLK_PROMO_VERSION );
		if ( $c['accent'] ) {
			wp_add_inline_style( 'ymlk-promotions', '.ymlkp{--ymlkp-a:' . sanitize_hex_color( $c['accent'] ) . '}' );
		}
		wp_enqueue_script( 'ymlk-promotions', YMLK_PROMO_URL . 'assets/front.js', array(), YMLK_PROMO_VERSION, true );
	}

	/* ---------- where things go ---------- */

	private static function is_shop_view() {
		return function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() );
	}

	/** Pages that get the after-hero banner. */
	private static function is_banner_page() {
		if ( ! is_singular() || is_front_page() ) {
			return false;
		}
		if ( function_exists( 'is_checkout' ) && ( is_checkout() || is_account_page() || is_product() ) ) {
			return false;
		}
		return is_page();
	}

	/**
	 * Top-level element ids of an Elementor page, in order, skipping sections hidden on every device.
	 */
	private static function top_ids( $post_id ) {
		$data = json_decode( (string) get_post_meta( $post_id, '_elementor_data', true ), true );
		$ids  = array();
		foreach ( (array) $data as $el ) {
			if ( empty( $el['id'] ) ) {
				continue;
			}
			$s = isset( $el['settings'] ) ? $el['settings'] : array();
			if ( ! empty( $s['hide_desktop'] ) && ! empty( $s['hide_tablet'] ) && ! empty( $s['hide_mobile'] ) ) {
				continue;
			}
			$ids[] = $el['id'];
		}
		return $ids;
	}

	/** Position where the element with this id starts in the HTML (its opening tag), or false. */
	private static function tag_pos( $html, $id ) {
		$at = strpos( $html, 'data-id="' . $id . '"' );
		if ( false === $at ) {
			return false;
		}
		$open = strrpos( substr( $html, 0, $at ), '<' );
		return false === $open ? false : $open;
	}

	/**
	 * Works on the finished HTML of the page being viewed (so it also works when Elementor serves
	 * cached sections): swaps the first section for the promo hero on the homepage, or adds the
	 * banner right after it on other pages.
	 */
	public static function elementor_content( $html ) {
		if ( self::$first_done || ! is_singular() ) {
			return $html;
		}
		$post_id = (int) get_queried_object_id();
		if ( ! preg_match( '/data-elementor-id="(\d+)"/', $html, $m ) || (int) $m[1] !== $post_id ) {
			return $html; // Header, footer or another template, not the page itself.
		}
		$c     = YMLK_Promo_Campaigns::active();
		$front = is_front_page();
		if ( ! $front && ! ( ! empty( $c['show_pages'] ) && self::is_banner_page() ) ) {
			return $html;
		}
		// Find the first top-level section shown on the page and the one after it.
		$ids   = self::top_ids( $post_id );
		$first = false;
		$next  = false;
		foreach ( $ids as $i => $id ) {
			$pos = self::tag_pos( $html, $id );
			if ( false === $pos ) {
				continue;
			}
			if ( false === $first ) {
				$first = $pos;
				continue;
			}
			$next = $pos;
			break;
		}
		if ( false === $first ) {
			return $html;
		}
		if ( false === $next ) {
			// Only one section: insert before the page wrapper closes.
			$next = strrpos( $html, '</div>' );
			if ( false === $next || $next < $first ) {
				return $html;
			}
		}
		self::$first_done = true;
		if ( $front ) {
			$add = '';
			if ( ! empty( $c['show_flash'] ) ) {
				$add = self::flash( $c );
			}
			if ( ! empty( $c['show_hero'] ) ) {
				return substr( $html, 0, $first ) . self::hero( $c ) . $add . substr( $html, $next );
			}
			return substr( $html, 0, $next ) . $add . substr( $html, $next );
		}
		return substr( $html, 0, $next ) . self::banner( $c ) . substr( $html, $next );
	}

	public static function shop_banner() {
		if ( self::$shop_done ) {
			return;
		}
		self::$shop_done = true;
		echo self::banner( YMLK_Promo_Campaigns::active(), 'ymlkp-banner-wrap--shop' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/* ---------- pieces ---------- */

	private static function link( $c ) {
		if ( $c['button_url'] ) {
			return $c['button_url'];
		}
		return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	}

	private static function end_ts( $c ) {
		return YMLK_Promo_Campaigns::ts( $c['end'] );
	}

	private static function title( $c, $tag, $class ) {
		$h  = trim( (string) $c['headline'] );
		$hl = trim( (string) $c['highlight'] );
		if ( '' === $h && '' === $hl ) {
			return '';
		}
		$html = esc_html( $h );
		if ( '' !== $hl ) {
			$html .= ( '' !== $h ? ' ' : '' ) . '<span class="ymlkp-hl">' . esc_html( $hl ) . '</span>';
		}
		return sprintf( '<%1$s class="%2$s">%3$s</%1$s>', $tag, esc_attr( $class ), $html );
	}

	private static function countdown( $c, $class = '' ) {
		$end = self::end_ts( $c );
		if ( ! $end ) {
			return '';
		}
		$units = array(
			'd' => 'Days',
			'h' => 'Hours',
			'm' => 'Mins',
			's' => 'Secs',
		);
		$out   = '<div class="ymlkp-cd ' . esc_attr( $class ) . '" data-end="' . (int) $end . '" data-live="' . ( empty( $c['is_preview'] ) ? '1' : '0' ) . '" role="timer" aria-label="Time left">';
		foreach ( $units as $u => $label ) {
			$out .= '<div class="ymlkp-cd__u"><b data-u="' . $u . '">00</b><span>' . esc_html( $label ) . '</span></div>';
		}
		return $out . '</div>';
	}

	private static function button( $c, $class = 'ymlkp-btn' ) {
		if ( ! $c['button_text'] ) {
			return '';
		}
		return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( self::link( $c ) ) . '">' . esc_html( $c['button_text'] ) . ' <span aria-hidden="true">→</span></a>';
	}

	private static function badge_text( $c ) {
		$d = trim( (string) $c['discount'] );
		if ( '' === $d ) {
			return '';
		}
		return false === stripos( $d, 'off' ) ? $d . ' Off' : $d;
	}

	public static function topbar() {
		$c   = YMLK_Promo_Campaigns::active();
		$msg = trim( (string) $c['topbar'] );
		if ( '' === $msg ) {
			$msg = trim( $c['headline'] . ' ' . $c['highlight'] );
		}
		$end = self::end_ts( $c );
		?>
		<div class="ymlkp ymlkp-topbar" role="region" aria-label="Promotion">
			<div class="ymlkp-wrap ymlkp-topbar__in">
				<?php if ( $c['eyebrow'] ) : ?><span class="ymlkp-topbar__tag"><?php echo esc_html( $c['eyebrow'] ); ?></span><?php endif; ?>
				<span class="ymlkp-topbar__msg"><?php echo esc_html( $msg ); ?></span>
				<?php if ( $end ) : ?><span class="ymlkp-topbar__cd">Ends in <span class="ymlkp-cd ymlkp-cd--inline" data-end="<?php echo (int) $end; ?>" data-live="<?php echo empty( $c['is_preview'] ) ? '1' : '0'; ?>"><b data-u="d">0</b>d <b data-u="h">0</b>h <b data-u="m">0</b>m</span></span><?php endif; ?>
				<?php if ( $c['button_text'] ) : ?><a class="ymlkp-topbar__link" href="<?php echo esc_url( self::link( $c ) ); ?>"><?php echo esc_html( $c['button_text'] ); ?> →</a><?php endif; ?>
			</div>
		</div>
		<?php
	}

	public static function hero( $c ) {
		$img   = $c['image_id'] ? wp_get_attachment_image( (int) $c['image_id'], 'large', false, array( 'class' => 'ymlkp-hero__img', 'loading' => 'eager', 'fetchpriority' => 'high' ) ) : '';
		$badge = self::badge_text( $c );
		ob_start();
		?>
		<section class="ymlkp ymlkp-hero<?php echo $img ? '' : ' ymlkp-hero--noimg'; ?>">
			<div class="ymlkp-wrap ymlkp-hero__in">
				<div class="ymlkp-hero__copy">
					<?php if ( $c['eyebrow'] ) : ?><p class="ymlkp-eyebrow"><?php echo esc_html( $c['eyebrow'] ); ?></p><?php endif; ?>
					<?php echo self::title( $c, 'h1', 'ymlkp-hero__title' ); // phpcs:ignore ?>
					<?php if ( $c['description'] ) : ?><p class="ymlkp-hero__desc"><?php echo esc_html( $c['description'] ); ?></p><?php endif; ?>
					<?php echo self::countdown( $c, 'ymlkp-cd--hero' ); // phpcs:ignore ?>
					<div class="ymlkp-hero__btns"><?php echo self::button( $c ); // phpcs:ignore ?></div>
				</div>
				<?php if ( $img || $badge ) : ?>
				<div class="ymlkp-hero__media">
					<?php if ( $img ) : ?><div class="ymlkp-hero__frame"><?php echo $img; // phpcs:ignore ?></div><?php endif; ?>
					<?php if ( $badge ) : ?><span class="ymlkp-roundel"><?php echo esc_html( $badge ); ?></span><?php endif; ?>
				</div>
				<?php endif; ?>
			</div>
		</section>
		<?php
		return ob_get_clean();
	}

	public static function banner( $c, $extra = '' ) {
		ob_start();
		?>
		<section class="ymlkp ymlkp-banner-wrap <?php echo esc_attr( $extra ); ?>">
			<div class="ymlkp-wrap">
				<div class="ymlkp-banner">
					<div class="ymlkp-banner__copy">
						<?php if ( $c['eyebrow'] ) : ?><p class="ymlkp-eyebrow ymlkp-eyebrow--dot"><?php echo esc_html( $c['eyebrow'] ); ?></p><?php endif; ?>
						<?php echo self::title( $c, 'h2', 'ymlkp-banner__title' ); // phpcs:ignore ?>
						<?php if ( $c['description'] ) : ?><p class="ymlkp-banner__desc"><?php echo esc_html( $c['description'] ); ?></p><?php endif; ?>
						<?php echo self::button( $c ); // phpcs:ignore ?>
					</div>
					<?php if ( self::end_ts( $c ) ) : ?>
					<div class="ymlkp-banner__timer"><span class="ymlkp-banner__ends">Ends in</span><?php echo self::countdown( $c ); // phpcs:ignore ?></div>
					<?php endif; ?>
				</div>
			</div>
		</section>
		<?php
		return ob_get_clean();
	}

	public static function flash( $c ) {
		$grid = '';
		if ( shortcode_exists( 'products' ) ) {
			$grid = do_shortcode( '[products on_sale="true" limit="10" columns="5" orderby="rand"]' );
			if ( false === strpos( $grid, '<li' ) ) {
				$grid = ''; // No products on sale yet: show the panel only.
			}
		}
		ob_start();
		?>
		<section class="ymlkp ymlkp-flash">
			<div class="ymlkp-wrap">
				<div class="ymlkp-banner ymlkp-banner--flash">
					<div class="ymlkp-banner__copy">
						<p class="ymlkp-eyebrow ymlkp-eyebrow--dot"><?php echo esc_html( $c['eyebrow'] ? $c['eyebrow'] : 'On Sale Now' ); ?></p>
						<?php echo self::title( $c, 'h2', 'ymlkp-banner__title' ); // phpcs:ignore ?>
						<?php if ( $c['description'] ) : ?><p class="ymlkp-banner__desc"><?php echo esc_html( $c['description'] ); ?></p><?php endif; ?>
					</div>
					<?php if ( self::end_ts( $c ) ) : ?>
					<div class="ymlkp-banner__timer"><?php echo self::countdown( $c ); // phpcs:ignore ?></div>
					<?php endif; ?>
				</div>
				<?php if ( $grid ) : ?>
				<div class="ymlkp-flash__grid woocommerce"><?php echo $grid; // phpcs:ignore ?></div>
				<p class="ymlkp-flash__more"><?php echo self::button( $c, 'ymlkp-link' ); // phpcs:ignore ?></p>
				<?php endif; ?>
			</div>
		</section>
		<?php
		return ob_get_clean();
	}
}
