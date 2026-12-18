<?php
/**
 * Plugin Name: E-Commerce Product Catalogue and Shopping Cart
 * Description: React-powered product catalogue with search, filters, product details and a shopping cart. Shortcodes: [ecommerce_home], [ecommerce_catalogue], [ecommerce_dashboard].
 * Version: 2.2.0
 * Author: Student Project
 */
if ( ! defined( 'ABSPATH' ) ) exit;

define( 'ECC_URL', plugin_dir_url( __FILE__ ) );
define( 'ECC_DIR', plugin_dir_path( __FILE__ ) );
define( 'ECC_VER', '2.2.0' );

/* ---------- 1. Products: custom post type, categories and product fields ---------- */
add_action( 'init', function () {
	register_post_type( 'ecc_product', [
		'labels'       => [ 'name' => 'Products', 'singular_name' => 'Product', 'add_new_item' => 'Add New Product' ],
		'public'       => true,
		'show_in_rest' => true,
		'menu_icon'    => 'dashicons-cart',
		'supports'     => [ 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields' ],
	] );
	register_taxonomy( 'ecc_category', 'ecc_product', [
		'label' => 'Product Categories', 'hierarchical' => true, 'show_in_rest' => true,
	] );
	$auth = function () { return current_user_can( 'edit_posts' ); };
	$to_float = function ( $v ) { return (float) $v; };
	$to_int   = function ( $v ) { return (int) $v; };
	$fields = [
		'ecc_price' => [ 'number', $to_float ], 'ecc_old_price' => [ 'number', $to_float ],
		'ecc_rating' => [ 'number', $to_float ], 'ecc_stock' => [ 'integer', $to_int ],
		'ecc_brand' => [ 'string', 'sanitize_text_field' ], 'ecc_sku' => [ 'string', 'sanitize_text_field' ],
		'ecc_icon' => [ 'string', 'sanitize_text_field' ], 'ecc_image' => [ 'string', 'sanitize_text_field' ],
		'ecc_features' => [ 'string', 'sanitize_textarea_field' ], 'ecc_specs' => [ 'string', 'sanitize_textarea_field' ],
	];
	foreach ( $fields as $key => $f ) {
		register_post_meta( 'ecc_product', $key, [
			'type' => $f[0], 'single' => true, 'show_in_rest' => true,
			'sanitize_callback' => $f[1], 'auth_callback' => $auth,
		] );
	}
} );

/* Product details box in the editor */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'ecc_details_box', 'Product Details', function ( $post ) {
		wp_nonce_field( 'ecc_save', 'ecc_nonce' );
		$g = function ( $k ) use ( $post ) { return get_post_meta( $post->ID, $k, true ); };
		$in = function ( $k, $label, $type = 'text' ) use ( $g ) {
			echo '<p><label><strong>' . esc_html( $label ) . '</strong><br><input type="' . esc_attr( $type ) . '" step="any" name="' . esc_attr( $k ) . '" value="' . esc_attr( $g( $k ) ) . '" style="width:100%"></label></p>';
		};
		$in( 'ecc_price', 'Price (sale price)', 'number' );
		$in( 'ecc_old_price', 'MRP (old price, optional)', 'number' );
		$in( 'ecc_brand', 'Brand' );
		$in( 'ecc_sku', 'SKU' );
		$in( 'ecc_rating', 'Rating (0 to 5)', 'number' );
		$in( 'ecc_stock', 'Stock quantity', 'number' );
		echo '<p><label><strong>Key features</strong> (one per line)<br><textarea name="ecc_features" rows="4" style="width:100%">' . esc_textarea( $g( 'ecc_features' ) ) . '</textarea></label></p>';
		echo '<p><label><strong>Specifications</strong> (one per line, as Name: Value)<br><textarea name="ecc_specs" rows="4" style="width:100%">' . esc_textarea( $g( 'ecc_specs' ) ) . '</textarea></label></p>';
	}, 'ecc_product', 'normal', 'high' );
} );

