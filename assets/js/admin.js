/* Motherhood — admin panel interactions */
(function () {
  'use strict';
  var d = document, root = d.documentElement;
  var $ = function (s, c) { return (c || d).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); };
  var token = ($('meta[name="csrf-token"]') || {}).content || '';

  function post(url, data) {
    var fd = new FormData();
    Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    fd.append('_csrf', token);
    fd.append('ajax', '1');
    return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { return r.json(); });
  }
  function toast(msg, ok) {
    var t = d.createElement('div');
    t.className = 'alert ' + (ok === false ? 'alert-error' : 'alert-success');
    t.style.cssText = 'position:fixed;right:20px;bottom:20px;z-index:999;box-shadow:0 20px 40px -20px rgba(0,0,0,.5)';
    t.textContent = msg;
    d.body.appendChild(t);
    setTimeout(function () { t.style.transition = 'opacity .4s'; t.style.opacity = '0'; setTimeout(function () { t.remove(); }, 400); }, 2200);
  }

  /* dark mode */
  var modeBtn = $('[data-admin-mode]');
  if (modeBtn) modeBtn.addEventListener('click', function () {
    var n = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-theme', n);
    try { localStorage.setItem('mh-admin-mode', n); } catch (e) {}
  });

  /* mobile sidebar */
  var menuBtn = $('[data-menu]');
  if (menuBtn) menuBtn.addEventListener('click', function (e) { e.stopPropagation(); d.body.classList.toggle('side-open'); });
  d.addEventListener('click', function (e) { if (d.body.classList.contains('side-open') && !e.target.closest('[data-sidebar]')) d.body.classList.remove('side-open'); });

  /* alerts */
  $$('[data-alert] [data-close]').forEach(function (b) { b.addEventListener('click', function () { b.parentElement.remove(); }); });
  $$('.alert-success[data-alert]').forEach(function (a) { setTimeout(function () { a.style.transition = 'opacity .5s'; a.style.opacity = '0'; setTimeout(function () { a.remove(); }, 500); }, 5000); });

  /* confirm links */
  d.addEventListener('click', function (e) {
    var sb = e.target.closest('button[type=submit][data-confirm]');
    if (sb && !sb.hasAttribute('data-row-op') && !window.confirm(sb.getAttribute('data-confirm'))) { e.preventDefault(); return; }
    var a = e.target.closest('a[data-confirm]');
    if (a && !window.confirm(a.getAttribute('data-confirm'))) e.preventDefault();
  });

  /* row actions (delete, duplicate) through the hidden form */
  var rowForm = $('#row-op-form');
  d.addEventListener('click', function (e) {
    var b = e.target.closest('[data-row-op]');
    if (!b || !rowForm) return;
    var msg = b.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) return;
    rowForm.elements.op.value = b.getAttribute('data-row-op');
    rowForm.elements.id.value = b.getAttribute('data-id');
    rowForm.submit();
  });

  /* quick toggles */
  $$('[data-toggle-field]').forEach(function (b) {
    b.addEventListener('click', function () {
      b.classList.add('busy');
      post(window.location.href, { op: 'toggle', id: b.getAttribute('data-id'), field: b.getAttribute('data-toggle-field') })
        .then(function (r) {
          b.classList.remove('busy');
          if (r.ok) { b.classList.toggle('on', !!r.value); b.setAttribute('aria-pressed', r.value ? 'true' : 'false'); toast('Saved'); }
          else toast(r.error || 'Could not save', false);
        }).catch(function () { b.classList.remove('busy'); toast('Network error', false); });
    });
  });

  /* centre status segmented switch */
  $$('[data-status-seg]').forEach(function (seg) {
    $$('[data-set-status]', seg).forEach(function (btn) {
      btn.addEventListener('click', function () {
        var st = btn.getAttribute('data-set-status');
        post(window.location.href, { op: 'set_status', id: seg.getAttribute('data-id'), status: st }).then(function (r) {
          if (!r.ok) { toast(r.error || 'Could not save', false); return; }
          $$('button', seg).forEach(function (x) { x.className = ''; });
          btn.className = 'on ' + (st === 'admission_open' ? 'open' : 'soon');
          toast(st === 'admission_open' ? 'Now: Admission Open' : 'Now: Opening Shortly');
        });
      });
    });
  });

  /* enquiry status dropdowns */
  var tones = { 'new': 'pink', contacted: 'blue', visit: 'amber', converted: 'green', closed: 'grey' };
  $$('[data-enquiry-status]').forEach(function (s) {
    s.addEventListener('change', function () {
      post(window.location.pathname, { op: 'update', id: s.getAttribute('data-id'), status: s.value }).then(function (r) {
        if (r.ok) { s.className = 'status-select tone-' + (tones[s.value] || 'grey'); s.closest('tr').classList.toggle('is-new', s.value === 'new'); toast('Status updated'); }
        else toast('Could not save', false);
      });
    });
  });

  /* bulk selection */
  $$('[data-bulk-form]').forEach(function (f) {
    var all = $('[data-check-all]', f), bar = $('[data-bulk-bar]', f), count = $('[data-bulk-count]', f);
    function upd() {
      var n = $$('[data-row-check]:checked', f).length;
      if (count) count.textContent = n;
      if (bar) bar.classList.toggle('show', n > 0);
    }
    if (all) all.addEventListener('change', function () { $$('[data-row-check]', f).forEach(function (c) { c.checked = all.checked; }); upd(); });
    $$('[data-row-check]', f).forEach(function (c) { c.addEventListener('change', upd); });
    f.addEventListener('submit', function (e) {
      var sel = $('select[name="bulk_op"]', f);
      if (sel && sel.value === 'delete' && !window.confirm('Delete the selected items? This cannot be undone.')) e.preventDefault();
    });
  });

  /* slug auto-fill */
  $$('[data-slug-from]').forEach(function (slug) {
    var src = $('[name="' + slug.getAttribute('data-slug-from') + '"]');
    if (!src) return;
    var touched = slug.value !== '';
    slug.addEventListener('input', function () { touched = slug.value !== ''; });
    src.addEventListener('input', function () {
      if (touched) return;
      slug.placeholder = src.value.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    });
  });

  /* image field previews */
  $$('[data-img-field]').forEach(function (w) {
    var input = $('input[type="file"]', w), prev = $('.img-preview', w), url = $('.img-url', w);
    function show(src) { prev.classList.remove('empty'); prev.innerHTML = '<img alt="" src="' + src.replace(/"/g, '&quot;') + '">'; }
    if (input) input.addEventListener('change', function () {
      if (input.files && input.files[0]) { var r = new FileReader(); r.onload = function () { show(r.result); }; r.readAsDataURL(input.files[0]); }
    });
    if (url) url.addEventListener('change', function () { if (/^(https?:\/\/)/.test(url.value)) show(url.value); });
  });
  $$('[data-multi-preview]').forEach(function (input) {
    var box = input.closest('.imgs-field').querySelector('[data-new-previews]');
    input.addEventListener('change', function () {
      box.innerHTML = '';
      Array.prototype.forEach.call(input.files, function (f) { var r = new FileReader(); r.onload = function () { var i = d.createElement('img'); i.src = r.result; box.appendChild(i); }; r.readAsDataURL(f); });
    });
  });
  d.addEventListener('click', function (e) {
    var b = e.target.closest('[data-remove-img]');
    if (b) b.closest('.imgs-item').remove();
  });
  /* drag to reorder gallery images */
  $$('[data-sortable]').forEach(function (grid) {
    var dragEl = null;
    $$('.imgs-item', grid).forEach(function (it) { it.draggable = true; });
    grid.addEventListener('dragstart', function (e) { dragEl = e.target.closest('.imgs-item'); if (dragEl) dragEl.style.opacity = '.4'; });
    grid.addEventListener('dragend', function () { if (dragEl) dragEl.style.opacity = ''; dragEl = null; });
    grid.addEventListener('dragover', function (e) {
      e.preventDefault();
      var over = e.target.closest('.imgs-item');
      if (!dragEl || !over || over === dragEl) return;
      var r = over.getBoundingClientRect();
      grid.insertBefore(dragEl, (e.clientX - r.left) > r.width / 2 ? over.nextSibling : over);
    });
  });

  /* icon picker + colour swatches */
  $$('[data-icon-pick]').forEach(function (w) {
    var sel = $('select', w), prev = $('.ip-preview', w);
    sel.addEventListener('change', function () {
      var src = $('svg[data-icon="' + sel.value + '"]', d.getElementById('icon-sprite') || d);
      prev.textContent = sel.value.slice(0, 2).toUpperCase();
      if (src) prev.innerHTML = src.outerHTML;
    });
  });
  $$('[data-swatch]').forEach(function (b) {
    b.addEventListener('click', function () { var inp = b.closest('.color-pick').querySelector('input[type="color"]'); inp.value = b.getAttribute('data-swatch'); });
  });

  /* rich text editor */
  $$('[data-editor]').forEach(function (ed) {
    var area = $('.ed-area', ed), raw = $('.ed-raw', ed), form = ed.closest('form');
    try { d.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) {}
    function sync() { if (!ed.classList.contains('source')) raw.value = area.innerHTML; }
    area.addEventListener('input', sync);
    if (form) form.addEventListener('submit', function () { if (ed.classList.contains('source')) area.innerHTML = raw.value; else raw.value = area.innerHTML; });
    $$('[data-cmd]', ed).forEach(function (b) {
      b.addEventListener('mousedown', function (e) { e.preventDefault(); });
      b.addEventListener('click', function () {
        var cmd = b.getAttribute('data-cmd'), val = b.getAttribute('data-val');
        area.focus();
        if (cmd === 'createLink') {
          var u = window.prompt('Link address (https://…)');
          if (!u) return;
          d.execCommand('createLink', false, u);
        } else if (cmd === 'insertImage') {
          var pick = d.createElement('input');
          pick.type = 'file'; pick.accept = 'image/*';
          var sel = window.getSelection(), range = sel.rangeCount ? sel.getRangeAt(0) : null;
          pick.onchange = function () {
            if (!pick.files[0]) return;
            var fd = new FormData();
            fd.append('file', pick.files[0]); fd.append('_csrf', token);
            fetch((window.ADMIN_BASE || '') + 'upload.php', { method: 'POST', body: fd, credentials: 'same-origin' })
              .then(function (r) { return r.json(); })
              .then(function (r) {
                if (!r.ok) { toast(r.error || 'Upload failed', false); return; }
                area.focus();
                if (range) { sel.removeAllRanges(); sel.addRange(range); }
                d.execCommand('insertImage', false, r.url);
                sync();
              }).catch(function () { toast('Upload failed', false); });
          };
          pick.click();
          return;
        } else if (cmd === 'formatBlock') {
          d.execCommand('formatBlock', false, '<' + val + '>');
        } else {
          d.execCommand(cmd, false, null);
        }
        sync();
      });
    });
    var srcBtn = $('[data-source]', ed);
    if (srcBtn) srcBtn.addEventListener('click', function () {
      if (ed.classList.contains('source')) { area.innerHTML = raw.value; ed.classList.remove('source'); srcBtn.classList.remove('on'); }
      else { raw.value = area.innerHTML; ed.classList.add('source'); srcBtn.classList.add('on'); }
    });
  });

  /* form section tabs (scroll-spy) */
  var tabs = $('[data-form-tabs]');
  if (tabs && 'IntersectionObserver' in window) {
    var links = $$('a', tabs);
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) links.forEach(function (l) { l.classList.toggle('active', l.getAttribute('href') === '#' + en.target.id); });
      });
    }, { rootMargin: '-30% 0px -60% 0px' });
    $$('.form-section').forEach(function (s) { io.observe(s); });
  }

  /* unsaved changes warning */
  $$('[data-entity-form]').forEach(function (f) {
    var dirty = false;
    f.addEventListener('input', function () { dirty = true; });
    f.addEventListener('change', function () { dirty = true; });
    f.addEventListener('submit', function () { dirty = false; var b = $('button[type="submit"]', f); if (b) b.style.opacity = '.7'; });
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  });

  /* drag & drop upload zones */
  $$('[data-dropzone]').forEach(function (z) {
    var input = $('input[type="file"]', z);
    ['dragenter', 'dragover'].forEach(function (ev) { z.addEventListener(ev, function (e) { e.preventDefault(); z.classList.add('drag'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { z.addEventListener(ev, function (e) { e.preventDefault(); z.classList.remove('drag'); }); });
    z.addEventListener('drop', function (e) { if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; z.submit(); } });
  });
  $$('[data-autosubmit]').forEach(function (i) { i.addEventListener('change', function () { if (i.files.length) i.form.submit(); }); });

  /* resend email from the applications list */
  $$('[data-resend]').forEach(function (b) {
    b.addEventListener('click', function () {
      b.classList.add('busy');
      $('span', b).textContent = 'Sending…';
      post(window.location.pathname, { op: 'resend', id: b.getAttribute('data-resend') }).then(function (r) {
        b.classList.remove('busy');
        b.className = 'mail-chip ' + (r.ok ? 'ok' : 'bad');
        $('span', b).textContent = r.ok ? 'Sent' : 'Failed';
        b.title = r.status || '';
        toast(r.ok ? 'Email sent' : ('Not sent: ' + (r.status || 'error')), r.ok);
      }).catch(function () { b.classList.remove('busy'); toast('Network error', false); });
    });
  });
  $$('[data-confirm-submit]').forEach(function (b) {
    b.addEventListener('click', function (e) { if (!window.confirm(b.getAttribute('data-confirm-submit'))) e.preventDefault(); });
  });
  /* email settings: show SMTP fields only for SMTP */
  var smtpBox = null; // (method picker removed — SMTP host decides, like Little Dreamers)
  if (smtpBox) {
    var sync = function () {
      var m = $('[data-method]:checked'), v = m ? m.value : 'smtp';
      $$('[data-method-box]').forEach(function (b) { b.hidden = b.getAttribute('data-method-box') !== v; });
    };
    $$('[data-method]').forEach(function (r) { r.addEventListener('change', sync); });
    sync();
  }

  /* show / hide API key (dashboard + key page) */
  $$('.rk-dash [data-rs-eye]').forEach(function (b) {
    b.addEventListener('click', function () { var i = b.parentNode.querySelector('input'); i.type = i.type === 'password' ? 'text' : 'password'; });
  });

  /* Email Settings: live code preview for admission From / To */
  $$('[data-code-from],[data-code-to]').forEach(function (inp) {
    var out = $(inp.hasAttribute('data-code-from') ? '[data-code-out-from]' : '[data-code-out-to]');
    inp.addEventListener('input', function () { if (out) out.textContent = inp.value.trim() || inp.placeholder; });
  });

  /* Email Settings: method cards + key eye */
  if ($('[data-method-box]')) {
    var syncM = function () {
      var m = $('[data-method]:checked'), v = m ? m.value : 'resend';
      $$('[data-method-box]').forEach(function (b) { b.hidden = b.getAttribute('data-method-box') !== v; });
    };
    $$('[data-method]').forEach(function (r) { r.addEventListener('change', syncM); });
    syncM();
    var eye = $('[data-rs-eye]');
    if (eye) eye.addEventListener('click', function () {
      var i = eye.parentNode.querySelector('input'); i.type = i.type === 'password' ? 'text' : 'password';
    });
  }

  /* header menu: drag or arrows to reorder */
  var rowsBox = $('[data-menu-rows]');
  if (rowsBox) {
    var dragRow = null;
    rowsBox.addEventListener('dragstart', function (e) { dragRow = e.target.closest('.menu-row'); if (dragRow) dragRow.classList.add('dragging'); });
    rowsBox.addEventListener('dragend', function () { if (dragRow) dragRow.classList.remove('dragging'); dragRow = null; });
    rowsBox.addEventListener('dragover', function (e) {
      e.preventDefault();
      var over = e.target.closest('.menu-row');
      if (!dragRow || !over || over === dragRow) return;
      var r = over.getBoundingClientRect();
      rowsBox.insertBefore(dragRow, (e.clientY - r.top) > r.height / 2 ? over.nextSibling : over);
    });
    rowsBox.addEventListener('click', function (e) {
      var b = e.target.closest('[data-move]');
      if (!b) return;
      var row = b.closest('.menu-row');
      if (b.getAttribute('data-move') === '-1' && row.previousElementSibling) rowsBox.insertBefore(row, row.previousElementSibling);
      if (b.getAttribute('data-move') === '1' && row.nextElementSibling) rowsBox.insertBefore(row.nextElementSibling, row);
    });
  }

  $$('[data-color-mirror]').forEach(function (c) {
    var t = d.getElementById(c.getAttribute('data-color-mirror'));
    c.addEventListener('input', function () { t.value = c.value; });
    t.addEventListener('input', function () { if (/^#[0-9a-f]{6}$/i.test(t.value)) c.value = t.value; });
  });

  /* copy buttons */
  $$('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var v = b.getAttribute('data-copy');
      if (navigator.clipboard) navigator.clipboard.writeText(v).then(function () { toast('Copied: ' + v); });
      else window.prompt('Copy this path', v);
    });
  });
})();
