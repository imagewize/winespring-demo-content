<?php
/**
 * Seed a WooCommerce store with the interior demo (Winespring Interior child theme).
 *
 * Download the photos first: node scripts/photos.mjs fetch photos.json
 *
 * Usage (from this directory, or give the full path to the file):
 *   wp eval-file seed.php          # create what is missing (idempotent)
 *   wp eval-file seed.php reset    # delete this demo's products and photos, then recreate them
 *
 * On multisite add --url=<subsite url>. Meant for an empty demo site: it also sets the front page,
 * the header menu and WooCommerce's (experimental) color swatch setting.
 */

if ( ! class_exists( 'WooCommerce' ) ) {
	WP_CLI::error( 'WooCommerce must be active.' );
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

// Saving global styles and block markup needs an administrator's capabilities.
$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( $admins ? (int) $admins[0] : 1 );

$reset  = isset( $args[0] ) && 'reset' === $args[0];
$photos = array();
foreach ( json_decode( file_get_contents( __DIR__ . '/photos.json' ), true ) as $p ) {
	$photos[ $p['name'] ] = $p;
}

$cats = array(
	'tableware' => array( 'Tableware', 'pinch-mugs' ),
	'furniture' => array( 'Furniture', 'lounge-chair' ),
	'lighting'  => array( 'Lighting', 'arch-lamp' ),
	'textiles'  => array( 'Textiles', 'linen-cushion-clay' ),
	'decor'     => array( 'Decor', 'bottle-vase' ),
);

$colors = array(
	'Sand'  => '#CDBFA3',
	'Frost' => '#E9ECEA',
	'Flax'  => '#DDD5C4',
	'Clay'  => '#B9783F',
	'Moss'  => '#5F7355',
	'Rust'  => '#A8552F',
);

// slug => name, category, price, sale price, short description, photos, colors ( color => photo ), featured.
$products = array(
	'arch-table-lamp'    => array( 'Arch Table Lamp', 'lighting', 145, null, 'A sculpted ceramic base under a wide linen shade. Soft light, strong silhouette.', array( 'arch-lamp' ), null, true ),
	'dome-lamp'          => array( 'Dome Lamp', 'lighting', 220, 179, 'Brushed brass, turned by hand and lacquered so it keeps its glow.', array( 'dome-lamp' ), null, false ),
	'speckled-cup'       => array( 'Speckled Cup', 'tableware', 24, null, 'A handle-free cup in speckled stoneware, made to be held with both hands.', array( 'speckled-cup-sand', 'speckled-cup-frost' ), array( 'Sand' => 'speckled-cup-sand', 'Frost' => 'speckled-cup-frost' ), true ),
	'garden-tumbler'     => array( 'Garden Tumbler', 'tableware', 28, null, 'Tall, straight-sided and glazed in small batches, so no two are quite the same.', array( 'garden-tumbler-moss', 'garden-tumbler-rust' ), array( 'Moss' => 'garden-tumbler-moss', 'Rust' => 'garden-tumbler-rust' ), true ),
	'pinch-mugs'         => array( 'Pinch Mugs, Set of 4', 'tableware', 88, null, 'Four pinched mugs with an unglazed finish and an easy, uneven rim.', array( 'pinch-mugs', 'pinch-mugs-2' ), null, true ),
	'tide-bowls'         => array( 'Tide Dinner Set', 'tableware', 120, 96, 'Bowls and plates in four layered blues, from shallow water to deep.', array( 'tide-bowls' ), null, false ),
	'kiln-bowls'         => array( 'Kiln Bowls, Set of 5', 'tableware', 75, null, 'Wood-fired bowls with a glaze that pools and darkens toward the foot.', array( 'kiln-bowls' ), null, false ),
	'woven-lounge-chair' => array( 'Woven Lounge Chair', 'furniture', 690, null, 'A low, open frame with a hand-woven seat. Bring your own cushion, or borrow ours.', array( 'lounge-chair' ), null, true ),
	'cane-chair'         => array( 'Cane Chair', 'furniture', 540, 459, 'Solid ash and natural cane, pitched for long evenings.', array( 'cane-chair', 'cane-chair-2' ), null, true ),
	'folding-chair'      => array( 'Folding Chair', 'furniture', 165, null, 'An extra seat you will not want to put away. Folds flat to five centimetres.', array( 'folding-chair', 'folding-chair-2' ), null, false ),
	'tripod-table'       => array( 'Tripod Side Table', 'furniture', 240, null, 'Three legs, one solid top. Steady on old floors.', array( 'tripod-table' ), null, false ),
	'linen-cushion'      => array( 'Linen Cushion', 'textiles', 58, null, 'Stonewashed linen with a feather fill and a hidden zip.', array( 'linen-cushion-clay', 'linen-cushion-natural' ), array( 'Clay' => 'linen-cushion-clay', 'Flax' => 'linen-cushion-natural' ), true ),
	'fringed-throw'      => array( 'Fringed Wool Throw', 'textiles', 130, 98, 'Brushed wool with a knotted fringe, big enough to share.', array( 'fringed-throw', 'fringed-throw-2' ), null, true ),
	'bottle-vase'        => array( 'Bottle Vase', 'decor', 64, null, 'A narrow neck for one good branch. Matte outside, glazed within.', array( 'bottle-vase', 'bottle-vase-2' ), null, false ),
	'ribbed-jug'         => array( 'Ribbed Jug', 'decor', 52, null, 'Fluted porcelain for flowers, water or nothing at all.', array( 'ribbed-jug' ), null, false ),
	'pillar-candles'     => array( 'Pillar Candles', 'decor', 36, null, 'Slow-burning blended wax in three heights, unscented.', array( 'pillar-candles', 'pillar-candles-2' ), null, false ),
);

if ( $reset ) {
	foreach ( array_keys( $products ) as $slug ) {
		// By SKU: get_page_by_path() also matches a photo with the same slug.
		$id = wc_get_product_id_by_sku( 'HOME-' . strtoupper( $slug ) );
		if ( $id ) {
			wc_get_product( $id )->delete( true );
		}
	}
	foreach ( get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_winespring_demo_photo' ) ) as $id ) {
		wp_delete_attachment( $id, true );
	}
}

/**
 * Attachment ID for a demo photo, uploading it once.
 *
 * @param string $name Photo name in photos.json.
 * @return int
 */
$photo = static function ( $name ) use ( $photos ) {
	$found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_winespring_demo_photo', 'meta_value' => $name ) );
	if ( $found ) {
		return $found[0];
	}
	$tmp = wp_tempnam( $name . '.jpg' );
	copy( __DIR__ . "/images/$name.jpg", $tmp );
	$id = media_handle_sideload( array( 'name' => "$name.jpg", 'tmp_name' => $tmp ), 0 );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( "$name: " . $id->get_error_message() );
	}
	update_post_meta( $id, '_winespring_demo_photo', $name );
	update_post_meta( $id, '_wp_attachment_image_alt', ucfirst( (string) $photos[ $name ]['alt'] ) );
	wp_update_post( array( 'ID' => $id, 'post_excerpt' => sprintf( 'Photo by %s on Unsplash', $photos[ $name ]['by'] ) ) );
	return $id;
};

