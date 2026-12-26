/* Motherhood Preschool & Daycare — front-end interactions */
(function () {
  'use strict';
  var d = document, root = d.documentElement;
  var $ = function (s, c) { return (c || d).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); };
  var store = {
    get: function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
    set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
  };

  /* ---------------- theme: light / dark + palettes ---------------- */
  $$('[data-mode-toggle]').forEach(function (modeBtn) {
    modeBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      store.set('mh-mode', next);
    });
  });
  var palBtn = $('[data-palette-toggle]'), palPop = $('[data-palette-pop]');
  function markSwatch() {
    var p = root.getAttribute('data-palette');
    $$('.swatch').forEach(function (s) { s.classList.toggle('active', s.getAttribute('data-palette') === p); });
  }
  if (palBtn && palPop) {
    markSwatch();
    palBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = palPop.classList.toggle('open');
      palBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    $$('.swatch').forEach(function (s) {
      s.addEventListener('click', function () {
        var p = s.getAttribute('data-palette');
        root.setAttribute('data-palette', p);
        store.set('mh-palette', p);
        markSwatch();
      });
    });
    d.addEventListener('click', function (e) { if (!palPop.contains(e.target)) palPop.classList.remove('open'); });
  }

  /* ---------------- header ---------------- */
  var header = $('[data-header]'), toTop = $('[data-to-top]');
  function onScroll() {
    var y = window.scrollY || 0;
    if (header) header.classList.toggle('scrolled', y > 30);
    if (toTop) toTop.classList.toggle('show', y > 700);
  }
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });
  if (toTop) toTop.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });

  var navToggle = $('[data-nav-toggle]');
  if (navToggle) {
    navToggle.addEventListener('click', function () {
      var open = d.body.classList.toggle('nav-open');
      navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    d.addEventListener('click', function (e) {
      if (d.body.classList.contains('nav-open') && !e.target.closest('.main-nav') && !e.target.closest('[data-nav-toggle]')) {
        d.body.classList.remove('nav-open');
      }
    });
  }
  $$('.drop-btn').forEach(function (b) {
    b.addEventListener('click', function (e) {
      e.stopPropagation();
      var li = b.parentElement, open = li.classList.toggle('open');
      b.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  });
  d.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      d.body.classList.remove('nav-open');
      $$('.has-drop.open').forEach(function (l) { l.classList.remove('open'); });
      if (palPop) palPop.classList.remove('open');
      closeLightbox();
    }
  });

  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var finePointer = window.matchMedia('(pointer: fine)').matches;

  /* ---------------- scroll progress bar ---------------- */
  var bar = $('[data-progress]');
  if (bar) {
    var tick = false;
    window.addEventListener('scroll', function () {
      if (tick) return;
      tick = true;
      requestAnimationFrame(function () {
        var h = d.documentElement.scrollHeight - window.innerHeight;
        bar.style.transform = 'scaleX(' + (h > 0 ? Math.min(1, window.scrollY / h) : 0) + ')';
        tick = false;
      });
    }, { passive: true });
  }

  /* ---------------- hero headings: words rise in one by one ---------------- */
  function splitWords(h) {
    var wi = 0;
    var walk = function (node) {
      Array.prototype.slice.call(node.childNodes).forEach(function (n) {
        if (n.nodeType === 3 && n.textContent.trim()) {
          var frag = d.createDocumentFragment();
          n.textContent.split(/(\s+)/).forEach(function (part) {
            if (!part) return;
            if (/^\s+$/.test(part)) { frag.appendChild(d.createTextNode(' ')); return; }
            var sp = d.createElement('span');
            sp.className = 'w';
            sp.style.setProperty('--wd', (0.15 + wi++ * 0.09) + 's');
            sp.textContent = part;
            frag.appendChild(sp);
          });
          n.parentNode.replaceChild(frag, n);
        } else if (n.nodeType === 1 && n.classList.contains('hl')) {
          walk(n);
        }
      });
    };
    walk(h);
  }
  if (!reduceMotion && !root.classList.contains('no-anim')) {
    $$('.hero .hero-title, .hero h1:not(.hero-title), .page-hero h1').forEach(splitWords);
    $$('.why-title').forEach(splitWords);
  }
  function replayWords(slide) {
    $$('.w', slide).forEach(function (w) { w.style.animation = 'none'; void w.offsetWidth; w.style.animation = ''; });
  }

  /* ---------------- hero slider ---------------- */
  var slider = $('[data-hero-slider]');
  if (slider) {
    var slides = $$('[data-slide]', slider), dots = $$('[data-slide-dot]', slider), cur = 0, timer = null, ms = 6500;
    slider.style.setProperty('--slide-ms', ms + 'ms');
    var go = function (n) {
      if (slides.length < 2) return;
      slides[cur].classList.remove('is-active'); slides[cur].setAttribute('aria-hidden', 'true');
      if (dots[cur]) dots[cur].classList.remove('on');
      cur = (n + slides.length) % slides.length;
      slides[cur].classList.add('is-active'); slides[cur].removeAttribute('aria-hidden');
      if (dots[cur]) { dots[cur].classList.remove('on'); void dots[cur].offsetWidth; dots[cur].classList.add('on'); }
      replayWords(slides[cur]);
      restart();
    };
    var restart = function () { clearInterval(timer); if (slides.length > 1 && !root.classList.contains('no-anim')) timer = setInterval(function () { go(cur + 1); }, ms); };
    var prevB = $('[data-slide-prev]', slider), nextB = $('[data-slide-next]', slider);
    if (prevB) prevB.addEventListener('click', function () { go(cur - 1); });
    if (nextB) nextB.addEventListener('click', function () { go(cur + 1); });
    dots.forEach(function (dt) { dt.addEventListener('click', function () { go(+dt.getAttribute('data-slide-dot')); }); });
    slider.addEventListener('mouseenter', function () { clearInterval(timer); slider.setAttribute('data-paused', ''); });
    slider.addEventListener('mouseleave', function () { slider.removeAttribute('data-paused'); restart(); });
    var sx = null;
    slider.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
    slider.addEventListener('touchend', function (e) { if (sx === null) return; var dx = e.changedTouches[0].clientX - sx; if (Math.abs(dx) > 50) go(cur + (dx < 0 ? 1 : -1)); sx = null; });
    restart();
  }

  /* ---------------- photos / videos tabs + filters ---------------- */
  $$('[data-media-tabs]').forEach(function (tabsBox) {
    var section = tabsBox.parentElement;
    $$('[data-media]', tabsBox).forEach(function (b) {
      b.addEventListener('click', function () {
        $$('[data-media]', tabsBox).forEach(function (x) { x.classList.toggle('on', x === b); });
        $$('[data-media-panel]', section).forEach(function (p) { p.hidden = p.getAttribute('data-media-panel') !== b.getAttribute('data-media'); });
        $$('[data-media-panel]:not([hidden]) [data-reveal]', section).forEach(function (el) { el.classList.add('in'); });
      });
    });
  });
  $$('[data-mfilter]').forEach(function (chip) {
    chip.addEventListener('click', function () {
      var f = chip.getAttribute('data-mfilter');
      $$('[data-mfilter]').forEach(function (c) { c.classList.toggle('on', c === chip); });
      $$('[data-tags]').forEach(function (it) {
        var ok = !f || (' ' + it.getAttribute('data-tags') + ' ').indexOf(' ' + f + ' ') !== -1;
        it.classList.toggle('is-filtered', !ok);
      });
    });
  });

  /* ---------------- sparkle cursor trail ---------------- */
  if (root.classList.contains('cursor-trail') && finePointer && !reduceMotion) {
    var lastT = 0, sym = ['✦', '★', '♥', '✿', '●'], cols = ['#ffb21d', '#ff4f9a', '#27b6f5', '#7bd35a', '#7b4dff'];
    d.addEventListener('mousemove', function (e) {
      var now = Date.now();
      if (now - lastT < 45) return;
      lastT = now;
      var dot = d.createElement('span');
      dot.className = 'trail-dot';
      var k = Math.floor(Math.random() * sym.length);
      dot.textContent = sym[k];
      dot.style.color = cols[Math.floor(Math.random() * cols.length)];
      dot.style.left = e.clientX + 'px';
      dot.style.top = e.clientY + 'px';
      dot.style.fontSize = (10 + Math.random() * 8) + 'px';
      d.body.appendChild(dot);
      setTimeout(function () { dot.remove(); }, 900);
    }, { passive: true });
  }

  /* ---------------- 3D tilt on cards ---------------- */
  if (finePointer && !reduceMotion && root.classList.contains('fun-hover')) {
    $$('.center-card, .info-card, .post-card, .plan, .why-item, .stat-box, .award, .fr-model').forEach(function (card) {
      card.setAttribute('data-tilt', '');
      card.addEventListener('mousemove', function (e) {
        var r = card.getBoundingClientRect();
        var x = (e.clientX - r.left) / r.width - 0.5, y = (e.clientY - r.top) / r.height - 0.5;
        card.style.transition = 'transform .1s linear, box-shadow .4s';
        card.style.transform = 'perspective(900px) translateY(-6px) rotateX(' + (-y * 7) + 'deg) rotateY(' + (x * 7) + 'deg)';
      });
      card.addEventListener('mouseleave', function () {
        card.style.transition = 'transform .6s cubic-bezier(.22,1,.36,1), box-shadow .4s';
        card.style.transform = '';
      });
    });

    /* magnetic big buttons */
    $$('.btn-lg').forEach(function (b) {
      b.addEventListener('mousemove', function (e) {
        var r = b.getBoundingClientRect();
        b.style.transform = 'translate(' + ((e.clientX - r.left - r.width / 2) * 0.18) + 'px,' + ((e.clientY - r.top - r.height / 2) * 0.3 - 3) + 'px)';
      });
      b.addEventListener('mouseleave', function () { b.style.transform = ''; });
    });
  }

  /* ---------------- reveal on scroll ---------------- */
  var revealEls = $$('[data-reveal]');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    revealEls.forEach(function (el) { io.observe(el); });
  } else {
    revealEls.forEach(function (el) { el.classList.add('in'); });
  }

  /* ---------------- animated counters ---------------- */
  function countUp(el) {
    var raw = el.getAttribute('data-count') || el.textContent;
    var m = raw.match(/^(\D*)(\d+(?:\.\d+)?)(.*)$/);
    if (!m) return;
    var pre = m[1], target = parseFloat(m[2]), post = m[3], start = null, dur = 1600;
    function step(ts) {
      if (!start) start = ts;
      var p = Math.min((ts - start) / dur, 1), eased = 1 - Math.pow(1 - p, 3);
      el.textContent = pre + Math.round(target * eased) + post;
      if (p < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }
  var counters = $$('[data-count]');
  if (counters.length && 'IntersectionObserver' in window) {
    var cio = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { countUp(en.target); cio.unobserve(en.target); } });
    }, { threshold: 0.6 });
    counters.forEach(function (c) { cio.observe(c); });
  }

  /* ---------------- hero parallax ---------------- */
  var hero = $('[data-parallax]');
  if (hero && window.matchMedia('(pointer: fine)').matches && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    var layers = $$('[data-depth]', hero);
    hero.addEventListener('mousemove', function (e) {
      var r = hero.getBoundingClientRect();
      var x = (e.clientX - r.left) / r.width - 0.5, y = (e.clientY - r.top) / r.height - 0.5;
      layers.forEach(function (l) {
        var dp = parseFloat(l.getAttribute('data-depth')) || 10;
        l.style.transform = 'translate(' + (x * dp) + 'px,' + (y * dp) + 'px)';
      });
    });
    hero.addEventListener('mouseleave', function () { layers.forEach(function (l) { l.style.transform = ''; }); });
  }

  /* ---------------- carousels ---------------- */
  $$('[data-carousel]').forEach(function (c) {
    var track = $('.carousel-track', c), prev = $('[data-prev]', c), next = $('[data-next]', c);
    if (!track) return;
    function stepSize() { var first = track.children[0]; return first ? first.getBoundingClientRect().width + 22 : 300; }
    function update() {
      if (prev) prev.disabled = track.scrollLeft < 8;
      if (next) next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 8;
    }
    if (prev) prev.addEventListener('click', function () { track.scrollBy({ left: -stepSize(), behavior: 'smooth' }); });
    if (next) next.addEventListener('click', function () { track.scrollBy({ left: stepSize(), behavior: 'smooth' }); });
    track.addEventListener('scroll', function () { window.requestAnimationFrame(update); }, { passive: true });
    window.addEventListener('resize', update);
    update();
    var auto = parseInt(c.getAttribute('data-autoplay') || '0', 10), timer = null;
    function play() {
      if (!auto) return;
      stop();
      timer = setInterval(function () {
        if (track.scrollLeft + track.clientWidth >= track.scrollWidth - 8) track.scrollTo({ left: 0, behavior: 'smooth' });
        else track.scrollBy({ left: stepSize(), behavior: 'smooth' });
      }, auto);
    }
    function stop() { if (timer) clearInterval(timer); }
    c.addEventListener('mouseenter', stop);
    c.addEventListener('mouseleave', play);
    c.addEventListener('focusin', stop);
    play();
  });

  /* ---------------- lightbox ---------------- */
  var lb = null;
  function closeLightbox() { if (lb) { lb.classList.remove('open'); var v = $('.lb-video', lb); if (v) setTimeout(function () { v.remove(); }, 350); } }
  d.addEventListener('click', function (e) {
    var vid = e.target.closest('[data-video-yt], [data-video-src]');
    var item = vid || e.target.closest('[data-lightbox]');
    if (!item) return;
    e.preventDefault();
    if (!lb) {
      lb = d.createElement('div');
      lb.className = 'lightbox';
      lb.setAttribute('role', 'dialog');
      lb.setAttribute('aria-modal', 'true');
      lb.innerHTML = '<button type="button" aria-label="Close"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg></button><img alt=""><p></p>';
      d.body.appendChild(lb);
      lb.addEventListener('click', function (ev) { if (ev.target === lb || ev.target.closest('button')) closeLightbox(); });
    }
    var old = $('.lb-video', lb);
    if (old) old.remove();
    var img = $('img', lb);
    if (vid) {
      img.hidden = true;
      var box = d.createElement('div');
      box.className = 'lb-video';
      var yt = vid.getAttribute('data-video-yt');
      if (yt) {
        var f = d.createElement('iframe');
        f.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(yt) + '?autoplay=1&rel=0';
        f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
        f.allowFullscreen = true;
        f.title = vid.getAttribute('data-caption') || 'Video';
        box.appendChild(f);
      } else {
        var v = d.createElement('video');
        v.src = vid.getAttribute('data-video-src');
        v.controls = true; v.autoplay = true; v.playsInline = true;
        box.appendChild(v);
      }
      lb.insertBefore(box, $('p', lb));
    } else {
      img.hidden = false;
      img.src = item.getAttribute('data-lightbox');
    }
    img.alt = item.getAttribute('data-caption') || '';
    $('p', lb).textContent = item.getAttribute('data-caption') || '';
    requestAnimationFrame(function () { lb.classList.add('open'); });
  });

  /* ---------------- toasts ---------------- */
  $$('[data-toast-close]').forEach(function (b) { b.addEventListener('click', function () { b.parentElement.remove(); }); });
  var toasts = $('[data-toasts]');
  if (toasts) setTimeout(function () { toasts.style.transition = 'opacity .5s'; toasts.style.opacity = '0'; setTimeout(function () { toasts.remove(); }, 600); }, 6000);

  /* ---------------- forms ---------------- */
  $$('[data-form]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      var bad = null;
      $$('[required]', f).forEach(function (inp) {
        if (!bad && !String(inp.value || '').trim()) bad = inp;
      });
      if (bad) {
        e.preventDefault();
        bad.focus();
        bad.style.borderColor = 'var(--pink)';
        setTimeout(function () { bad.style.borderColor = ''; }, 2500);
        return;
      }
      var btn = $('button[type="submit"]', f);
      if (btn) btn.classList.add('loading');
    });
  });

  /* ---------------- school finder: state first, then search + tabs ---------------- */
  $$('[data-finder]').forEach(function (finder) {
    var stateSel = $('[data-f-state]', finder), text = $('[data-f-text]', finder), tabInput = $('[data-f-tab]', finder);
    var grid = $('[data-center-grid]', finder), cards = $$('[data-center]', grid);
    var intro = $('[data-f-intro]', finder), head = $('[data-f-head]', finder), title = $('[data-f-title]', finder);
    var empty = $('[data-f-empty]', finder), tabs = $$('[data-tab]', finder), admOnly = finder.getAttribute('data-mode') === 'admission';
    var form = $('.finder-bar', finder), nearBtn = $('[data-near-me]', finder);
    var tab = tabInput ? tabInput.value || 'all' : 'all', userPos = null;

    function esc(t) { var x = d.createElement('span'); x.textContent = t; return x.innerHTML; }
    function apply(scroll) {
      var st = stateSel.value, q = (text.value || '').toLowerCase().trim(), words = q.split(/\s+/).filter(Boolean);
      var active = st !== '' || q !== '';
      var n = { all: 0, open: 0, soon: 0 }, shown = 0, i = 0;
      cards.forEach(function (c) {
        var okS = st === '' || st === '*' || c.dataset.state === st;
        var hay = c.dataset.search || '';
        var okT = words.every(function (w) { return hay.indexOf(w) !== -1; });
        if (okS && okT) { n.all++; n[c.dataset.status]++; }
        var vis = active && okS && okT && (tab === 'all' || c.dataset.status === tab);
        if (vis) {
          shown++;
          c.style.setProperty('--i', (i++ % 12));
          if (c.classList.contains('is-hidden')) { c.classList.remove('is-hidden'); c.classList.remove('pop'); void c.offsetWidth; c.classList.add('pop'); }
        } else {
          c.classList.add('is-hidden');
        }
      });
      tabs.forEach(function (t) {
        var k = t.getAttribute('data-tab'), b = $('[data-count]', t);
        t.classList.toggle('active', k === tab);
        if (b) b.textContent = active ? n[k] : b.getAttribute('data-total') || b.textContent;
      });
      if (intro) intro.hidden = active;
      if (head) head.hidden = !active;
      if (empty) empty.hidden = !active || shown > 0;
      if (title) {
        var label = admOnly || tab === 'open' ? ' with Admission Open' : (tab === 'soon' ? ' Opening Shortly' : '');
        var where = st && st !== '*' ? ' in <span>' + esc(st) + '</span>' : (q ? ' for “<span>' + esc(q) + '</span>”' : ' in <span>all states</span>');
        title.innerHTML = shown + (shown === 1 ? ' school' : ' schools') + label + where;
      }
      sortCards();
      if (tabInput) tabInput.value = tab;
      var url = new URL(window.location.href);
      ['state', 'q', 'tab'].forEach(function (k) { url.searchParams.delete(k); });
      if (st) url.searchParams.set('state', st);
      if (q) url.searchParams.set('q', q);
      if (tab !== 'all') url.searchParams.set('tab', tab);
      if (!finder.hasAttribute('data-no-url')) history.replaceState(null, '', url.pathname + url.search + (active ? '#finder' : ''));
      if (scroll && active) {
        var top = finder.getBoundingClientRect().top + window.scrollY - 110;
        window.scrollTo({ top: top, behavior: 'smooth' });
      }
    }
    function sortCards() {
      var list = cards.slice();
      list.sort(function (a, b) {
        if (userPos) return (parseFloat(a.dataset.km) || 1e9) - (parseFloat(b.dataset.km) || 1e9);
        return (+a.dataset.order) - (+b.dataset.order);
      });
      list.forEach(function (c) {
        var g = $('[data-group="' + (c.dataset.status === 'open' ? 'open' : 'soon') + '"] [data-group-grid]', grid) || grid;
        g.appendChild(c);
      });
      $$('[data-group]', grid).forEach(function (g) {
        var v = $$('[data-center]:not(.is-hidden)', g).length, b = $('[data-gcount]', g);
        if (b) b.textContent = v;
        g.hidden = v === 0;
      });
    }
    tabs.forEach(function (t) {
      var b = $('[data-count]', t);
      if (b) b.setAttribute('data-total', b.textContent);
      t.addEventListener('click', function (e) {
        e.preventDefault();
        tab = t.getAttribute('data-tab');
        if (!stateSel.value && !text.value) stateSel.value = '*';
        apply(false);
      });
    });
    stateSel.addEventListener('change', function () { apply(true); });
    var tmr;
    text.addEventListener('input', function () { clearTimeout(tmr); tmr = setTimeout(function () { apply(false); }, 120); });
    form.addEventListener('submit', function (e) { e.preventDefault(); if (!stateSel.value && !text.value) stateSel.value = admOnly ? '' : '*'; if (admOnly && !stateSel.value && !text.value) { stateSel.focus(); return; } apply(true); });
    $$('[data-state-chip]', finder).forEach(function (chip) {
      chip.addEventListener('click', function (e) { e.preventDefault(); stateSel.value = chip.getAttribute('data-state-chip'); apply(true); });
    });
    var clear = $('[data-f-clear]', finder);
    if (clear) clear.addEventListener('click', function (e) {
      e.preventDefault(); stateSel.value = ''; text.value = ''; tab = 'all'; userPos = null;
      $$('[data-distance]', grid).forEach(function (x) { x.hidden = true; });
      apply(false);
      var top = finder.getBoundingClientRect().top + window.scrollY - 110;
      window.scrollTo({ top: top, behavior: 'smooth' });
      stateSel.focus();
    });
    function dist(a, b, c, e2) {
      var R = 6371, r = Math.PI / 180, dLa = (c - a) * r, dLo = (e2 - b) * r;
      var x = Math.sin(dLa / 2) * Math.sin(dLa / 2) + Math.cos(a * r) * Math.cos(c * r) * Math.sin(dLo / 2) * Math.sin(dLo / 2);
      return 2 * R * Math.atan2(Math.sqrt(x), Math.sqrt(1 - x));
    }
    if (nearBtn) nearBtn.addEventListener('click', function () {
      if (!navigator.geolocation) return;
      nearBtn.classList.add('loading');
      navigator.geolocation.getCurrentPosition(function (pos) {
        nearBtn.classList.remove('loading');
        userPos = pos.coords;
        cards.forEach(function (c) {
          var la = parseFloat(c.dataset.lat), lo = parseFloat(c.dataset.lng), badge = $('[data-distance]', c);
          if (!isNaN(la) && !isNaN(lo)) {
            var km = dist(userPos.latitude, userPos.longitude, la, lo);
            c.dataset.km = km;
            if (badge) { badge.textContent = (km < 10 ? km.toFixed(1) : Math.round(km)) + ' km away'; badge.hidden = false; }
          }
        });
        stateSel.value = admOnly ? '' : '*';
        if (admOnly) { text.value = ''; }
        apply(true);
        if (admOnly) { intro.hidden = true; head.hidden = false; cards.forEach(function (c) { c.classList.remove('is-hidden'); }); title.innerHTML = cards.length + ' schools with Admission Open · <span>nearest first</span>'; }
      }, function () { nearBtn.classList.remove('loading'); }, { timeout: 10000 });
    });
  });

  /* ---------------- share buttons ---------------- */
  $$('[data-copy-link]').forEach(function (b) {
    b.addEventListener('click', function () {
      var done = function () { var t = b.innerHTML; b.textContent = 'Copied!'; setTimeout(function () { b.innerHTML = t; }, 1600); };
      if (navigator.clipboard) navigator.clipboard.writeText(window.location.href).then(done); else done();
    });
  });
})();