add_action( 'save_post_ecc_product', function ( $post_id ) {
	if ( ! isset( $_POST['ecc_nonce'] ) || ! wp_verify_nonce( $_POST['ecc_nonce'], 'ecc_save' ) ) return;
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! current_user_can( 'edit_post', $post_id ) ) return;
	foreach ( [ 'ecc_price', 'ecc_old_price', 'ecc_rating' ] as $k ) if ( isset( $_POST[ $k ] ) ) update_post_meta( $post_id, $k, floatval( $_POST[ $k ] ) );
	if ( isset( $_POST['ecc_stock'] ) ) update_post_meta( $post_id, 'ecc_stock', intval( $_POST['ecc_stock'] ) );
	foreach ( [ 'ecc_brand', 'ecc_sku' ] as $k ) if ( isset( $_POST[ $k ] ) ) update_post_meta( $post_id, $k, sanitize_text_field( $_POST[ $k ] ) );
	foreach ( [ 'ecc_features', 'ecc_specs' ] as $k ) if ( isset( $_POST[ $k ] ) ) update_post_meta( $post_id, $k, sanitize_textarea_field( $_POST[ $k ] ) );
} );

/* ---------- 2. Shortcode that mounts the React app ---------- */
function ecc_enqueue_app() {
	wp_enqueue_style( 'ecc-style', ECC_URL . 'assets/shop.css', [], ECC_VER );
	wp_enqueue_script( 'ecc-app', ECC_URL . 'assets/shop.js', [ 'wp-element' ], ECC_VER, true );
	wp_localize_script( 'ecc-app', 'ECC_CONFIG', [
		'restUrl'  => esc_url_raw( rest_url( 'wp/v2/ecc_product' ) ),
		'imgUrl'   => ECC_URL . 'assets/images/',
		'currency' => apply_filters( 'ecc_currency_symbol', '₹' ),
	] );
}
add_shortcode( 'ecommerce_catalogue', function () {
	ecc_enqueue_app();
	return '<div id="ecc-root"><p>Loading shop…</p></div>';
} );

add_shortcode( 'ecommerce_dashboard', function () {
	ecc_enqueue_app();
	return '<div id="ecc-dash-root"><p>Loading dashboard…</p></div>';
} );

function ecc_page_url( $slug ) {
	$pg = get_page_by_path( $slug );
	return $pg ? get_permalink( $pg ) : home_url( '/' . $slug . '/' );
}
function ecc_product_img( $p ) {
	$img = get_the_post_thumbnail_url( $p, 'medium' );
	if ( ! $img && get_post_meta( $p->ID, 'ecc_image', true ) ) $img = ECC_URL . 'assets/images/' . get_post_meta( $p->ID, 'ecc_image', true );
	return $img;
}
function ecc_cat_icon( $name ) {
	$icons = [ 'Electronics' => '🎧', 'Fashion' => '👕', 'Home & Kitchen' => '🏠', 'Books & Stationery' => '📚', 'Sports & Fitness' => '🏋️' ];
	return isset( $icons[ $name ] ) ? $icons[ $name ] : '🛍️';
}
function ecc_card_html( $p ) {
	$shop  = ecc_page_url( 'shop' );
	$cur   = apply_filters( 'ecc_currency_symbol', '₹' );
	$price = (float) get_post_meta( $p->ID, 'ecc_price', true );
	$old   = (float) get_post_meta( $p->ID, 'ecc_old_price', true );
	$rate  = (float) get_post_meta( $p->ID, 'ecc_rating', true );
	$off   = $old > $price ? round( ( 1 - $price / $old ) * 100 ) : 0;
	$img   = ecc_product_img( $p );
	$h  = '<a class="ecc-pcard" href="' . esc_url( add_query_arg( 'view', $p->ID, $shop ) ) . '">';
	$h .= '<div class="ecc-pimg">' . ( $off ? '<span class="ecc-badge">' . $off . '% OFF</span>' : '' ) . ( $img ? '<img src="' . esc_url( $img ) . '" alt="' . esc_attr( $p->post_title ) . '" loading="lazy">' : '' ) . '</div>';
	$h .= '<h3>' . esc_html( $p->post_title ) . '</h3>';
	if ( $rate ) $h .= '<div class="ecc-stars">' . esc_html( str_repeat( '★', (int) round( $rate ) ) . str_repeat( '☆', 5 - (int) round( $rate ) ) ) . ' <span>' . esc_html( number_format( $rate, 1 ) ) . '</span></div>';
	$h .= '<div class="ecc-price"><strong>' . esc_html( $cur . number_format( $price, 2 ) ) . '</strong>' . ( $old > $price ? '<s>' . esc_html( $cur . number_format( $old, 2 ) ) . '</s>' : '' ) . '</div>';
	$h .= '<span class="ecc-pbtn">View product</span></a>';
	return $h;
}

