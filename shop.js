/* E-Commerce Product Catalogue and Shopping Cart — React (wp.element) */
(function () {
	const { createElement: h, useState, useEffect, useMemo, useReducer } = wp.element;
	const cfg = window.ECC_CONFIG || { restUrl: '', currency: '₹' };

	const money = (n) =>
		cfg.currency + Number(n).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
	const strip = (html) => { const d = document.createElement('div'); d.innerHTML = html || ''; return (d.textContent || '').trim(); };

	/* Demo data shown until real products are added in WP Admin → Products */
	const DEMO = [
		{ id: 'd1', name: 'Wireless Headphones', price: 2499, category: 'Electronics', icon: '🎧', desc: 'Bluetooth 5.0, 30-hour battery.' },
		{ id: 'd2', name: 'Smart Watch', price: 3999, category: 'Electronics', icon: '⌚', desc: 'Heart-rate and sleep tracking.' },
		{ id: 'd3', name: 'Running Shoes', price: 1899, category: 'Fashion', icon: '👟', desc: 'Lightweight, breathable mesh.' },
		{ id: 'd4', name: 'Backpack', price: 1299, category: 'Fashion', icon: '🎒', desc: '25L water-resistant daypack.' },
		{ id: 'd5', name: 'Coffee Maker', price: 2999, category: 'Home', icon: '☕', desc: 'Brews 6 cups in minutes.' },
		{ id: 'd6', name: 'Desk Lamp', price: 799, category: 'Home', icon: '💡', desc: 'Dimmable LED with USB port.' },
		{ id: 'd7', name: 'Notebook Set', price: 349, category: 'Stationery', icon: '📓', desc: 'Pack of 3 ruled notebooks.' },
		{ id: 'd8', name: 'Yoga Mat', price: 999, category: 'Fitness', icon: '🧘', desc: 'Non-slip, 6 mm thick.' },
	];

	const lines = (s) => (s || '').split('\n').map((x) => x.trim()).filter(Boolean);
	const fullDemo = () => DEMO.map((d) => ({ oldPrice: 0, long: d.desc, brand: '', sku: '', rating: 0, stock: null, features: [], specs: [], image: null, ...d }));

	function normalize(p) {
		const m = p.meta || {};
		const media = p._embedded && p._embedded['wp:featuredmedia'];
		const terms = p._embedded && p._embedded['wp:term'];
		let category = 'General';
		if (terms) terms.forEach((g) => g.forEach((t) => { if (t.taxonomy === 'ecc_category') category = t.name; }));
		let image = media && media[0] && media[0].source_url ? media[0].source_url : null;
		if (!image && m.ecc_image) image = /^https?:/.test(m.ecc_image) ? m.ecc_image : (cfg.imgUrl || '') + m.ecc_image;
		return {
			id: p.id,
			name: strip(p.title.rendered),
			price: parseFloat(m.ecc_price) || 0,
			oldPrice: parseFloat(m.ecc_old_price) || 0,
			category: strip(category),
			image,
			icon: m.ecc_icon || '🛍️',
			desc: strip(p.excerpt && p.excerpt.rendered),
			long: strip(p.content && p.content.rendered),
			brand: m.ecc_brand || '',
			sku: m.ecc_sku || '',
			rating: parseFloat(m.ecc_rating) || 0,
			stock: m.ecc_stock === '' || m.ecc_stock === undefined ? null : parseInt(m.ecc_stock, 10),
			features: lines(m.ecc_features),
			specs: lines(m.ecc_specs).map((l) => { const i = l.indexOf(':'); return i > 0 ? [l.slice(0, i), l.slice(i + 1).trim()] : [l, '']; }),
		};
	}

	const stars = (r) => '★★★★★'.slice(0, Math.round(r)) + '☆☆☆☆☆'.slice(0, 5 - Math.round(r));
	const off = (p) => (p.oldPrice > p.price ? Math.round((1 - p.price / p.oldPrice) * 100) : 0);

	/* ---------- Cart state (useReducer) ---------- */
	function cartReducer(state, a) {
		switch (a.type) {
			case 'ADD': {
				const ex = state.find((i) => i.id === a.product.id);
				return ex
					? state.map((i) => (i.id === a.product.id ? { ...i, qty: i.qty + 1 } : i))
					: [...state, { ...a.product, qty: 1 }];
			}
			case 'QTY':
				return state
					.map((i) => (i.id === a.id ? { ...i, qty: i.qty + a.delta } : i))
					.filter((i) => i.qty > 0);
			case 'REMOVE': return state.filter((i) => i.id !== a.id);
			case 'CLEAR': return [];
			default: return state;
		}
	}
	function loadCart() {
		try { return JSON.parse(localStorage.getItem('ecc_cart')) || []; } catch (e) { return []; }
	}

	/* ---------- Components ---------- */
	function StatCard({ label, value }) {
		return h('div', { className: 'ecc-stat' }, h('span', { className: 'ecc-stat-v' }, value), h('span', { className: 'ecc-stat-l' }, label));
	}

	function Dashboard({ productCount, itemCount, total }) {
		return h('div', { className: 'ecc-dash' },
			h(StatCard, { label: 'Products', value: productCount }),
			h(StatCard, { label: 'Items in cart', value: itemCount }),
			h(StatCard, { label: 'Cart total', value: money(total) })
		);
	}

	function Filters({ search, setSearch, categories, category, setCategory, sort, setSort }) {
		return h('div', { className: 'ecc-filters' },
			h('input', { type: 'search', placeholder: 'Search products…', value: search, onChange: (e) => setSearch(e.target.value) }),
			h('select', { value: category, onChange: (e) => setCategory(e.target.value) },
				categories.map((c) => h('option', { key: c, value: c }, c))),
			h('select', { value: sort, onChange: (e) => setSort(e.target.value) },
				h('option', { value: 'default' }, 'Sort: Default'),
				h('option', { value: 'low' }, 'Price: Low to High'),
				h('option', { value: 'high' }, 'Price: High to Low'),
				h('option', { value: 'name' }, 'Name: A–Z'))
		);
	}

	function Price({ product }) {
		return h('div', { className: 'ecc-price' },
			h('strong', null, money(product.price)),
			off(product) ? h('s', null, money(product.oldPrice)) : null,
			off(product) ? h('span', { className: 'ecc-off' }, off(product) + '% off') : null);
	}

	function ProductCard({ product, onAdd, onView }) {
		const out = product.stock === 0;
		return h('div', { className: 'ecc-card' },
			h('div', { className: 'ecc-img', onClick: () => onView(product) },
				product.image ? h('img', { src: product.image, alt: product.name, loading: 'lazy' }) : h('span', { className: 'ecc-emoji' }, product.icon)),
			h('span', { className: 'ecc-cat' }, product.category),
			h('h3', { onClick: () => onView(product) }, product.name),
			product.rating ? h('div', { className: 'ecc-stars' }, stars(product.rating), h('span', null, ' ' + product.rating.toFixed(1))) : null,
			h('p', { className: 'ecc-desc' }, product.desc),
			h(Price, { product }),
			h('div', { className: 'ecc-row' },
				h('button', { className: 'ecc-btn ecc-ghost', onClick: () => onView(product) }, 'View details'),
				h('button', { className: 'ecc-btn', disabled: out, onClick: () => onAdd(product) }, out ? 'Sold out' : 'Add to cart'))
		);
	}

	function ProductModal({ product, onClose, onAdd }) {
		useEffect(() => {
			const k = (e) => { if (e.key === 'Escape') onClose(); };
			document.addEventListener('keydown', k);
			return () => document.removeEventListener('keydown', k);
		}, []);
		const out = product.stock === 0;
		return h('div', { className: 'ecc-overlay', onClick: onClose },
			h('div', { className: 'ecc-modal', onClick: (e) => e.stopPropagation(), role: 'dialog', 'aria-modal': 'true' },
				h('button', { className: 'ecc-close', onClick: onClose, 'aria-label': 'Close' }, '✕'),
				h('div', { className: 'ecc-m-img' }, product.image ? h('img', { src: product.image, alt: product.name }) : h('span', { className: 'ecc-emoji' }, product.icon)),
				h('div', { className: 'ecc-m-body' },
					h('span', { className: 'ecc-cat' }, product.category),
					h('h2', null, product.name),
					product.brand ? h('p', { className: 'ecc-brand' }, 'Brand: ', h('strong', null, product.brand), product.sku ? '  |  SKU: ' + product.sku : '') : null,
					product.rating ? h('div', { className: 'ecc-stars' }, stars(product.rating), h('span', null, ' ' + product.rating.toFixed(1) + ' / 5')) : null,
					h(Price, { product }),
					h('p', { className: out ? 'ecc-out' : 'ecc-in' }, out ? 'Out of stock' : product.stock !== null ? 'In stock (' + product.stock + ' available)' : 'In stock'),
					h('p', null, product.long || product.desc),
					product.features.length ? h('div', null, h('h4', null, 'Key features'), h('ul', { className: 'ecc-feat' }, product.features.map((f, i) => h('li', { key: i }, f)))) : null,
					product.specs.length ? h('div', null, h('h4', null, 'Specifications'),
						h('table', { className: 'ecc-specs' }, h('tbody', null, product.specs.map((s, i) => h('tr', { key: i }, h('th', null, s[0]), h('td', null, s[1])))))) : null,
					h('button', { className: 'ecc-btn ecc-block', disabled: out, onClick: () => { onAdd(product); onClose(); } }, out ? 'Sold out' : 'Add to cart — ' + money(product.price))
				)
			)
		);
	}

	function ProductList({ products, onAdd, onView }) {
		if (!products.length) return h('p', { className: 'ecc-empty' }, 'No products match your search.');
		return h('div', { className: 'ecc-grid' }, products.map((p) => h(ProductCard, { key: p.id, product: p, onAdd, onView })));
	}

	function CartItem({ item, dispatch }) {
		return h('li', { className: 'ecc-item' },
			h('div', { className: 'ecc-item-info' }, h('strong', null, item.name), h('span', null, money(item.price))),
			h('div', { className: 'ecc-qty' },
				h('button', { onClick: () => dispatch({ type: 'QTY', id: item.id, delta: -1 }), 'aria-label': 'Decrease' }, '−'),
				h('span', null, item.qty),
				h('button', { onClick: () => dispatch({ type: 'QTY', id: item.id, delta: 1 }), 'aria-label': 'Increase' }, '+')),
			h('span', { className: 'ecc-line' }, money(item.price * item.qty)),
			h('button', { className: 'ecc-x', onClick: () => dispatch({ type: 'REMOVE', id: item.id }), 'aria-label': 'Remove' }, '✕')
		);
	}

	function Cart({ cart, dispatch, total }) {
		const [placed, setPlaced] = useState(false);
		const checkout = () => { dispatch({ type: 'CLEAR' }); setPlaced(true); };
		useEffect(() => { if (cart.length) setPlaced(false); }, [cart.length]);
		return h('aside', { className: 'ecc-cart' },
			h('h2', null, '🛒 Shopping Cart'),
			placed && !cart.length
				? h('p', { className: 'ecc-ok' }, '✅ Order placed successfully. Thank you!')
				: !cart.length
					? h('p', { className: 'ecc-empty' }, 'Your cart is empty.')
					: h('div', null,
						h('ul', null, cart.map((i) => h(CartItem, { key: i.id, item: i, dispatch }))),
						h('div', { className: 'ecc-total' }, h('span', null, 'Total'), h('strong', null, money(total))),
						h('button', { className: 'ecc-btn ecc-block', onClick: checkout }, 'Checkout'),
						h('button', { className: 'ecc-link', onClick: () => dispatch({ type: 'CLEAR' }) }, 'Clear cart'))
		);
	}

	function useProducts() {
		const [products, setProducts] = useState([]);
		const [loading, setLoading] = useState(true);
		useEffect(() => {
			fetch(cfg.restUrl + '?_embed&per_page=100')
				.then((r) => r.json())
				.then((data) => setProducts(Array.isArray(data) && data.length ? data.map(normalize) : fullDemo()))
				.catch(() => setProducts(fullDemo()))
				.finally(() => setLoading(false));
		}, []);
		return { products, loading };
	}

	function App() {
		const { products, loading } = useProducts();
		const [search, setSearch] = useState(new URLSearchParams(window.location.search).get('q') || '');
		const [category, setCategory] = useState(new URLSearchParams(window.location.search).get('cat') || 'All');
		const [sort, setSort] = useState('default');
		const [selected, setSelected] = useState(null);
		const [cart, dispatch] = useReducer(cartReducer, [], loadCart);

		useEffect(() => {
			try { localStorage.setItem('ecc_cart', JSON.stringify(cart)); } catch (e) {}
			window.dispatchEvent(new Event('ecc-cart'));
		}, [cart]);

		useEffect(() => {
			const v = new URLSearchParams(window.location.search).get('view');
			if (v && products.length) { const f = products.find((p) => String(p.id) === v); if (f) setSelected(f); }
		}, [products]);

		const categories = useMemo(() => ['All', ...new Set(products.map((p) => p.category))], [products]);
		const visible = useMemo(() => {
			let list = products.filter((p) =>
				(category === 'All' || p.category === category) &&
				(p.name + ' ' + p.desc).toLowerCase().includes(search.toLowerCase()));
			if (sort === 'low') list = [...list].sort((a, b) => a.price - b.price);
			if (sort === 'high') list = [...list].sort((a, b) => b.price - a.price);
			if (sort === 'name') list = [...list].sort((a, b) => a.name.localeCompare(b.name));
			return list;
		}, [products, search, category, sort]);

		const itemCount = cart.reduce((s, i) => s + i.qty, 0);
		const total = cart.reduce((s, i) => s + i.qty * i.price, 0);

		if (loading) return h('p', null, 'Loading products…');

		return h('div', { className: 'ecc-app' },
			h(Dashboard, { productCount: products.length, itemCount, total }),
			h('div', { className: 'ecc-layout' },
				h('main', null,
					h(Filters, { search, setSearch, categories, category, setCategory, sort, setSort }),
					h(ProductList, { products: visible, onAdd: (product) => dispatch({ type: 'ADD', product }), onView: setSelected })),
				h(Cart, { cart, dispatch, total })),
			selected ? h(ProductModal, { product: selected, onClose: () => setSelected(null), onAdd: (product) => dispatch({ type: 'ADD', product }) }) : null
		);
	}

	/* ---------- Analytics dashboard ---------- */
	function BarChart({ title, data, format }) {
		const max = Math.max(1, ...data.map((d) => d.value));
		return h('div', { className: 'ecc-panel' }, h('h3', null, title),
			data.map((d) => h('div', { className: 'ecc-bar', key: d.label },
				h('span', { className: 'ecc-bar-l' }, d.label),
				h('div', { className: 'ecc-bar-t' }, h('div', { className: 'ecc-bar-f', style: { width: (d.value / max) * 100 + '%' } })),
				h('span', { className: 'ecc-bar-v' }, format ? format(d.value) : d.value))));
	}

	function AnalyticsDashboard() {
		const { products, loading } = useProducts();
		if (loading) return h('p', null, 'Loading dashboard…');
		const cats = [...new Set(products.map((p) => p.category))];
		const by = (fn) => cats.map((c) => ({ label: c, value: fn(products.filter((p) => p.category === c)) }));
		const stocked = products.filter((p) => p.stock !== null);
		const rated = products.filter((p) => p.rating);
		const inventory = stocked.reduce((s, p) => s + p.price * p.stock, 0);
		const avgPrice = products.length ? products.reduce((s, p) => s + p.price, 0) / products.length : 0;
		const avgRating = rated.length ? rated.reduce((s, p) => s + p.rating, 0) / rated.length : 0;
		let cart = []; try { cart = JSON.parse(localStorage.getItem('ecc_cart')) || []; } catch (e) {}
		const cartItems = cart.reduce((s, i) => s + i.qty, 0);
		const cartTotal = cart.reduce((s, i) => s + i.qty * i.price, 0);
		const top = [...rated].sort((a, b) => b.rating - a.rating).slice(0, 5);
		const deals = [...products].filter((p) => off(p) > 0).sort((a, b) => off(b) - off(a)).slice(0, 5);
		const low = [...stocked].sort((a, b) => a.stock - b.stock).slice(0, 5);

		return h('div', { className: 'ecc-app' },
			h('div', { className: 'ecc-kpis' },
				h(StatCard, { label: 'Total products', value: products.length }),
				h(StatCard, { label: 'Categories', value: cats.length }),
				h(StatCard, { label: 'Average price', value: money(avgPrice) }),
				h(StatCard, { label: 'Inventory value', value: money(inventory) }),
				h(StatCard, { label: 'Average rating', value: avgRating.toFixed(1) + ' ★' }),
				h(StatCard, { label: 'Your cart', value: cartItems + ' items · ' + money(cartTotal) })),
			h('div', { className: 'ecc-panels' },
				h(BarChart, { title: 'Products per category', data: by((l) => l.length) }),
				h(BarChart, { title: 'Inventory value by category', data: by((l) => l.reduce((s, p) => s + p.price * (p.stock || 0), 0)), format: money }),
				h('div', { className: 'ecc-panel' }, h('h3', null, 'Top rated products'),
					h('ol', { className: 'ecc-list' }, top.map((p) => h('li', { key: p.id }, h('span', null, p.name), h('span', { className: 'ecc-stars' }, stars(p.rating) + ' ' + p.rating.toFixed(1)))))),
				h('div', { className: 'ecc-panel' }, h('h3', null, 'Best deals'),
					h('ol', { className: 'ecc-list' }, deals.map((p) => h('li', { key: p.id }, h('span', null, p.name), h('span', { className: 'ecc-off' }, off(p) + '% off'))))),
				h('div', { className: 'ecc-panel' }, h('h3', null, 'Low stock alert'),
					h('ol', { className: 'ecc-list' }, low.map((p) => h('li', { key: p.id }, h('span', null, p.name), h('span', { className: p.stock < 20 ? 'ecc-out' : '' }, p.stock + ' left'))))),
				h('div', { className: 'ecc-panel' }, h('h3', null, 'Your cart'),
					cart.length
						? h('ul', { className: 'ecc-list' }, cart.map((i) => h('li', { key: i.id }, h('span', null, i.name + ' × ' + i.qty), h('strong', null, money(i.price * i.qty)))))
						: h('p', { className: 'ecc-empty' }, 'Your cart is empty. Visit the Shop to add products.')))
		);
	}

	const mount = (id, C) => {
		const el = document.getElementById(id);
		if (!el) return;
		if (wp.element.createRoot) wp.element.createRoot(el).render(h(C)); else wp.element.render(h(C), el);
	};
	mount('ecc-root', App);
	mount('ecc-dash-root', AnalyticsDashboard);
})();
