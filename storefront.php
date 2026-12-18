<?php
if ( ! defined( 'ABSPATH' ) ) exit;
$post_obj = get_queried_object();
$slug     = $post_obj->post_name;
$shop     = ecc_page_url( 'shop' );
$cats     = get_terms( [ 'taxonomy' => 'ecc_category', 'hide_empty' => true ] );
$site     = get_bloginfo( 'name' );
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html( ( 'home' === $slug ? $site : get_the_title( $post_obj ) . ' | ' . $site ) ); ?></title>
<?php wp_head(); ?>
</head>
<body <?php body_class( 'ecc-body' ); ?>>
<?php wp_body_open(); ?>

<div class="ecc-topbar">🚚 Free delivery on orders over ₹999 &nbsp;|&nbsp; 🔒 Secure checkout &nbsp;|&nbsp; ↩️ 7-day returns</div>

<header class="ecc-header">
	<div class="ecc-container ecc-header-in">
		<a class="ecc-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">🛍️ <span>Shop<b>Ease</b></span></a>
		<form class="ecc-search" action="<?php echo esc_url( $shop ); ?>" method="get">
			<input type="search" name="q" placeholder="Search for products, brands and more…" aria-label="Search">
			<button type="submit" aria-label="Search">🔍</button>
		</form>
		<nav class="ecc-actions">
			<a href="<?php echo esc_url( ecc_page_url( 'dashboard' ) ); ?>">📊 <span>Dashboard</span></a>
			<a href="<?php echo esc_url( $shop ); ?>" class="ecc-cart-link">🛒 <span>Cart</span><em id="ecc-cart-badge">0</em></a>
		</nav>
	</div>
	<nav class="ecc-menu">
		<div class="ecc-container ecc-menu-in">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="<?php echo 'home' === $slug ? 'on' : ''; ?>">Home</a>
			<a href="<?php echo esc_url( $shop ); ?>" class="<?php echo 'shop' === $slug ? 'on' : ''; ?>">All Products</a>
			<?php if ( ! is_wp_error( $cats ) ) foreach ( $cats as $c ) : ?>
				<a href="<?php echo esc_url( add_query_arg( 'cat', rawurlencode( $c->name ), $shop ) ); ?>"><?php echo esc_html( $c->name ); ?></a>
			<?php endforeach; ?>
			<a href="<?php echo esc_url( ecc_page_url( 'about' ) ); ?>" class="<?php echo 'about' === $slug ? 'on' : ''; ?>">About</a>
			<a href="<?php echo esc_url( ecc_page_url( 'contact' ) ); ?>" class="<?php echo 'contact' === $slug ? 'on' : ''; ?>">Contact</a>
		</div>
	</nav>
</header>

<main class="ecc-main">
<?php
$content = apply_filters( 'the_content', $post_obj->post_content );
if ( 'home' === $slug ) {
	echo $content;
} else {
	echo '<div class="ecc-container">';
	echo '<div class="ecc-crumbs"><a href="' . esc_url( home_url( '/' ) ) . '">Home</a> › <span>' . esc_html( get_the_title( $post_obj ) ) . '</span></div>';
	echo in_array( $slug, [ 'about', 'contact' ], true ) ? '<div class="ecc-page-card">' . $content . '</div>' : '<div class="ecc-page-plain">' . $content . '</div>';
	echo '</div>';
}
?>
</main>

<footer class="ecc-footer">
	<div class="ecc-container ecc-foot-grid">
		<div>
			<h4>🛍️ ShopEase</h4>
			<p><?php echo esc_html( $site ); ?> — quality products, great prices and fast delivery.</p>
		</div>
		<div>
			<h4>Shop</h4>
			<?php if ( ! is_wp_error( $cats ) ) foreach ( $cats as $c ) : ?>
				<a href="<?php echo esc_url( add_query_arg( 'cat', rawurlencode( $c->name ), $shop ) ); ?>"><?php echo esc_html( $c->name ); ?></a>
			<?php endforeach; ?>
		</div>
		<div>
			<h4>Customer service</h4>
			<a href="<?php echo esc_url( ecc_page_url( 'contact' ) ); ?>">Contact us</a>
			<a href="<?php echo esc_url( ecc_page_url( 'about' ) ); ?>">About us</a>
			<a href="<?php echo esc_url( ecc_page_url( 'dashboard' ) ); ?>">Store dashboard</a>
			<a href="<?php echo esc_url( $shop ); ?>">Track your cart</a>
		</div>
		<div>
			<h4>Get in touch</h4>
			<p>📍 Erode, Tamil Nadu, India<br>📞 +91 98765 43210<br>✉️ support@example.com</p>
			<p class="ecc-pay">💳 UPI · Cards · Net Banking · COD</p>
		</div>
	</div>
	<div class="ecc-foot-bottom">© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( $site ); ?>. All rights reserved.</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