add_shortcode( 'ecommerce_home', function () {
	$shop  = ecc_page_url( 'shop' );
	$all   = get_posts( [ 'post_type' => 'ecc_product', 'numberposts' => -1 ] );
	$off   = function ( $p ) { $pr = (float) get_post_meta( $p->ID, 'ecc_price', true ); $o = (float) get_post_meta( $p->ID, 'ecc_old_price', true ); return $o > $pr ? 1 - $pr / $o : 0; };
	$rate  = function ( $p ) { return (float) get_post_meta( $p->ID, 'ecc_rating', true ); };
	$deals = $all; usort( $deals, function ( $a, $b ) use ( $off ) { return $off( $b ) <=> $off( $a ); } );
	$top   = $all;  usort( $top, function ( $a, $b ) use ( $rate ) { return $rate( $b ) <=> $rate( $a ); } );
	$new   = get_posts( [ 'post_type' => 'ecc_product', 'numberposts' => 8, 'orderby' => 'date', 'order' => 'DESC' ] );
	$grid  = function ( $list, $n ) { $o = '<div class="ecc-pgrid">'; foreach ( array_slice( $list, 0, $n ) as $p ) $o .= ecc_card_html( $p ); return $o . '</div>'; };
	$slides = [
		[ 'slide1.jpg', 'Electronics Mega Sale', 'Headphones, smart watches, speakers and power banks. Up to 40% off.', 'Electronics' ],
		[ 'slide2.jpg', 'New Season Fashion', 'Shoes, backpacks, tees and sunglasses for every day.', 'Fashion' ],
		[ 'slide3.jpg', 'Home, Kitchen and Fitness', 'Upgrade your home and your workout with deals you will love.', 'Home & Kitchen' ],
	];
	ob_start();
	echo '<section class="ecc-slider" id="ecc-slider">';
	foreach ( $slides as $i => $sl ) {
		echo '<div class="ecc-slide' . ( 0 === $i ? ' is-active' : '' ) . '" style="background-image:url(' . esc_url( ECC_URL . 'assets/banners/' . $sl[0] ) . ')"><div class="ecc-container"><div class="ecc-slide-text"><span class="ecc-eyebrow">Limited time offer</span><h1>' . esc_html( $sl[1] ) . '</h1><p>' . esc_html( $sl[2] ) . '</p><a class="ecc-cta" href="' . esc_url( add_query_arg( 'cat', rawurlencode( $sl[3] ), $shop ) ) . '">Shop now →</a></div></div></div>';
	}
	echo '<button class="ecc-arrow ecc-prev" aria-label="Previous">‹</button><button class="ecc-arrow ecc-next" aria-label="Next">›</button><div class="ecc-dots"></div></section>';

	echo '<div class="ecc-container"><div class="ecc-perks"><div>🚚 <b>Free delivery</b><small>on orders over ₹999</small></div><div>🔒 <b>Secure payment</b><small>100% protected</small></div><div>↩️ <b>Easy returns</b><small>within 7 days</small></div><div>🎧 <b>24/7 support</b><small>always here to help</small></div></div>';

	echo '<h2 class="ecc-h2">Shop by category</h2><div class="ecc-cats">';
	$terms = get_terms( [ 'taxonomy' => 'ecc_category', 'hide_empty' => true ] );
	if ( ! is_wp_error( $terms ) ) foreach ( $terms as $t )
		echo '<a class="ecc-cat-card" href="' . esc_url( add_query_arg( 'cat', rawurlencode( $t->name ), $shop ) ) . '"><span class="ecc-cat-icon">' . esc_html( ecc_cat_icon( $t->name ) ) . '</span><strong>' . esc_html( $t->name ) . '</strong><small>' . intval( $t->count ) . ' products</small></a>';
	echo '</div>';

	echo '<div class="ecc-section-head"><h2 class="ecc-h2">🔥 Deals of the day</h2><a href="' . esc_url( $shop ) . '">View all →</a></div>' . $grid( $deals, 4 );

	echo '<div class="ecc-promos"><a class="ecc-promo" style="background-image:url(' . esc_url( ECC_URL . 'assets/banners/promo1.jpg' ) . ')" href="' . esc_url( add_query_arg( 'cat', rawurlencode( 'Home & Kitchen' ), $shop ) ) . '"><span>Up to 40% off</span><b>Home &amp; Kitchen</b></a><a class="ecc-promo" style="background-image:url(' . esc_url( ECC_URL . 'assets/banners/promo2.jpg' ) . ')" href="' . esc_url( add_query_arg( 'cat', rawurlencode( 'Books & Stationery' ), $shop ) ) . '"><span>Back to study</span><b>Books &amp; Stationery</b></a></div>';

	echo '<div class="ecc-section-head"><h2 class="ecc-h2">⭐ Top rated products</h2><a href="' . esc_url( $shop ) . '">View all →</a></div>' . $grid( $top, 4 );
	echo '<div class="ecc-section-head"><h2 class="ecc-h2">🆕 New arrivals</h2><a href="' . esc_url( $shop ) . '">View all →</a></div>' . $grid( $new, 8 );

	echo '<div class="ecc-news"><div><h3>Get 10% off your first order</h3><p>Join our newsletter for deals and new arrivals.</p></div><form id="ecc-news-form"><input type="email" required placeholder="Enter your email"><button class="ecc-cta" type="submit">Subscribe</button></form></div></div>';
	return ob_get_clean();
} );

