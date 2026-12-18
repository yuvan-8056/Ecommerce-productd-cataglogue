E-Commerce Product Catalogue and Shopping Cart (React + WordPress)

INSTALL
1. WordPress Admin -> Plugins -> Add New -> Upload Plugin -> choose the ZIP -> Activate.
2. A "Shop" page containing [ecommerce_catalogue] is created automatically.
   (Or add the shortcode [ecommerce_catalogue] to any page/post.)
3. Add real products: Products -> Add New (set title, excerpt, featured image,
   Product Categories, and the Price box on the right).
   Until you add products, 8 demo products are displayed.

REACT CONCEPTS USED (Unit V)
- Functional components + props: App, Dashboard, Filters, ProductList, ProductCard, Cart, CartItem
- State: useState (search, category, sort), useReducer (cart)
- Side effects: useEffect (fetch from WP REST API, save cart to localStorage)
- Memoisation: useMemo (filtering and sorting)
- Dashboard: summary cards for product count, cart items and cart total

CREDITS
Product illustrations use Twemoji graphics (c) Twitter, Inc. and other contributors, licensed CC-BY 4.0.
