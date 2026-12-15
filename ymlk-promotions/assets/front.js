/* YMLK Promotions – countdowns. Live campaigns hide their sections once the end time passes. */
(function () {
	var timers = document.querySelectorAll('.ymlkp-cd[data-end]');
	if (!timers.length) { return; }
	function pad(n) { return n < 10 ? '0' + n : String(n); }
	function tick() {
		var now = Math.floor(Date.now() / 1000);
		var ended = false;
		timers.forEach(function (el) {
			var left = Math.max(0, parseInt(el.getAttribute('data-end'), 10) - now);
			if (left === 0 && el.getAttribute('data-live') === '1') { ended = true; }
			var v = { d: Math.floor(left / 86400), h: Math.floor(left % 86400 / 3600), m: Math.floor(left % 3600 / 60), s: left % 60 };
			el.querySelectorAll('[data-u]').forEach(function (b) {
				var u = b.getAttribute('data-u');
				b.textContent = el.classList.contains('ymlkp-cd--inline') ? String(v[u]) : pad(v[u]);
			});
		});
		if (ended) {
			document.querySelectorAll('.ymlkp').forEach(function (s) { s.style.display = 'none'; });
			clearInterval(timer);
		}
	}
	var timer = setInterval(tick, 1000);
	tick();
})();