// Color swatches: WooCommerce ships them behind an experimental feature flag.
update_option( 'woocommerce_feature_wc_visual_attribute_enabled', 'yes' );
$attribute_id = wc_attribute_taxonomy_id_by_name( 'color' );
if ( ! $attribute_id ) {
	$attribute_id = wc_create_attribute( array( 'name' => 'Color', 'slug' => 'color', 'type' => 'wc-visual' ) );
	if ( is_wp_error( $attribute_id ) ) {
		WP_CLI::error( $attribute_id->get_error_message() );
	}
}
if ( ! taxonomy_exists( 'pa_color' ) ) {
	register_taxonomy( 'pa_color', array( 'product', 'product_variation' ) );
}
$color_ids = array();
foreach ( $colors as $name => $hex ) {
	$t                  = term_exists( $name, 'pa_color' );
	$t                  = $t ? $t : wp_insert_term( $name, 'pa_color' );
	$color_ids[ $name ] = (int) $t['term_id'];
	update_term_meta( $color_ids[ $name ], 'color', $hex );
}

$cat_ids = array();
$order   = 0;
foreach ( $cats as $slug => $c ) {
	$t                = term_exists( $slug, 'product_cat' );
	$t                = $t ? $t : wp_insert_term( $c[0], 'product_cat', array( 'slug' => $slug ) );
	$cat_ids[ $slug ] = (int) $t['term_id'];
	update_term_meta( $cat_ids[ $slug ], 'thumbnail_id', $photo( $c[1] ) );
	update_term_meta( $cat_ids[ $slug ], 'order', $order++ );
}

