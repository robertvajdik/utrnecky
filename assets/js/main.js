(function () {
  'use strict';

  /* ---------- left drawer navigation (mobile) ---------- */
  var toggle = document.querySelector('.nav-toggle');
  var nav = document.getElementById('site-nav');
  var overlay = document.querySelector('.nav-overlay');
  if (toggle && nav) {
    var setOpen = function (open) {
      nav.classList.toggle('is-open', open);
      document.body.classList.toggle('nav-open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (overlay) overlay.hidden = !open;
      if (open) {
        var first = nav.querySelector('.nav-close, a');
        if (first) first.focus();
      } else {
        toggle.focus();
      }
    };
    toggle.addEventListener('click', function () { setOpen(!nav.classList.contains('is-open')); });
    if (overlay) overlay.addEventListener('click', function () { setOpen(false); });
    var close = nav.querySelector('.nav-close');
    if (close) close.addEventListener('click', function () { setOpen(false); });
    nav.querySelectorAll('a').forEach(function (a) {
      a.addEventListener('click', function () { if (nav.classList.contains('is-open')) setOpen(false); });
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && nav.classList.contains('is-open')) setOpen(false);
    });
  }

  /* ---------- confirm dialogs (admin) ---------- */
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('submit', function (e) {
      if (!window.confirm(el.getAttribute('data-confirm'))) e.preventDefault();
    });
  });

  /* ---------- reCAPTCHA v3: fetch a token right before submit ---------- */
  document.querySelectorAll('form[data-recaptcha]').forEach(function (form) {
    var field = form.querySelector('input[name="g-recaptcha-response"]');
    var script = document.querySelector('script[src*="recaptcha/api.js"]');
    if (!field || !script) return;
    var key = new URL(script.src).searchParams.get('render');
    form.addEventListener('submit', function (e) {
      if (form.dataset.ready === '1' || !window.grecaptcha) return;
      e.preventDefault();
      var btn = form.querySelector('[type="submit"]');
      if (btn) btn.disabled = true;
      window.grecaptcha.ready(function () {
        window.grecaptcha.execute(key, { action: form.getAttribute('data-recaptcha') }).then(function (token) {
          field.value = token;
          form.dataset.ready = '1';
          form.submit();
        }, function () { if (btn) btn.disabled = false; });
      });
    });
  });

  /* ---------- Google Analytics only after consent ---------- */
  var ga = document.body.getAttribute('data-ga');
  var bar = document.querySelector('[data-cookie-bar]');
  if (ga && bar) {
    var loadGa = function () {
      if (window.__gaLoaded) return;
      window.__gaLoaded = true;
      window.dataLayer = window.dataLayer || [];
      window.gtag = function () { window.dataLayer.push(arguments); };
      window.gtag('js', new Date());
      window.gtag('config', ga);
      var s = document.createElement('script');
      s.async = true;
      s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(ga);
      document.head.appendChild(s);
    };
    var clearGaCookies = function () {
      var host = location.hostname.replace(/^www\./, '');
      document.cookie.split(';').forEach(function (c) {
        var name = c.split('=')[0].trim();
        if (/^_ga/.test(name)) {
          document.cookie = name + '=; Max-Age=0; path=/';
          document.cookie = name + '=; Max-Age=0; path=/; domain=.' + host;
        }
      });
    };
    var consent = null;
    try { consent = localStorage.getItem('cookie-consent'); } catch (e) {}
    if (consent === 'granted') loadGa();
    else if (consent !== 'denied') bar.hidden = false;

    bar.querySelectorAll('[data-consent]').forEach(function (b) {
      b.addEventListener('click', function () {
        var v = b.getAttribute('data-consent');
        try { localStorage.setItem('cookie-consent', v); } catch (e) {}
        bar.hidden = true;
        if (v === 'granted') loadGa(); else clearGaCookies();
      });
    });
    document.querySelectorAll('[data-cookie-open]').forEach(function (a) {
      a.addEventListener('click', function (e) { e.preventDefault(); bar.hidden = false; });
    });
  }
})();

/* ---------- share the drinks menu ---------- */
(function () {
  var box = document.querySelector('.share');
  if (!box) return;
  var url = box.getAttribute('data-share-url');
  var title = box.getAttribute('data-share-title');
  var nativeBtn = box.querySelector('[data-share]');
  if (nativeBtn && navigator.share) {
    nativeBtn.hidden = false;
    nativeBtn.addEventListener('click', function () {
      navigator.share({ title: title, url: url }).catch(function () {});
    });
  }
  var copyBtn = box.querySelector('[data-copy]');
  if (copyBtn) {
    copyBtn.addEventListener('click', function () {
      var label = copyBtn.querySelector('span');
      var old = label.textContent;
      var done = function () {
        label.textContent = copyBtn.getAttribute('data-copied');
        setTimeout(function () { label.textContent = old; }, 2000);
      };
      if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(done, function () { window.prompt('', url); });
      } else {
        window.prompt('', url);
      }
    });
  }
  var printBtn = box.querySelector('[data-print]');
  if (printBtn) printBtn.addEventListener('click', function () { window.print(); });
})();

