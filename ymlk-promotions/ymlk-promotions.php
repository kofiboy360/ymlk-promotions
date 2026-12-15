<?php
/**
 * Plugin Name: YMLK Promotions
 * Description: Seasonal sale campaigns without touching page builders. Create a campaign (Christmas, New Year, Mother's Day…), fill in the text, dates and hero image, and switch it on: a top bar, a homepage promo hero with countdown, an on-sale products row and countdown banners appear across the site. Switch it off and the site goes back to normal. Never changes prices. Developed by YMLK Technologies.
 * Version: 1.0.0
 * Author: YMLK Technologies
 * Author URI: https://ymlktechnologies.com
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: ymlk-promotions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'YMLK_PROMO_VERSION', '1.0.0' );
define( 'YMLK_PROMO_FILE', __FILE__ );
define( 'YMLK_PROMO_URL', plugin_dir_url( __FILE__ ) );

require_once __DIR__ . '/includes/class-updater.php';
require_once __DIR__ . '/includes/class-campaigns.php';
require_once __DIR__ . '/includes/class-admin.php';
require_once __DIR__ . '/includes/class-front.php';

YMLK_PROMO_GH_Updater::init( __FILE__, YMLK_PROMO_VERSION );
YMLK_Promo_Campaigns::init();
YMLK_Promo_Admin::init();
YMLK_Promo_Front::init();
