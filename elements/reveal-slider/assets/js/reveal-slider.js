/**
 * CPH Reveal Slider
 *
 * One photo fills the stage. Changing slides is a clip-path wipe with inner
 * parallax (the two photos drift in opposite directions inside their frames).
 * Every transition is a paused, linear GSAP timeline; programmatic changes
 * tween its progress on cubic-bezier(0.75, 0, 0.25, 1), a drag sets its
 * progress directly so the wipe edge follows the pointer, and release settles
 * it with InertiaPlugin. The "peek" tile is a live view of the next photo;
 * clicking it grows the tile into the stage (the same clip machinery).
 *
 * Needs: gsap core, Draggable, InertiaPlugin (fg-gsap-* handles).
 *
 * @package CPH_Elements
 */
(function () {
	'use strict';

	var SELECTOR = '.cph-rs';

	/* ------------------------------------------------------------------ *
	 * Helpers
	 * ------------------------------------------------------------------ */

	/**
	 * CSS-style cubic-bezier easing function (x1, y1, x2, y2).
	 */
	function bezier(x1, y1, x2, y2) {
		var cx = 3 * x1, bx = 3 * (x2 - x1) - cx, ax = 1 - cx - bx;
		var cy = 3 * y1, by = 3 * (y2 - y1) - cy, ay = 1 - cy - by;
		function sx(t) { return ((ax * t + bx) * t + cx) * t; }
		function sy(t) { return ((ay * t + by) * t + cy) * t; }
		function dx(t) { return (3 * ax * t + 2 * bx) * t + cx; }
		function solve(x) {
			var t = x, i, d, lo = 0, hi = 1;
			for (i = 0; i < 8; i++) {
				d = sx(t) - x;
				if (Math.abs(d) < 1e-6) { return t; }
				var dd = dx(t);
				if (Math.abs(dd) < 1e-6) { break; }
				t -= d / dd;
			}
			t = x;
			while (lo < hi) {
				d = sx(t);
				if (Math.abs(d - x) < 1e-6) { return t; }
				if (x > d) { lo = t; } else { hi = t; }
				t = (hi - lo) / 2 + lo;
				if (hi - lo < 1e-7) { break; }
			}
			return t;
		}
		return function (x) {
			if (x <= 0) { return 0; }
			if (x >= 1) { return 1; }
			return sy(solve(x));
		};
	}

	var EASE = bezier(0.75, 0, 0.25, 1);

	function prefersReduced() {
		return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
	}

	function pad(n, digits) {
		var s = String(n);
		while (s.length < digits) { s = '0' + s; }
		return s;
	}

	function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }

	/* ------------------------------------------------------------------ *
	 * Slider
	 * ------------------------------------------------------------------ */

	function Slider(root) {
		var gsap = window.gsap;
		var self = this;

		this.root = root;
		this.stage = root.querySelector('.cph-rs__stage');
		this.slides = Array.prototype.slice.call(root.querySelectorAll('.cph-rs__slide'));
		this.n = this.slides.length;
		this.index = 0;
		this.busy = false;
		this.tl = null;
		this.loop = root.dataset.loop !== 'false';
		this.vertical = root.dataset.direction === 'vertical';
		this.duration = clamp((parseInt(root.dataset.duration, 10) || 1300) / 1000, 0.8, 2.4);
		this.digits = parseInt(root.dataset.digits, 10) || 2;
		this.reduced = prefersReduced();

		this.peek = root.querySelector('.cph-rs__peek');
		this.peekMedia = root.querySelector('.cph-rs__peek-media');
		this.peekImg = root.querySelector('.cph-rs__peek-img');
		this.peekCaption = root.querySelector('.cph-rs__peek-caption');
		this.peekLabel = root.querySelector('.cph-rs__peek-label');
		this.peekProgress = root.querySelector('.cph-rs__peek-progress');
		this.prevBtn = root.querySelector('.cph-rs__prev');
		this.nextBtn = root.querySelector('.cph-rs__next');
		this.pauseBtn = root.querySelector('.cph-rs__pause');
		this.counterCur = root.querySelector('.cph-rs__count-current');
		this.caption = root.querySelector('.cph-rs__caption');
		this.sr = root.querySelector('.cph-rs__sr');

		if (!this.stage || this.n < 1) { return; }

		// Start on whichever slide the markup marks active (always the first).
		this.slides.forEach(function (s, i) { if (s.classList.contains('is-active')) { self.index = i; } });

		this.measure();
		this.setupCounter();
		this.setupCaption();

		if (this.n > 1) {
			[this.prevBtn, this.nextBtn, this.peek, this.pauseBtn].forEach(function (b) { if (b) { b.hidden = false; } });
			this.bindControls();
			this.bindDrag();
			this.bindKeys();
			this.setupAutoplay();
		}

		// A focus stop for the arrow keys; a single photo has nothing to move through.
		if (this.n > 1 && !root.hasAttribute('tabindex')) { root.tabIndex = 0; }

		this.syncSlides();
		this.updatePeek(false);
		this.updateButtons();
		this.preload();

		if (window.ResizeObserver) {
			this.ro = new ResizeObserver(function () { self.measure(); });
			this.ro.observe(this.stage);
		} else {
			window.addEventListener('resize', function () { self.measure(); });
		}

		// Respect a reduced-motion change while the page is open.
		if (window.matchMedia) {
			var mq = window.matchMedia('(prefers-reduced-motion: reduce)');
			var onMq = function () { self.reduced = mq.matches; if (self.reduced) { self.stopAutoplay(true); } };
			if (mq.addEventListener) { mq.addEventListener('change', onMq); } else if (mq.addListener) { mq.addListener(onMq); }
		}

		root.classList.add('is-ready');
		gsap.set(this.root, { '--cph-rs-ready': 1 });
	}

	Slider.prototype.measure = function () {
		var r = this.stage.getBoundingClientRect();
		this.W = r.width || 1;
		this.H = r.height || 1;
		// Keep the peek tile at the stage's aspect so its expansion is seamless.
		if (this.peekMedia) { this.peekMedia.style.aspectRatio = this.W + ' / ' + this.H; }
	};

	Slider.prototype.wrap = function (i) {
		if (this.loop) { return (i % this.n + this.n) % this.n; }
		return i < 0 || i >= this.n ? -1 : i;
	};

	Slider.prototype.img = function (i) {
		return this.slides[i] ? this.slides[i].querySelector('.cph-rs__img') : null;
	};

	Slider.prototype.captionOf = function (i) {
		return (this.slides[i] && this.slides[i].getAttribute('data-caption')) || '';
	};

	/* ---------- slide state / a11y ---------- */

	Slider.prototype.syncSlides = function () {
		var self = this;
		this.slides.forEach(function (s, i) {
			var active = i === self.index;
			s.classList.toggle('is-active', active);
			if (active) {
				s.removeAttribute('aria-hidden');
				s.inert = false;
			} else {
				s.setAttribute('aria-hidden', 'true');
				s.inert = true;
			}
		});
	};

	Slider.prototype.updateButtons = function () {
		if (this.loop) { return; }
		var atStart = this.index === 0, atEnd = this.index === this.n - 1;
		if (this.prevBtn) { this.prevBtn.disabled = atStart; }
		if (this.nextBtn) { this.nextBtn.disabled = atEnd; }
	};

	Slider.prototype.announce = function () {
		if (!this.sr) { return; }
		var cap = this.captionOf(this.index);
		this.sr.textContent = 'Slide ' + (this.index + 1) + ' of ' + this.n + (cap ? ': ' + cap : '');
	};

	Slider.prototype.preload = function () {
		var self = this;
		[this.wrap(this.index + 1), this.wrap(this.index - 1)].forEach(function (i) {
			var im = i >= 0 ? self.img(i) : null;
			if (!im) { return; }
			if (im.loading === 'lazy') { im.loading = 'eager'; }
			if (im.decode) {
				var go = function () { im.decode().catch(function () {}); };
				if (im.complete && im.naturalWidth) { go(); } else { im.addEventListener('load', go, { once: true }); }
			}
		});
	};

	/* ---------- peek tile ---------- */

	Slider.prototype.updatePeek = function (animate) {
		if (!this.peek) { return; }
		var gsap = window.gsap;
		var next = this.wrap(this.index + 1);
		if (next < 0) {
			this.peek.hidden = true;
			return;
		}
		this.peek.hidden = false;
		var cap = this.captionOf(next);
		if (this.peekCaption) { this.peekCaption.textContent = cap; }
		this.peek.classList.toggle('has-caption', !!cap);
		this.peek.setAttribute('aria-label', cap ? 'Next slide: ' + cap : 'Next slide');

		var src = this.img(next);
		var peekImg = this.peekImg;
		if (src && peekImg) {
			var setSrc = function () {
				var url = src.currentSrc || src.src;
				if (url && peekImg.getAttribute('src') !== url) { peekImg.src = url; }
			};
			if (src.loading === 'lazy') { src.loading = 'eager'; }
			if (src.complete && src.naturalWidth) { setSrc(); } else { src.addEventListener('load', setSrc, { once: true }); }
		}

		gsap.killTweensOf([this.peek, this.peekLabel]);
		gsap.set(this.peekMedia, { visibility: 'visible' });
		if (animate && !this.reduced) {
			gsap.fromTo(this.peek, { autoAlpha: 0, y: 10 }, { autoAlpha: 1, y: 0, duration: 0.7, delay: 0.05, ease: 'power3.out', clearProps: 'transform' });
			if (this.peekLabel) { gsap.fromTo(this.peekLabel, { autoAlpha: 0 }, { autoAlpha: 1, duration: 0.5, delay: 0.25 }); }
		} else {
			gsap.set(this.peek, { autoAlpha: 1 });
			if (this.peekLabel) { gsap.set(this.peekLabel, { autoAlpha: 1 }); }
		}
	};

	/* ---------- counter + caption roll ---------- */

	Slider.prototype.setupCounter = function () {
		if (!this.counterCur) { return; }
		var existing = this.counterCur.querySelectorAll('.cph-rs__digit');
		if (existing.length) {
			this.digitSlots = Array.prototype.slice.call(existing);
			return;
		}
		var text = this.counterCur.textContent.trim();
		this.counterCur.textContent = '';
		this.digitSlots = [];
		for (var i = 0; i < text.length; i++) {
			var slot = document.createElement('span');
			slot.className = 'cph-rs__digit';
			var inner = document.createElement('span');
			inner.textContent = text.charAt(i);
			slot.appendChild(inner);
			this.counterCur.appendChild(slot);
			this.digitSlots.push(slot);
		}
	};

	Slider.prototype.setupCaption = function () {
		if (!this.caption) { return; }
		this.caption.classList.toggle('is-empty', !this.captionOf(this.index));
	};

	Slider.prototype.roll = function (dir, instant) {
		var gsap = window.gsap;
		var self = this;
		var dur = instant ? 0 : Math.min(this.duration, 1.1);
		var y = dir > 0 ? 100 : -100;

		if (this.digitSlots) {
			var str = pad(this.index + 1, this.digits);
			this.digitSlots.forEach(function (slot, i) {
				var cur = slot.lastElementChild;
				var ch = str.charAt(i);
				if (cur && cur.textContent === ch) { return; }
				var el = document.createElement('span');
				el.textContent = ch;
				slot.appendChild(el);
				if (instant || self.reduced) {
					while (slot.firstElementChild !== el) { slot.removeChild(slot.firstElementChild); }
					return;
				}
				var delay = (self.digitSlots.length - 1 - i) * 0.06;
				gsap.fromTo(el, { yPercent: y }, { yPercent: 0, duration: dur, delay: delay, ease: EASE });
				if (cur) {
					gsap.to(cur, { yPercent: -y, duration: dur, delay: delay, ease: EASE, onComplete: function () { if (cur.parentNode) { cur.parentNode.removeChild(cur); } } });
				}
			});
		}

		if (this.caption) {
			var old = this.caption.querySelectorAll('.cph-rs__caption-text');
			var text = this.captionOf(this.index);
			var nu = document.createElement('span');
			nu.className = 'cph-rs__caption-text';
			nu.textContent = text;
			this.caption.appendChild(nu);
			this.caption.classList.toggle('is-empty', !text);
			if (instant || this.reduced) {
				Array.prototype.forEach.call(old, function (o) { o.parentNode.removeChild(o); });
				if (this.reduced && !instant) { gsap.fromTo(nu, { autoAlpha: 0 }, { autoAlpha: 1, duration: 0.4 }); }
				return;
			}
			gsap.fromTo(nu, { yPercent: y * 0.6, autoAlpha: 0 }, { yPercent: 0, autoAlpha: 1, duration: dur, delay: 0.08, ease: EASE });
			Array.prototype.forEach.call(old, function (o) {
				gsap.to(o, { yPercent: -y * 0.6, autoAlpha: 0, duration: dur * 0.7, ease: EASE, onComplete: function () { if (o.parentNode) { o.parentNode.removeChild(o); } } });
			});
		}
	};

	/* ---------- timelines ---------- */

	/**
	 * Linear (ease: none) timeline for a wipe from the current slide to `to`.
	 * dir 1 = forward (edge travels right-to-left / bottom-to-top).
	 */
	Slider.prototype.buildWipe = function (to, dir) {
		var gsap = window.gsap;
		var inc = this.slides[to], out = this.slides[this.index];
		var incImg = this.img(to), outImg = this.img(this.index);
		var tl = gsap.timeline({ paused: true });
		inc.classList.add('is-incoming');
		tl.data = { to: to, dir: dir, mode: 'wipe', inc: inc, out: out, imgs: [incImg, outImg] };

		if (this.reduced) {
			tl.fromTo(inc, { opacity: 0 }, { opacity: 1, duration: 1, ease: 'none' }, 0);
			return tl;
		}

		var start;
		if (this.vertical) {
			start = dir > 0 ? 'inset(100% 0% 0% 0%)' : 'inset(0% 0% 100% 0%)';
		} else {
			start = dir > 0 ? 'inset(0% 0% 0% 100%)' : 'inset(0% 100% 0% 0%)';
		}
		var axis = this.vertical ? 'yPercent' : 'xPercent';
		var fromInc = { scale: 1.1, transformOrigin: '50% 50%' };
		var toInc = { scale: 1, duration: 1, ease: 'none' };
		var fromOut = { transformOrigin: '50% 50%' };
		var toOut = { duration: 1, ease: 'none' };
		// Incoming drifts against the edge; outgoing drifts with it.
		fromInc[axis] = -dir * 5;
		toInc[axis] = 0;
		fromOut[axis] = 0;
		toOut[axis] = -dir * 6;

		tl.fromTo(inc, { clipPath: start }, { clipPath: 'inset(0% 0% 0% 0%)', duration: 1, ease: 'none' }, 0);
		if (incImg) { tl.fromTo(incImg, fromInc, toInc, 0); }
		if (outImg) { tl.fromTo(outImg, fromOut, toOut, 0); }
		return tl;
	};

	/**
	 * Linear timeline that grows the peek tile into the stage. The incoming
	 * slide starts clipped (and scaled) to exactly the tile's rect, so the
	 * hand-off from tile to slide is invisible.
	 */
	Slider.prototype.buildExpand = function (to) {
		var gsap = window.gsap;
		if (this.reduced || !this.peekMedia) { return this.buildWipe(to, 1); }
		this.measure();
		var inc = this.slides[to], out = this.slides[this.index];
		var incImg = this.img(to), outImg = this.img(this.index);
		var s = this.stage.getBoundingClientRect();
		var r = this.peekMedia.getBoundingClientRect();
		var top = r.top - s.top, left = r.left - s.left;
		var right = s.right - r.right, bottom = s.bottom - r.bottom;
		var radius = parseFloat(getComputedStyle(this.peekMedia).borderTopLeftRadius) || 0;
		var tl = gsap.timeline({ paused: true });
		inc.classList.add('is-incoming');
		tl.data = { to: to, dir: 1, mode: 'expand', inc: inc, out: out, imgs: [incImg, outImg] };

		gsap.set(this.peekMedia, { visibility: 'hidden' });
		tl.fromTo(inc,
			{ clipPath: 'inset(' + top + 'px ' + right + 'px ' + bottom + 'px ' + left + 'px round ' + radius + 'px)' },
			{ clipPath: 'inset(0px 0px 0px 0px round 0px)', duration: 1, ease: 'none' }, 0);
		if (incImg) {
			tl.fromTo(incImg,
				{ x: left, y: top, scale: r.width / this.W, transformOrigin: '0 0' },
				{ x: 0, y: 0, scale: 1, duration: 1, ease: 'none' }, 0);
		}
		if (outImg) {
			// The current photo recedes slightly, away from the tile's corner.
			var ox = left > this.W / 2 ? '0%' : '100%';
			var oy = top > this.H / 2 ? '0%' : '100%';
			tl.fromTo(outImg, { scale: 1, transformOrigin: ox + ' ' + oy }, { scale: 1.06, duration: 1, ease: 'none' }, 0);
		}
		if (this.peekLabel) { tl.to(this.peekLabel, { autoAlpha: 0, duration: 0.18, ease: 'none' }, 0); }
		return tl;
	};

	/** Undo a timeline that was settled back to 0 (or abandoned). */
	Slider.prototype.discard = function (tl) {
		var gsap = window.gsap;
		if (!tl) { return; }
		tl.progress(0).kill();
		gsap.set(tl.data.inc, { clearProps: 'clipPath,opacity' });
		gsap.set(tl.data.imgs.filter(Boolean), { clearProps: 'transform' });
		tl.data.inc.classList.remove('is-incoming');
		if (tl.data.mode === 'expand' && this.peekMedia) {
			gsap.set(this.peekMedia, { visibility: 'visible' });
			if (this.peekLabel) { gsap.set(this.peekLabel, { autoAlpha: 1 }); }
		}
		if (this.tl === tl) { this.tl = null; }
	};

	/** Finish a completed timeline: the incoming slide becomes current. */
	Slider.prototype.commit = function (tl, rolled) {
		var gsap = window.gsap;
		var d = tl.data;
		var prevIndex = this.index;
		tl.kill();
		this.index = d.to;
		d.inc.classList.remove('is-incoming');
		gsap.set(d.inc, { clearProps: 'clipPath,opacity' });
		gsap.set(d.imgs.filter(Boolean), { clearProps: 'transform' });
		this.syncSlides();
		if (!rolled) { this.roll(d.dir, false); }
		this.updatePeek(true);
		this.updateButtons();
		this.announce();
		this.preload();
		this.tl = null;
		this.busy = false;
		this.root.dispatchEvent(new CustomEvent('cph-rs:change', { detail: { index: this.index, previous: prevIndex } }));
		this.restartAutoplay();
	};

	/**
	 * Animate to slide `to`. mode 'wipe' or 'expand'.
	 */
	Slider.prototype.go = function (to, dir, mode) {
		var gsap = window.gsap;
		var self = this;
		if (this.busy || to < 0 || to === this.index) { return; }

		var tl = this.tl && this.tl.data.to === to && this.tl.data.mode === mode ? this.tl : null;
		if (!tl) {
			if (this.tl) { this.discard(this.tl); }
			tl = mode === 'expand' ? this.buildExpand(to) : this.buildWipe(to, dir);
		}
		if (this.hintTween) { this.hintTween.kill(); this.hintTween = null; }
		this.tl = tl;
		this.busy = true;
		this.root.classList.add('is-animating');

		if (this.peek && mode !== 'expand') {
			gsap.killTweensOf(this.peek);
			gsap.to(this.peek, { autoAlpha: 0, duration: 0.25, ease: 'power1.out' });
		}

		// Counter and caption start with the motion, not after it.
		var target = this.index;
		this.index = to;
		this.roll(dir, false);
		this.index = target;

		var dur = this.reduced ? 0.5 : this.duration * (1 - tl.progress());
		gsap.to(tl, {
			progress: 1,
			duration: Math.max(0.3, dur),
			ease: this.reduced ? 'none' : EASE,
			onComplete: function () {
				self.root.classList.remove('is-animating');
				self.commit(tl, true);
			}
		});
	};

	Slider.prototype.next = function (mode) {
		this.go(this.wrap(this.index + 1), 1, mode || 'wipe');
	};

	Slider.prototype.prev = function () {
		this.go(this.wrap(this.index - 1), -1, 'wipe');
	};

	/* ---------- controls ---------- */

	Slider.prototype.bindControls = function () {
		var self = this;
		var gsap = window.gsap;
		if (this.prevBtn) { this.prevBtn.addEventListener('click', function () { self.userAction(); self.prev(); }); }
		if (this.nextBtn) { this.nextBtn.addEventListener('click', function () { self.userAction(); self.next('wipe'); }); }
		if (!this.peek) { return; }

		this.peek.addEventListener('click', function () {
			self.userAction();
			self.next('expand');
		});

		// Hover hint: the tile starts to open toward the stage.
		this.peek.addEventListener('pointerenter', function (e) {
			if (e.pointerType === 'touch' || self.busy || self.reduced || self.dragging) { return; }
			var to = self.wrap(self.index + 1);
			if (to < 0) { return; }
			if (!self.tl || self.tl.data.mode !== 'expand') {
				if (self.tl) { self.discard(self.tl); }
				self.tl = self.buildExpand(to);
			}
			if (self.hintTween) { self.hintTween.kill(); }
			self.hintTween = gsap.to(self.tl, { progress: 0.045, duration: 0.7, ease: 'power3.out' });
		});
		this.peek.addEventListener('pointerleave', function () {
			if (self.busy || !self.tl || self.tl.data.mode !== 'expand') { return; }
			var tl = self.tl;
			if (self.hintTween) { self.hintTween.kill(); }
			self.hintTween = gsap.to(tl, {
				progress: 0, duration: 0.5, ease: 'power2.out',
				onComplete: function () { if (!self.busy && self.tl === tl) { self.discard(tl); } }
			});
		});
	};

	Slider.prototype.bindKeys = function () {
		var self = this;
		this.root.addEventListener('keydown', function (e) {
			var t = e.target;
			if (t && /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName)) { return; }
			if (e.key === 'ArrowRight') { e.preventDefault(); self.userAction(); self.next('wipe'); }
			if (e.key === 'ArrowLeft') { e.preventDefault(); self.userAction(); self.prev(); }
		});
	};

	/* ---------- drag to scrub ---------- */

	Slider.prototype.bindDrag = function () {
		var self = this;
		var gsap = window.gsap;
		var Draggable = window.Draggable;
		var Inertia = window.InertiaPlugin;
		if (!Draggable) { return; }

		var proxy = document.createElement('div');
		var startX = 0;
		var span = function () { return self.W * 0.8; };
		if (Inertia && Inertia.track) { Inertia.track(proxy, 'x'); }

		this.draggable = Draggable.create(proxy, {
			trigger: this.stage,
			type: 'x',
			minimumMovement: 6,
			dragClickables: false,
			allowContextMenu: true,
			onPress: function () {
				gsap.set(proxy, { x: 0 });
				startX = 0;
				this.update();
			},
			onDragStart: function () {
				if (self.busy) { this.endDrag(); return; }
				self.dragging = true;
				self.userAction();
				if (self.hintTween) { self.hintTween.kill(); self.hintTween = null; }
				if (self.tl) { self.discard(self.tl); }
				self.root.classList.add('is-dragging');
				if (self.peek) { gsap.killTweensOf(self.peek); gsap.to(self.peek, { autoAlpha: 0, duration: 0.2 }); }
			},
			onDrag: function () {
				if (!self.dragging) { return; }
				var dx = this.x - startX;
				var dir = dx < 0 ? 1 : -1;
				var to = self.wrap(self.index + dir);
				if (!self.tl || self.tl.data.dir !== dir) {
					if (self.tl) { self.discard(self.tl); }
					if (to < 0 || dx === 0) { return; }
					self.tl = self.buildWipe(to, dir);
				}
				self.tl.progress(clamp(Math.abs(dx) / span(), 0, 1));
			},
			onDragEnd: function () {
				if (!self.dragging) { return; }
				self.dragging = false;
				self.root.classList.remove('is-dragging');
				var tl = self.tl;
				if (!tl) { self.updatePeek(true); return; }
				var p = tl.progress();
				var vx = Inertia && Inertia.getVelocity ? Inertia.getVelocity(proxy, 'x') : 0;
				var vp = (-vx * tl.data.dir) / span(); // progress units per second, + = forward
				var complete = p > 0.33 || (vp > 0.6 && p > 0.04);
				if (vp < -0.6) { complete = false; }
				var end = complete ? 1 : 0;
				var state = { p: p };
				self.busy = true;
				if (complete) {
					var target = self.index;
					self.index = tl.data.to;
					self.roll(tl.data.dir, false);
					self.index = target;
				}
				var onUpdate = function () { tl.progress(clamp(state.p, 0, 1)); };
				var done = function () {
					if (complete) {
						self.commit(tl, true);
					} else {
						self.discard(tl);
						self.busy = false;
						self.updatePeek(true);
						self.restartAutoplay();
					}
				};
				if (Inertia && !self.reduced) {
					gsap.to(state, {
						inertia: { p: { velocity: complete ? Math.max(vp, 0.4) : Math.min(vp, -0.4), end: end } },
						duration: { min: 0.35, max: complete ? 1 : 0.7 },
						onUpdate: onUpdate,
						onComplete: done
					});
				} else {
					gsap.to(state, { p: end, duration: 0.5, ease: 'power3.out', onUpdate: onUpdate, onComplete: done });
				}
			}
		})[0];
	};

	/* ---------- autoplay ---------- */

	Slider.prototype.setupAutoplay = function () {
		var self = this;
		this.autoplay = this.root.dataset.autoplay === 'true';
		if (!this.autoplay) { return; }
		this.interval = clamp(parseFloat(this.root.dataset.interval) || 6, 3, 30);
		this.userPaused = false;
		this.hovered = false;
		this.focused = false;
		this.inView = false;

		if (this.reduced) {
			// Starts paused; the button offers Play.
			this.userPaused = true;
		}

		this.root.addEventListener('pointerenter', function (e) { if (e.pointerType !== 'touch') { self.hovered = true; self.restartAutoplay(); } });
		this.root.addEventListener('pointerleave', function () { self.hovered = false; self.restartAutoplay(); });
		this.root.addEventListener('focusin', function () { self.focused = true; self.restartAutoplay(); });
		this.root.addEventListener('focusout', function (e) {
			if (!self.root.contains(e.relatedTarget)) { self.focused = false; self.restartAutoplay(); }
		});
		if (this.pauseBtn) {
			this.pauseBtn.addEventListener('click', function () {
				self.userPaused = !self.userPaused;
				self.restartAutoplay();
			});
		}
		if (window.IntersectionObserver) {
			new IntersectionObserver(function (entries) {
				self.inView = entries[0].isIntersecting;
				self.restartAutoplay();
			}, { threshold: 0.25 }).observe(this.root);
		} else {
			this.inView = true;
		}
		this.restartAutoplay();
	};

	Slider.prototype.userAction = function () {
		// Any manual navigation restarts the countdown (it does not stop autoplay).
	};

	Slider.prototype.stopAutoplay = function (byUser) {
		if (byUser) { this.userPaused = true; }
		this.restartAutoplay();
	};

	Slider.prototype.restartAutoplay = function () {
		var gsap = window.gsap;
		var self = this;
		if (!this.autoplay) { return; }
		if (this.timer) { this.timer.kill(); this.timer = null; }
		if (this.progressTween) { this.progressTween.kill(); this.progressTween = null; }

		var running = !this.userPaused && !this.hovered && !this.focused && this.inView && !this.reduced;
		this.root.classList.toggle('is-playing', running);
		if (this.sr) { this.sr.setAttribute('aria-live', running ? 'off' : 'polite'); }
		if (this.pauseBtn) {
			this.pauseBtn.setAttribute('aria-label', this.userPaused ? this.pauseBtn.dataset.labelPlay : this.pauseBtn.dataset.labelPause);
			this.pauseBtn.classList.toggle('is-paused', this.userPaused);
		}
		if (this.peekProgress) { gsap.set(this.peekProgress, { scaleX: 0 }); }
		if (!running || this.busy) { return; }

		if (this.peekProgress) {
			this.progressTween = gsap.fromTo(this.peekProgress, { scaleX: 0 }, { scaleX: 1, duration: this.interval, ease: 'none' });
		}
		this.timer = gsap.delayedCall(this.interval, function () {
			self.timer = null;
			if (self.wrap(self.index + 1) < 0) { return; }
			self.next('expand');
		});
	};

	/* ------------------------------------------------------------------ *
	 * Boot
	 * ------------------------------------------------------------------ */

	function initAll(scope) {
		if (!window.gsap) { return; }
		if (window.Draggable && window.InertiaPlugin && window.gsap.registerPlugin) {
			window.gsap.registerPlugin(window.Draggable, window.InertiaPlugin);
		}
		var nodes = (scope || document).querySelectorAll ? (scope || document).querySelectorAll(SELECTOR) : [];
		Array.prototype.forEach.call(nodes, function (el) {
			if (el.dataset.rsInit === 'true') { return; }
			el.dataset.rsInit = 'true';
			try {
				el.cphRevealSlider = new Slider(el);
			} catch (err) {
				if (window.console) { window.console.error('cph-reveal-slider:', err); }
			}
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { initAll(); });
	} else {
		initAll();
	}

	// Sliders added later (WPBakery frontend editor, AJAX content).
	if (window.MutationObserver) {
		new MutationObserver(function (muts) {
			for (var i = 0; i < muts.length; i++) {
				for (var j = 0; j < muts[i].addedNodes.length; j++) {
					var node = muts[i].addedNodes[j];
					if (node.nodeType !== 1) { continue; }
					if ((node.matches && node.matches(SELECTOR)) || (node.querySelector && node.querySelector(SELECTOR))) {
						initAll(node.parentNode || document);
						return;
					}
				}
			}
		}).observe(document.documentElement, { childList: true, subtree: true });
	}

	window.CPHRevealSlider = { init: initAll };
})();
