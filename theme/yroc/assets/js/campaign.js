/* "Claim your business on ChatGPT" campaign page. Runs only in the browser; nothing typed is sent anywhere. */
(function () {
	var root = document.getElementById('cgc');
	if (!root) return;
	var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var store = {
		get: function (k) { try { return localStorage.getItem('cgc-' + k); } catch (e) { return null; } },
		set: function (k, v) { try { localStorage.setItem('cgc-' + k, v); } catch (e) {} }
	};

	/* Confetti in brand colors. */
	function confetti() {
		if (reduce) return;
		var box = document.createElement('div'), colors = ['#7ED957', '#F5C542', '#8EC5FF', '#ffffff', '#3F8F1C'];
		box.className = 'cgc-confetti';
		for (var i = 0; i < 90; i++) {
			var c = document.createElement('i');
			c.style.left = Math.random() * 100 + 'vw';
			c.style.background = colors[i % colors.length];
			c.style.setProperty('--x', (Math.random() * 200 - 100) + 'px');
			c.style.setProperty('--r', (Math.random() * 720 - 360) + 'deg');
			c.style.animationDuration = 1.8 + Math.random() * 1.6 + 's';
			c.style.animationDelay = Math.random() * 0.4 + 's';
			box.appendChild(c);
		}
		document.body.appendChild(box);
		setTimeout(function () { box.remove(); }, 4200);
	}

	/* Countdown to the new year (hidden once it has passed). */
	var count = root.querySelector('[data-cgc-count]');
	if (count) {
		var target = new Date(new Date().getFullYear() + 1, 0, 1).getTime();
		var label = count.querySelector('p');
		if (label) label.textContent = 'until ' + new Date(target).getFullYear() + '. Claim yours before the countdown ends.';
		var tick = function () {
			var ms = target - Date.now();
			if (ms <= 0) { count.hidden = true; return; }
			var u = { d: Math.floor(ms / 864e5), h: Math.floor(ms / 36e5) % 24, m: Math.floor(ms / 6e4) % 60, s: Math.floor(ms / 1e3) % 60 };
			Object.keys(u).forEach(function (k) { var el = count.querySelector('[data-u="' + k + '"]'); if (el) el.textContent = u[k]; });
			count.hidden = false;
		};
		tick();
		setInterval(tick, 1000);
	}

	/* Personalized mockup. */
	var win = root.querySelector('[data-cgc-win]'), form = root.querySelector('[data-cgc-form]');
	var q = win && win.querySelector('[data-q]'), msg = q && q.parentNode;
	var typer = null;
	function val(name, fallback) { var v = form.elements[name].value.trim(); return v || fallback; }
	function lead(t) { return /^[A-Z][a-z]/.test(t) ? t.charAt(0).toLowerCase() + t.slice(1) : t; }
	function question() { return 'Who\u2019s the best ' + lead(val('type', 'plumber')) + ' in ' + val('city', 'Sherman, TX') + '?'; }
	function typeQuestion() {
		if (!q) return;
		clearInterval(typer);
		var text = question();
		if (reduce) { q.textContent = text; msg.classList.add('is-done'); return; }
		var i = 0;
		msg.classList.remove('is-done');
		q.textContent = '';
		typer = setInterval(function () {
			q.textContent = text.slice(0, ++i);
			if (i >= text.length) { clearInterval(typer); msg.classList.add('is-done'); }
		}, 28);
	}
	function fill() {
		var name = val('name', 'Your Business');
		var words = name.replace(/[^A-Za-z0-9 ]/g, ' ').split(/\s+/).filter(Boolean);
		var initials = (words.length > 1 ? words[0][0] + words[1][0] : (words[0] || 'YB').slice(0, 2)).toUpperCase();
		var site = (name.toLowerCase().replace(/[^a-z0-9]/g, '') || 'yourbusiness') + '.com';
		var map = { name: name, initials: initials, site: site, city: val('city', 'Sherman, TX'), type: lead(val('type', 'plumber')) };
		win.querySelectorAll('[data-f]').forEach(function (el) { el.textContent = map[el.getAttribute('data-f')]; });
	}
	if (win && form) {
		var debounce;
		form.addEventListener('input', function () { fill(); clearTimeout(debounce); debounce = setTimeout(typeQuestion, 350); });
		fill();
		root.querySelectorAll('.cgc-switch [data-state]').forEach(function (b) {
			b.addEventListener('click', function () {
				var state = b.getAttribute('data-state');
				root.querySelectorAll('.cgc-switch [data-state]').forEach(function (x) { x.setAttribute('aria-checked', x === b ? 'true' : 'false'); });
				win.setAttribute('data-state', state);
				if (state === 'after') {
					win.classList.remove('is-in');
					void win.offsetWidth;
					win.classList.add('is-in');
				}
			});
		});
		var seen = false;
		var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (en) {
			if (en[0].isIntersecting && !seen) { seen = true; win.classList.add('is-in'); typeQuestion(); io.disconnect(); }
		}, { threshold: 0.35 }) : null;
		if (io) io.observe(win); else { win.classList.add('is-in'); typeQuestion(); }
	}

	/* "What you'll need" checklist (remembered in this browser only). */
	var list = root.querySelector('[data-cgc-list]');
	if (list) {
		var boxes = list.querySelectorAll('input'), meter = root.querySelector('[data-cgc-meter]'), txt = root.querySelector('[data-cgc-meter-txt]');
		var saved = (store.get('ready') || '').split(',');
		boxes.forEach(function (b) { b.checked = saved.indexOf(b.value) > -1; });
		var update = function (celebrate) {
			var on = Array.prototype.filter.call(boxes, function (b) { return b.checked; });
			meter.style.width = (on.length / boxes.length * 100) + '%';
			var ready = on.length === boxes.length;
			txt.textContent = ready ? 'You\u2019re ready. Head to step 1 below.' : on.length + ' of ' + boxes.length + ' ready';
			txt.classList.toggle('is-ready', ready);
			store.set('ready', on.map(function (b) { return b.value; }).join(','));
			if (ready && celebrate) confetti();
		};
		list.addEventListener('change', function () { update(true); });
		update(false);
	}

	/* Five step walkthrough. */
	var stepper = root.querySelector('[data-cgc-stepper]');
	if (stepper) {
		var steps = stepper.querySelectorAll('[data-step]'), dots = stepper.querySelectorAll('[data-go]');
		var prev = stepper.querySelector('[data-prev]'), next = stepper.querySelector('[data-next]');
		var cur = 0, finished = false;
		var show = function (n, focus) {
			cur = Math.max(0, Math.min(steps.length - 1, n));
			steps.forEach(function (s, i) { s.hidden = i !== cur; });
			dots.forEach(function (d, i) { d.classList.toggle('is-on', i === cur); d.classList.toggle('is-done', i < cur || finished); d.setAttribute('aria-current', i === cur ? 'step' : 'false'); });
			prev.disabled = cur === 0;
			next.textContent = cur === steps.length - 1 ? (finished ? 'All done' : 'I\u2019m done') : 'Next step';
			if (focus) steps[cur].querySelector('h3').focus({ preventScroll: true });
		};
		steps.forEach(function (s) { s.querySelector('h3').setAttribute('tabindex', '-1'); });
		prev.addEventListener('click', function () { show(cur - 1, true); });
		next.addEventListener('click', function () {
			if (cur === steps.length - 1) { if (!finished) { finished = true; confetti(); } show(cur); return; }
			show(cur + 1, true);
		});
		dots.forEach(function (d) { d.addEventListener('click', function () { show(+d.getAttribute('data-go'), true); }); });
		show(0);
	}
})();