foreach ( $products as $slug => $p ) {
	list( $name, $cat, $price, $sale, $short, $images, $variants, $featured ) = $p;
	if ( wc_get_product_id_by_sku( 'HOME-' . strtoupper( $slug ) ) ) {
		continue;
	}
	$ids     = array_map( $photo, $images );
	$product = $variants ? new WC_Product_Variable() : new WC_Product_Simple();
	$product->set_name( $name );
	$product->set_slug( $slug );
	$product->set_status( 'publish' );
	$product->set_short_description( $short );
	$product->set_description( $short . "\n\nThis is a demo product. Use this space for materials, care and the story behind the piece." );
	$product->set_category_ids( array( $cat_ids[ $cat ] ) );
	$product->set_featured( $featured );
	$product->set_sku( 'HOME-' . strtoupper( $slug ) );
	$product->set_image_id( $ids[0] );
	$product->set_gallery_image_ids( array_slice( $ids, 1 ) );
	$product->set_date_created( time() - 60 * DAY_IN_SECONDS );
	if ( $variants ) {
		$a = new WC_Product_Attribute();
		$a->set_id( $attribute_id );
		$a->set_name( 'pa_color' );
		$a->set_options( array_map( static fn( $c ) => $color_ids[ $c ], array_keys( $variants ) ) );
		$a->set_visible( true );
		$a->set_variation( true );
		$product->set_attributes( array( $a ) );
	} else {
		$product->set_regular_price( (string) $price );
		$product->set_sale_price( $sale ? (string) $sale : '' );
	}
	$id = $product->save();
	foreach ( (array) $variants as $color => $image ) {
		$v = new WC_Product_Variation();
		$v->set_parent_id( $id );
		$v->set_attributes( array( 'pa_color' => get_term( $color_ids[ $color ] )->slug ) );
		$v->set_regular_price( (string) $price );
		$v->set_image_id( $photo( $image ) );
		$v->save();
	}
	if ( $variants ) {
		WC_Product_Variable::sync( $id );
	}
	WP_CLI::log( "created $slug" );
}

// Sample reviews, worded as such, so the ratings on the product cards have something to show.
$scores = array( array( 5, 4, 5 ), array( 5, 5 ), array( 4, 5, 4, 5 ), array( 4, 4, 5 ), array( 5 ) );
foreach ( array_keys( $products ) as $n => $slug ) {
	$product = wc_get_product( wc_get_product_id_by_sku( 'HOME-' . strtoupper( $slug ) ) );
	if ( ! $product || $product->get_review_count() ) {
		continue;
	}
	foreach ( $scores[ $n % count( $scores ) ] as $score ) {
		$comment = wp_insert_comment(
			array(
				'comment_post_ID'      => $product->get_id(),
				'comment_author'       => 'Demo customer',
				'comment_author_email' => 'customer@example.test',
				'comment_content'      => 'Sample review for this demo store.',
				'comment_type'         => 'review',
				'comment_approved'     => 1,
			)
		);
		update_comment_meta( $comment, 'rating', $score );
	}
	$product->set_reviews_allowed( true );
	$product->set_rating_counts( WC_Comments::get_rating_counts_for_product( $product ) );
	$product->set_average_rating( WC_Comments::get_average_rating_for_product( $product ) );
	$product->set_review_count( WC_Comments::get_review_count_for_product( $product ) );
	$product->save();
}