/* ---------- Storefront template (own header, menu, footer) ---------- */
function ecc_is_store_page() {
	if ( ! is_page() ) return false;
	$p = get_queried_object();
	if ( ! $p ) return false;
	if ( in_array( $p->post_name, [ 'home', 'shop', 'dashboard', 'about', 'contact' ], true ) ) return true;
	foreach ( [ 'ecommerce_home', 'ecommerce_catalogue', 'ecommerce_dashboard' ] as $sc ) if ( has_shortcode( $p->post_content, $sc ) ) return true;
	return false;
}
add_filter( 'template_include', function ( $tpl ) {
	return ecc_is_store_page() ? ECC_DIR . 'templates/storefront.php' : $tpl;
}, 99 );
add_action( 'wp_enqueue_scripts', function () {
	if ( ! ecc_is_store_page() ) return;
	global $wp_styles;
	if ( $wp_styles ) foreach ( (array) $wp_styles->queue as $handle ) {
		if ( ! in_array( $handle, [ 'admin-bar', 'dashicons' ], true ) ) wp_dequeue_style( $handle );
	}
	ecc_enqueue_app();
	wp_enqueue_script( 'ecc-store', ECC_URL . 'assets/store.js', [], ECC_VER, true );
}, 9999 );

/* ---------- 3. Auto-add categories, products (with images and details) and the Shop page ---------- */
function ecc_seed_products() {
	if ( get_option( 'ecc_seeded_v3' ) ) return;
	if ( ! taxonomy_exists( 'ecc_category' ) ) return;

	// Remove the earlier sample products (version 1.1) so they are replaced by the full ones.
	$old = get_posts( [ 'post_type' => 'ecc_product', 'numberposts' => -1, 'post_status' => 'any',
		'meta_query' => [ [ 'key' => 'ecc_icon', 'compare' => 'EXISTS' ] ] ] );
	foreach ( $old as $o ) wp_delete_post( $o->ID, true );

	$file = ECC_DIR . 'products-data.json';
	$data = file_exists( $file ) ? json_decode( file_get_contents( $file ), true ) : [];

	// Also remove any half-created products from an earlier failed run (same titles as the sample data).
	foreach ( (array) $data as $p ) {
		$dups = get_posts( [ 'post_type' => 'ecc_product', 'title' => $p['name'], 'numberposts' => -1, 'post_status' => 'any' ] );
		foreach ( $dups as $d ) wp_delete_post( $d->ID, true );
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	foreach ( (array) $data as $p ) {
		$term = term_exists( $p['category'], 'ecc_category' );
		if ( ! $term ) $term = wp_insert_term( $p['category'], 'ecc_category' );
		if ( is_wp_error( $term ) ) continue;
		$term_id = (int) ( is_array( $term ) ? $term['term_id'] : $term );

		$specs = [];
		foreach ( $p['specs'] as $k => $v ) $specs[] = $k . ': ' . $v;

		$id = wp_insert_post( [
			'post_type'    => 'ecc_product',
			'post_status'  => 'publish',
			'post_title'   => $p['name'],
			'post_excerpt' => $p['short'],
			'post_content' => $p['description'],
			'meta_input'   => [
				'ecc_price' => $p['price'], 'ecc_old_price' => $p['old_price'], 'ecc_brand' => $p['brand'],
				'ecc_sku' => $p['sku'], 'ecc_rating' => $p['rating'], 'ecc_stock' => $p['stock'],
				'ecc_icon' => $p['icon'], 'ecc_image' => $p['image'],
				'ecc_features' => implode( "\n", $p['features'] ), 'ecc_specs' => implode( "\n", $specs ),
			],
		] );
		if ( ! $id || is_wp_error( $id ) ) continue;
		wp_set_object_terms( $id, [ $term_id ], 'ecc_category' );

		// Add the product image to the Media Library and set it as the featured image.
		$src = ECC_DIR . 'assets/images/' . $p['image'];
		if ( file_exists( $src ) ) {
			$tmp = wp_tempnam( $p['image'] );
			if ( $tmp && copy( $src, $tmp ) ) {
				$att = media_handle_sideload( [ 'name' => $p['image'], 'tmp_name' => $tmp ], $id, $p['name'] );
				if ( is_wp_error( $att ) ) { @unlink( $tmp ); } else { set_post_thumbnail( $id, $att ); }
			}
		}
	}

	if ( ! get_page_by_path( 'shop' ) ) {
		wp_insert_post( [
			'post_title' => 'E-Commerce Product Catalogue and Shopping Cart', 'post_name' => 'shop',
			'post_status' => 'publish', 'post_type' => 'page', 'post_content' => '[ecommerce_catalogue]',
		] );
	}
	update_option( 'ecc_seeded_v3', 1 );
}
add_action( 'admin_init', function () {
	try {
		ecc_seed_products();
	} catch ( \Throwable $e ) {
		update_option( 'ecc_seeded_v3', 1 ); // do not retry on every page load
		update_option( 'ecc_seed_error', $e->getMessage() );
	}
} );
add_action( 'admin_notices', function () {
	$err = get_option( 'ecc_seed_error' );
	if ( $err ) echo '<div class="notice notice-warning"><p>Shop sample products could not be fully added: ' . esc_html( $err ) . '. You can add products manually under Products.</p></div>';
} );


/* ---------- 4. Full website setup: title, pages, menu, front page ---------- */
function ecc_setup_site() {
	if ( get_option( 'ecc_site_v1' ) ) return;

	update_option( 'blogname', 'E-Commerce Product Catalogue and Shopping Cart' );
	update_option( 'blogdescription', 'Electronics, fashion, home essentials, books and fitness gear' );

	$block = function ( $shortcode ) { return '<!-- wp:shortcode -->' . $shortcode . '<!-- /wp:shortcode -->'; };
	$para  = function ( $t ) { return '<!-- wp:paragraph --><p>' . $t . '</p><!-- /wp:paragraph -->'; };
	$head  = function ( $t ) { return '<!-- wp:heading --><h2>' . $t . '</h2><!-- /wp:heading -->'; };

	$make = function ( $title, $slug, $content ) {
		$ex = get_page_by_path( $slug );
		if ( $ex ) {
			wp_update_post( [ 'ID' => $ex->ID, 'post_title' => $title, 'post_status' => 'publish', 'post_content' => $content ] );
			return $ex->ID;
		}
		return wp_insert_post( [ 'post_title' => $title, 'post_name' => $slug, 'post_status' => 'publish', 'post_type' => 'page', 'post_content' => $content ] );
	};

	$home = $make( 'Home', 'home', $block( '[ecommerce_home]' ) );
	$shop = $make( 'Shop', 'shop', $block( '[ecommerce_catalogue]' ) );
	$dash = $make( 'Dashboard', 'dashboard', $head( 'Store Dashboard' ) . $para( 'A live overview of the catalogue: inventory, categories, ratings, deals and your cart.' ) . $block( '[ecommerce_dashboard]' ) );
	$about = $make( 'About', 'about', $head( 'About this store' )
		. $para( 'E-Commerce Product Catalogue and Shopping Cart is a React-powered online store built for WordPress. Products, categories, prices and images are managed from the WordPress admin, while the shopping experience runs as a React single-page application.' )
		. $head( 'What you can do' )
		. $para( 'Search and filter products, sort by price, view full product details, build a cart, change quantities and check out. The dashboard summarises the catalogue and your cart.' ) );
	$contact = $make( 'Contact', 'contact', $head( 'Contact us' )
		. $para( 'Have a question about an order or a product? We would love to hear from you.' )
		. $para( '<strong>Email:</strong> support@example.com<br><strong>Phone:</strong> +91 98765 43210<br><strong>Address:</strong> Erode, Tamil Nadu, India<br><strong>Hours:</strong> Monday to Saturday, 9:00 AM to 6:00 PM' ) );

	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $home );

	// Navigation menu (classic themes). Block themes list pages automatically in their Navigation block.
	$menu = wp_get_nav_menu_object( 'Shop Menu' );
	if ( ! $menu ) {
		$mid = wp_create_nav_menu( 'Shop Menu' );
		if ( ! is_wp_error( $mid ) ) {
			foreach ( [ $home, $shop, $dash, $about, $contact ] as $pid ) {
				wp_update_nav_menu_item( $mid, 0, [
					'menu-item-title' => get_the_title( $pid ), 'menu-item-object' => 'page', 'menu-item-object-id' => $pid,
					'menu-item-type' => 'post_type', 'menu-item-status' => 'publish',
				] );
			}
			$locs = get_theme_mod( 'nav_menu_locations', [] );
			$keys = array_keys( get_registered_nav_menus() );
			if ( $keys ) { $locs[ $keys[0] ] = $mid; set_theme_mod( 'nav_menu_locations', $locs ); }
		}
	}
	update_option( 'ecc_site_v1', 1 );
}
add_action( 'admin_init', function () {
	try {
		ecc_setup_site();
	} catch ( \Throwable $e ) {
		update_option( 'ecc_site_v1', 1 );
		update_option( 'ecc_seed_error', $e->getMessage() );
	}
}, 20 );