/* ---------- decode protected e-mail / phone links ---------- */
(function () {
  var dec = function (s) { return atob(s).split('').reverse().join(''); };
  document.querySelectorAll('a.protected[data-x]').forEach(function (a) {
    try {
      a.href = dec(a.getAttribute('data-x'));
      a.textContent = dec(a.getAttribute('data-y'));
    } catch (e) {}
  });
})();

/* ---------- table booking: live free times ---------- */
(function () {
  var form = document.getElementById('tb-form');
  if (!form) return;
  var box = document.getElementById('tb-times');
  var timer = null;
  var esc = function (s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  var load = function () {
    var picked = (form.querySelector('input[name="time"]:checked') || {}).value;
    var dur = (form.querySelector('input[name="duration"]:checked') || {}).value;
    var params = new URLSearchParams({ date: form.date.value, guests: form.guests.value, duration: dur || '' });
    box.setAttribute('aria-busy', 'true');
    fetch(form.getAttribute('data-slots-url') + '&' + params.toString(), { headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        var html = '<legend class="sr-only">Time</legend>';
        if (!data.slots.length) {
          html += '<p class="muted">' + esc(data.open ? form.getAttribute('data-none') : form.getAttribute('data-closed')) + '</p>';
        }
        data.slots.forEach(function (s) {
          html += '<label class="chip' + (s.ok ? '' : ' is-full') + '"><input type="radio" name="time" value="' + esc(s.time) + '"' +
            (s.ok ? '' : ' disabled') + (s.ok && s.time === picked ? ' checked' : '') + '><span>' + esc(s.time) + '</span></label>';
        });
        box.innerHTML = html;
        box.removeAttribute('aria-busy');
      })
      .catch(function () { box.removeAttribute('aria-busy'); });
  };
  ['date', 'guests'].forEach(function (n) { form[n].addEventListener('change', load); });
  form.querySelectorAll('input[name="duration"]').forEach(function (r) { r.addEventListener('change', load); });
  // refresh every 2 minutes so "today" times stay current
  timer = setInterval(load, 120000);
})();

/* ---------- gallery lightbox ---------- */
(function () {
  var list = document.querySelector('[data-lightbox]');
  var dlg = document.querySelector('dialog.lightbox');
  if (!list || !dlg || typeof dlg.showModal !== 'function') return;
  // all photo lists on the page (pinned album + the rest) form one sequence
  var links = Array.prototype.slice.call(document.querySelectorAll('[data-lightbox] a[data-index]'));
  var img = dlg.querySelector('img');
  var cap = dlg.querySelector('figcaption');
  var count = dlg.querySelector('.lb-count');
  var shareBtn = dlg.querySelector('.lb-share');
  var cur = 0;
  var show = function (i) {
    cur = (i + links.length) % links.length;
    var a = links[cur];
    img.src = a.getAttribute('href');
    img.alt = a.querySelector('img').alt;
    cap.textContent = a.getAttribute('data-caption') || '';
    count.textContent = (cur + 1) + ' / ' + links.length;
    if (shareBtn) {
      shareBtn.hidden = !a.getAttribute('data-share');
      shareBtn.setAttribute('data-share-url', a.getAttribute('data-share') || '');
      shareBtn.setAttribute('data-share-title', (a.getAttribute('data-caption') || document.title));
    }
    [cur - 1, cur + 1].forEach(function (n) {
      var l = links[(n + links.length) % links.length];
      if (l) (new Image()).src = l.getAttribute('href');
    });
  };
  links.forEach(function (a, i) {
    a.addEventListener('click', function (e) { e.preventDefault(); show(i); dlg.showModal(); });
  });
  dlg.querySelector('.lb-close').addEventListener('click', function () { dlg.close(); });
  dlg.querySelector('.lb-prev').addEventListener('click', function () { show(cur - 1); });
  dlg.querySelector('.lb-next').addEventListener('click', function () { show(cur + 1); });
  dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
  dlg.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowLeft') show(cur - 1);
    if (e.key === 'ArrowRight') show(cur + 1);
  });
  var x0 = null;
  dlg.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
  dlg.addEventListener('touchend', function (e) {
    if (x0 === null) return;
    var dx = e.changedTouches[0].clientX - x0;
    if (Math.abs(dx) > 50) show(cur + (dx < 0 ? 1 : -1));
    x0 = null;
  });
  if (links.length < 2) {
    dlg.querySelector('.lb-prev').hidden = true;
    dlg.querySelector('.lb-next').hidden = true;
  }
  // shared album link ?album=<slug> scrolls to that album
  var am = location.search.match(/[?&]album=([a-z0-9-]+)/);
  var albumEl = am && !location.hash && document.getElementById(am[1]);
  if (albumEl) albumEl.scrollIntoView();
  // shared link ?foto=ID opens that photo straight away
  var m = location.search.match(/[?&]foto=(\d+)/);
  if (m) {
    links.forEach(function (a, i) {
      if (a.getAttribute('data-id') === m[1]) {
        a.scrollIntoView({ block: 'center' });
        show(i);
        dlg.showModal();
      }
    });
  }
})();