// The home pattern takes its hero, story and mood photos from these three places.
set_post_thumbnail( wc_get_page_id( 'shop' ), $photo( 'hero' ) );

$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( 'winespring-interior/home' );
if ( $pattern ) {
	$content = $pattern['content'];
	$home    = get_page_by_path( 'home' );
	$swap    = array(
		'story' => $photo( 'story' ),
		'mood'  => $photo( 'table-setting' ),
	);
	foreach ( $swap as $slot => $id ) {
		// Fill the pattern's empty photo slots the way the editor would when a photo is picked.
		$url     = wp_get_attachment_image_url( $id, 'full' );
		$content = preg_replace_callback(
			'/<!-- wp:cover (\{[^\n]*"className":"[^"]*winespring-photo' . preg_quote( '\\u002d\\u002d' ) . $slot . '[^\n]*\}) -->\n(<div class="[^"]*"[^>]*>)<span/',
			static function ( $m ) use ( $id, $url ) {
				$attrs = array_merge( array( 'url' => $url, 'id' => $id ), json_decode( $m[1], true ) );
				return '<!-- wp:cover ' . serialize_block_attributes( $attrs ) . " -->\n" . $m[2] .
					'<img class="wp-block-cover__image-background wp-image-' . $id . '" alt="" src="' . esc_url( $url ) . '" data-object-fit="cover"/><span';
			},
			$content
		);
	}
	$home_id = wp_insert_post(
		wp_slash(
			array(
				'ID'            => $home ? $home->ID : 0,
				'post_type'     => 'page',
				'post_status'   => 'publish',
				'post_title'    => 'Home',
				'post_name'     => 'home',
				'post_content'  => $content,
				'page_template' => 'page-overlay-header',
			)
		)
	);
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $home_id );
}

// Header menu: Shop as a mega menu (with Aludra), plus three categories.
$links = class_exists( 'WP_Block_Type_Registry' ) && WP_Block_Type_Registry::get_instance()->is_registered( 'aludra/mega-menu' )
	? '<!-- wp:aludra/mega-menu {"label":"Shop","menuSlug":"menu-shop","useFullWidth":true,"panelBorderRadius":0,"panelBoxShadow":"none"} /-->'
	: '<!-- wp:navigation-link {"label":"Shop","url":"' . esc_url( wc_get_page_permalink( 'shop' ) ) . '","kind":"custom"} /-->';
foreach ( array( 'furniture', 'lighting', 'tableware' ) as $slug ) {
	$links .= '<!-- wp:navigation-link {"label":"' . $cats[ $slug ][0] . '","type":"product_cat","id":' . $cat_ids[ $slug ] . ',"url":"' . esc_url( get_term_link( $cat_ids[ $slug ] ) ) . '","kind":"taxonomy"} /-->';
}
$nav = get_page_by_path( 'demo-menu', OBJECT, 'wp_navigation' );
wp_insert_post(
	wp_slash(
		array(
			'ID'           => $nav ? $nav->ID : 0,
			'post_type'    => 'wp_navigation',
			'post_status'  => 'publish',
			'post_title'   => 'Demo menu',
			'post_name'    => 'demo-menu',
			'post_content' => $links,
		)
	)
);

update_option( 'woocommerce_coming_soon', 'no' );
update_option( 'blogdescription', 'Considered pieces for everyday rooms' );
WP_CLI::success( 'Interior demo ready.' );
