(function () {
	/* Cart badge in header */
	var badge = document.getElementById('ecc-cart-badge');
	function updateBadge() {
		var n = 0;
		try { (JSON.parse(localStorage.getItem('ecc_cart')) || []).forEach(function (i) { n += i.qty; }); } catch (e) {}
		if (badge) { badge.textContent = n; badge.style.display = n ? 'inline-flex' : 'none'; }
	}
	updateBadge();
	window.addEventListener('storage', updateBadge);
	window.addEventListener('ecc-cart', updateBadge);

	/* Hero slider */
	var slider = document.getElementById('ecc-slider');
	if (slider) {
		var slides = slider.querySelectorAll('.ecc-slide'), dots = slider.querySelector('.ecc-dots'), cur = 0, timer;
		slides.forEach(function (_, i) {
			var b = document.createElement('button');
			b.setAttribute('aria-label', 'Slide ' + (i + 1));
			b.onclick = function () { go(i); restart(); };
			dots.appendChild(b);
		});
		function go(n) {
			cur = (n + slides.length) % slides.length;
			slides.forEach(function (s, i) { s.classList.toggle('is-active', i === cur); });
			dots.childNodes.forEach(function (d, i) { d.classList.toggle('on', i === cur); });
		}
		function restart() { clearInterval(timer); timer = setInterval(function () { go(cur + 1); }, 5000); }
		slider.querySelector('.ecc-prev').onclick = function () { go(cur - 1); restart(); };
		slider.querySelector('.ecc-next').onclick = function () { go(cur + 1); restart(); };
		go(0); restart();
	}

	/* Newsletter */
	var nf = document.getElementById('ecc-news-form');
	if (nf) nf.addEventListener('submit', function (e) {
		e.preventDefault();
		nf.innerHTML = '<strong>✅ Thanks for subscribing!</strong>';
	});
})();