/* ---------- share buttons: phone share sheet, or a small menu (Facebook, WhatsApp, e-mail, copy) ---------- */
(function () {
  var tpl = document.getElementById('share-menu-tpl');
  var menu = null;
  function close() {
    if (menu) { menu.remove(); menu = null; }
  }
  function open(btn, url, title) {
    close();
    menu = tpl.content.firstElementChild.cloneNode(true);
    var enc = encodeURIComponent(url);
    menu.querySelector('[data-net=facebook]').href = 'https://www.facebook.com/sharer/sharer.php?u=' + enc;
    menu.querySelector('[data-net=whatsapp]').href = 'https://wa.me/?text=' + encodeURIComponent(title + ' ' + url);
    menu.querySelector('[data-net=email]').href = 'mailto:?subject=' + encodeURIComponent(title) + '&body=' + enc;
    var copy = menu.querySelector('[data-net=copy]');
    copy.addEventListener('click', function () {
      var done = function () { copy.textContent = copy.getAttribute('data-done'); setTimeout(close, 1200); };
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(url).then(done, function () { window.prompt('', url); close(); });
      } else {
        window.prompt('', url);
        close();
      }
    });
    menu.addEventListener('click', function (e) { if (e.target.tagName === 'A') setTimeout(close, 0); });
    // inside the open lightbox (top layer) the menu must live in the dialog to be visible
    (btn.closest('dialog') || document.body).appendChild(menu);
    var r = btn.getBoundingClientRect();
    var w = menu.offsetWidth;
    menu.style.top = Math.min(r.bottom + 6, window.innerHeight - menu.offsetHeight - 8) + 'px';
    menu.style.left = Math.max(8, Math.min(r.left, window.innerWidth - w - 8)) + 'px';
  }
  document.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('.share-btn');
    if (!btn) {
      if (menu && !menu.contains(e.target)) close();
      return;
    }
    e.preventDefault();
    e.stopPropagation();
    var url = btn.getAttribute('data-share-url') || location.href;
    var title = btn.getAttribute('data-share-title') || document.title;
    var touch = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
    if (navigator.share && touch) {
      navigator.share({ title: title, url: url }).catch(function () { /* cancelled */ });
    } else if (tpl) {
      menu ? close() : open(btn, url, title);
    }
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
  window.addEventListener('scroll', close, { passive: true });
})();

/* ---------- gift voucher order: live total, preview card, pay-in-shop only with pickup ---------- */
(function () {
  'use strict';
  var out = document.querySelector('[data-voucher-total]');
  if (!out) return;
  var form = out.closest('form');
  var preview = document.querySelector('.vp-amount');
  var fmt = function (n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' Kč'; };
  function update() {
    var a = form.querySelector('input[name="amount"]:checked');
    var q = parseInt(form.elements.qty.value, 10) || 0;
    var amount = a ? parseInt(a.value, 10) : 0;
    if (preview && amount) preview.textContent = fmt(amount);
    out.textContent = amount && q > 0 ? out.getAttribute('data-tpl').replace('{total}', fmt(amount * q)) : '';
    // an e-mailed voucher must be paid in advance by transfer
    var shop = form.querySelector('input[name="payment"][value="shop"]');
    var transfer = form.querySelector('input[name="payment"][value="transfer"]');
    var email = form.querySelector('input[name="delivery"][value="email"]');
    if (shop && transfer && email) {
      shop.disabled = email.checked;
      shop.closest('.radio').classList.toggle('is-disabled', email.checked);
      if (email.checked && shop.checked) transfer.checked = true;
    }
  }
  // the customer's own message and recipient shown live on the preview card
  var msg = document.querySelector('[data-vp-msg]');
  var forEl = document.querySelector('[data-vp-for]');
  var hint = document.getElementById('ded-hint');
  function preview() {
    var d = form.elements.dedication, r = form.elements.recipient;
    if (msg && d) msg.textContent = d.value;
    if (forEl && r) forEl.textContent = r.value.trim() ? r.getAttribute('data-for-label') + ': ' + r.value.trim() : '';
    if (hint && d) hint.textContent = hint.getAttribute('data-tpl').replace('{n}', d.maxLength - d.value.length);
  }
  form.addEventListener('input', preview);
  preview();
  form.addEventListener('input', update);
  form.addEventListener('change', update);
  update();
})();
