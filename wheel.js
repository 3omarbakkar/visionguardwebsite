/* Spin-to-win wheel. Loaded by pwa.js on pages that include it.
   The server (api/wheel.php) picks the prize; this file only draws and animates it. */
(function () {
  'use strict';
  if (window.__vgWheel) return; window.__vgWheel = 1;

  var KEY = 'vg-spin';
  // Percent on each of the 8 slices, in api/wheel.php order (0 = no luck). Defaults until the server answers.
  var SEG = [5, 0, 7, 10, 5, 15, 7, 0];
  // Site palette: brand #0667a5, accent #05b3e9, navy #2e4160 / #3d5279. The biggest prize is white so it stands out.
  var BASE = ['0667a5', '3d5279', '0589c4', '2e4160', '0667a5', '3d5279', '0589c4', '2e4160'];
  var COLORS = [], INK = [];
  function paint() {
    var top = Math.max.apply(null, SEG), done = false;
    for (var i = 0; i < SEG.length; i++) {
      var hot = !done && top > 0 && SEG[i] === top;
      if (hot) done = true;
      COLORS[i] = hot ? '#ffffff' : '#' + BASE[i];
      INK[i] = hot ? '#0667a5' : '#fff';
    }
  }
  paint();

  function ar() { return (document.documentElement.lang || 'ar').indexOf('en') !== 0; }
  var T = {
    fab:    ['جرّب حظك', 'Spin & win'],
    title:  ['جرّب حظك!', 'Feeling lucky?'],
    lead:   ['اكتب رقم موبايلك ولفّ العجلة، واكسب كود خصم على طلبك الجاي.', 'Enter your mobile number and spin to win a discount on your next order.'],
    ph:     ['رقم الموبايل', 'Mobile number'],
    go:     ['لفّ العجلة', 'Spin the wheel'],
    fine:   ['لفّة واحدة لكل رقم. الكود يُستخدم مرة واحدة خلال 7 أيام.', 'One spin per number. The code is single use and lasts 7 days.'],
    none:   ['حظ أوفر', 'No luck'],
    badPh:  ['اكتب رقم موبايل مصري صحيح (11 رقم يبدأ بـ 01).', 'Please enter a valid Egyptian mobile number (11 digits, starts with 01).'],
    many:   ['محاولات كتير من نفس الشبكة النهارده. جرّب بكرة.', 'Too many spins from this network today. Try again tomorrow.'],
    closed: ['العجلة مقفولة دلوقتي. تابعنا قريب 🎁', 'The wheel is closed right now. Check back soon 🎁'],
    blocked: ['مش متاح تشارك في العجلة بالرقم ده. كلّمنا على واتساب لو محتاج مساعدة.', 'This number cannot take part in the wheel. Message us on WhatsApp if you need help.'],
    fail:   ['حصلت مشكلة. جرّب تاني بعد شوية.', 'Something went wrong. Please try again shortly.'],
    win:    ['مبروك! كسبت خصم', 'You won'],
    off:    ['', ' off'],
    use:    ['اكتب الكود ده في خانة «كود الخصم» وقت الدفع.', 'Enter this code in the promo code box at checkout.'],
    until:  ['صالح حتى', 'Valid until'],
    copy:   ['نسخ', 'Copy'],
    copied: ['اتنسخ ✓', 'Copied ✓'],
    shop:   ['تسوّق دلوقتي', 'Shop now'],
    lose:   ['المرة دي ما جاتش 🙁', 'Not this time 🙁'],
    loseP:  ['ولا يهمك، تقدر تكلمنا على واتساب ونساعدك تختار أنسب نظام بأحسن سعر.', 'Message us on WhatsApp and we will help you pick the right system at the best price.'],
    again:  ['انت لفّيت قبل كده بالرقم ده، ودي نتيجتك:', 'You already spun with this number. Your result:'],
    dead:   ['الكود ده مبقاش صالح (اتستخدم أو انتهى أو اتلغى). كلّمنا على واتساب ونساعدك.', 'This code is no longer valid (used, expired or cancelled). Message us on WhatsApp and we will help.'],
    close:  ['إغلاق', 'Close']
  };
  function t(k) { return T[k][ar() ? 0 : 1]; }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  function load() { try { var v = JSON.parse(localStorage.getItem(KEY) || 'null'); return v && typeof v.segment === 'number' ? v : null; } catch (e) { return null; } }
  function save(v) { try { localStorage.setItem(KEY, JSON.stringify(v)); } catch (e) {} }
  function codeLive(v) { return v && v.code && (!v.ends_at || v.ends_at >= new Date().toISOString().slice(0, 10)); }

  // ---- wheel drawing (SVG, 8 equal segments, segment 0 starts at the top) ----
  // Game-show style: lit rim, shaded slices, fixed metal hub whose arrow is the pointer, and a stand.
  function wheelSvg() {
    var cx = 100, cy = 100, r = 84, n = SEG.length, step = 360 / n, out = '';
    function pt(deg, rad) { var a = (deg - 90) * Math.PI / 180; return [cx + rad * Math.cos(a), cy + rad * Math.sin(a)]; }
    function f(v) { return v.toFixed(2); }
    for (var i = 0; i < n; i++) {
      var a0 = i * step, a1 = a0 + step, p0 = pt(a0, r), p1 = pt(a1, r), mid = a0 + step / 2, lp = pt(mid, 58);
      var label = SEG[i] ? SEG[i] + '%' : t('none');
      var fs = SEG[i] ? 15 : 10;
      // Radial labels; on the left half turn them 180° so they never read upside down.
      var rot = mid - 90; if (mid > 180) rot += 180;
      out += '<path d="M' + cx + ',' + cy + ' L' + f(p0[0]) + ',' + f(p0[1]) + ' A' + r + ',' + r + ' 0 0 1 ' + f(p1[0]) + ',' + f(p1[1]) + ' Z" fill="' + COLORS[i] + '"/>';
      out += '<text x="' + f(lp[0]) + '" y="' + f(lp[1]) + '" fill="' + INK[i] + '" font-size="' + fs + '" font-weight="900" text-anchor="middle" dominant-baseline="central" transform="rotate(' + rot + ' ' + f(lp[0]) + ' ' + f(lp[1]) + ')" style="font-family:inherit;paint-order:stroke" stroke="rgba(0,0,0,.18)" stroke-width="' + (INK[i] === '#fff' ? 1.2 : 0) + '">' + esc(label) + '</text>';
    }
    // White divider lines between slices.
    var lines = '';
    for (var k = 0; k < n; k++) { var e = pt(k * step, r); lines += '<line x1="100" y1="100" x2="' + f(e[0]) + '" y2="' + f(e[1]) + '" stroke="#fff" stroke-width="1.6"/>'; }
    // Rim bulbs (two alternating groups so they can blink) and small rim pegs between them.
    var bulbs = '';
    for (var d = 0; d < 16; d++) {
      var q = pt(d * 22.5 + 11.25, 92);
      bulbs += '<circle class="vgw-bulb ' + (d % 2 ? 'b1' : 'b0') + '" cx="' + f(q[0]) + '" cy="' + f(q[1]) + '" r="3.3"/>';
    }
    return '<svg viewBox="0 0 200 236" aria-hidden="true">' +
      '<defs>' +
        '<linearGradient id="vgwRim" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0a86d1"/><stop offset=".55" stop-color="#0667a5"/><stop offset="1" stop-color="#2e4160"/></linearGradient>' +
        '<radialGradient id="vgwShade" cx="50%" cy="50%" r="50%"><stop offset=".55" stop-color="#000" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".28"/></radialGradient>' +
        '<linearGradient id="vgwGloss" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".22"/><stop offset=".5" stop-color="#fff" stop-opacity="0"/></linearGradient>' +
        '<radialGradient id="vgwHub" cx="38%" cy="32%" r="75%"><stop offset="0" stop-color="#ffffff"/><stop offset=".45" stop-color="#d7e6f3"/><stop offset="1" stop-color="#8fb0cc"/></radialGradient>' +
        '<linearGradient id="vgwStand" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0a86d1"/><stop offset="1" stop-color="#0b3f66"/></linearGradient>' +
      '</defs>' +
      // stand + floor shadow
      '<ellipse cx="100" cy="228" rx="58" ry="6" fill="#000" opacity=".28"/>' +
      '<path d="M84 176 L116 176 L128 214 L72 214 Z" fill="url(#vgwStand)"/>' +
      '<rect x="58" y="210" width="84" height="14" rx="5" fill="url(#vgwStand)"/>' +
      '<rect x="58" y="210" width="84" height="4" rx="2" fill="#fff" opacity=".18"/>' +
      // rim
      '<circle cx="100" cy="100" r="99" fill="url(#vgwRim)"/>' +
      '<circle cx="100" cy="100" r="99" fill="none" stroke="#0b3f66" stroke-width="1.5"/>' +
      '<circle cx="100" cy="100" r="86.5" fill="#0b2440"/>' +
      bulbs +
      // spinning face
      '<g class="vgw-rot">' + out + lines +
        '<circle cx="100" cy="100" r="30" fill="none" stroke="#fff" stroke-opacity=".55" stroke-width="1.2"/>' +
      '</g>' +
      // fixed lighting over the face
      '<circle cx="100" cy="100" r="' + r + '" fill="url(#vgwShade)" pointer-events="none"/>' +
      '<path d="M16 100 A84 84 0 0 1 184 100 Z" fill="url(#vgwGloss)" pointer-events="none"/>' +
      // hub with built-in pointer (does not spin)
      '<path d="M100 44 L112 84 L88 84 Z" fill="url(#vgwHub)" stroke="#0b3f66" stroke-width="1.2" stroke-linejoin="round" filter="drop-shadow(0 2px 2px rgba(0,0,0,.35))"/>' +
      '<circle cx="100" cy="100" r="22" fill="url(#vgwHub)" stroke="#0b3f66" stroke-width="1.5"/>' +
      '<circle cx="100" cy="100" r="15" fill="#0667a5"/>' +
      '<circle cx="100" cy="100" r="15" fill="url(#vgwGloss)"/>' +
      '<text x="100" y="100.5" fill="#fff" font-size="10" font-weight="900" text-anchor="middle" dominant-baseline="central" style="font-family:inherit">VG</text>' +
      '</svg>';
  }

  var back = null, rotNow = 0, lastFocus = null;

  function setRot(deg, ms) {
    var g = back && back.querySelector('.vgw-rot');
    if (!g) return;
    g.style.transition = ms ? 'transform ' + ms + 'ms cubic-bezier(.12,.67,.12,1)' : 'none';
    g.style.transform = 'rotate(' + deg + 'deg)';
  }
  // Angle that puts the middle of segment i under the pointer at the top.
  function restAngle(i) { return 360 - (i * 45 + 22.5); }

  function resultHtml(v, again) {
    var h = again ? '<p>' + esc(t('again')) + '</p>' : '';
    if (v.percent > 0 && v.code && v.dead) {
      // Code was used, cancelled or has expired: show it struck through with a plain explanation.
      h += '<h2>' + esc(t('win')) + ' <span class="vgw-big">' + (+v.percent) + '%</span>' + esc(t('off')) + '</h2>' +
        '<div class="vgw-code" style="opacity:.55"><b style="text-decoration:line-through">' + esc(v.code) + '</b></div>' +
        '<p>' + esc(t('dead')) + '</p>' +
        '<a class="vgw-go" style="display:grid;place-items:center;text-decoration:none" href="https://wa.me/201105006854" target="_blank" rel="noopener">WhatsApp</a>';
    } else if (v.percent > 0 && v.code) {
      h += '<h2>' + esc(t('win')) + ' <span class="vgw-big">' + (+v.percent) + '%</span>' + esc(t('off')) + '</h2>' +
        '<div class="vgw-code"><b>' + esc(v.code) + '</b><button type="button" class="vgw-copy">' + esc(t('copy')) + '</button></div>' +
        '<p>' + esc(t('use')) + (v.ends_at ? '<br>' + esc(t('until')) + ' ' + esc(v.ends_at) : '') + '</p>' +
        '<a class="vgw-go" style="display:grid;place-items:center;text-decoration:none" href="/shop">' + esc(t('shop')) + '</a>';
    } else {
      h += '<h2>' + esc(t('lose')) + '</h2><p>' + esc(t('loseP')) + '</p>' +
        '<a class="vgw-go" style="display:grid;place-items:center;text-decoration:none" href="https://wa.me/201105006854" target="_blank" rel="noopener">WhatsApp</a>';
    }
    return h;
  }

  function showResult(v, again) {
    var side = back.querySelector('.vgw-side');
    side.innerHTML = resultHtml(v, again);
    var cp = side.querySelector('.vgw-copy');
    if (cp) cp.addEventListener('click', function () {
      var done = function () { cp.textContent = t('copied'); };
      if (navigator.clipboard) navigator.clipboard.writeText(v.code).then(done, function () {}); else done();
    });
    var f = side.querySelector('a,button'); if (f) f.focus();
  }

  function formHtml() {
    return '<h2 id="vgwTitle">' + esc(t('title')) + '</h2><p>' + esc(t('lead')) + '</p>' +
      '<form class="vgw-form" novalidate>' +
      '<input type="tel" name="phone" inputmode="tel" autocomplete="tel" maxlength="16" placeholder="01xxxxxxxxx" aria-label="' + esc(t('ph')) + '" required>' +
      '<input class="vgw-hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">' +
      '<button class="vgw-go" type="submit">' + esc(t('go')) + '</button>' +
      '<p class="vgw-err" role="alert"></p>' +
      '<p class="vgw-fine">' + esc(t('fine')) + '</p></form>';
  }

  function open() {
    if (back) return;
    lastFocus = document.activeElement;
    back = document.createElement('div');
    back.className = 'vgw-back';
    back.innerHTML = '<div class="vgw-box" role="dialog" aria-modal="true" aria-labelledby="vgwTitle">' +
      '<button type="button" class="vgw-x" aria-label="' + esc(t('close')) + '">×</button>' +
      '<div class="vgw-wheel">' + wheelSvg() + '</div>' +
      '<div class="vgw-side"></div></div>';
    document.body.appendChild(back);
    document.documentElement.style.overflow = 'hidden';
    requestAnimationFrame(function () { back.classList.add('on'); });
    back.addEventListener('click', function (e) { if (e.target === back) close(); });
    back.querySelector('.vgw-x').addEventListener('click', close);
    document.addEventListener('keydown', onKey);

    var prev = load();
    if (prev) {
      rotNow = restAngle(prev.segment); setRot(rotNow, 0); showResult(prev, false);
      // The code may have been used, cancelled or expired since; check it (no phone number needed) and say so.
      if (prev.code) {
        fetch('/api/promo.php?code=' + encodeURIComponent(prev.code), { cache: 'no-store' })
          .then(function (r) { return r.json(); })
          .then(function (j) { if (back && j && j.ok === false) { prev.dead = true; showResult(prev, false); } })
          .catch(function () {});
      }
      return;
    }

    var side = back.querySelector('.vgw-side');
    side.innerHTML = formHtml();
    var form = side.querySelector('form'), input = form.phone, btn = form.querySelector('.vgw-go'), err = form.querySelector('.vgw-err');
    setTimeout(function () { input.focus(); }, 60);
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      err.textContent = '';
      var raw = input.value.replace(/[٠-٩]/g, function (d) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)); }).replace(/\D+/g, '');
      if (raw.indexOf('0020') === 0) raw = raw.slice(4); else if (raw.indexOf('20') === 0 && raw.length === 12) raw = raw.slice(2);
      if (raw.length === 10 && raw[0] === '1') raw = '0' + raw;
      if (!/^01[0125][0-9]{8}$/.test(raw)) { err.textContent = t('badPh'); input.focus(); return; }
      btn.disabled = true;
      fetch('/api/wheel.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin',
        body: JSON.stringify({ phone: raw, website: form.website.value }) })
        .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'server' }; }); })
        .then(function (res) {
          if (!res || res.ok !== true) {
            btn.disabled = false;
            err.textContent = res && res.error === 'bad_phone' ? t('badPh') : res && res.error === 'too_many' ? t('many') : res && res.error === 'closed' ? t('closed') : res && res.error === 'blocked' ? t('blocked') : t('fail');
            return;
          }
          var v = { segment: +res.segment, percent: +res.percent, code: res.code || null, ends_at: res.ends_at || null };
          if (res.state && res.state !== 'ok' && res.state !== 'none') v.dead = true;
          save(v);
          var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
          var jitter = (Math.random() * 2 - 1) * 15;
          var target = rotNow - (rotNow % 360) + 360 * (reduce ? 1 : 6) + restAngle(v.segment) + jitter;
          var ms = reduce ? 600 : 5200;
          setRot(target, ms);
          back.classList.add('spinning');
          setTimeout(function () { if (back) back.classList.remove('spinning'); }, ms);
          rotNow = target;
          setTimeout(function () { if (back) showResult(v, !!res.again); }, ms + 250);
        })
        .catch(function () { btn.disabled = false; err.textContent = t('fail'); });
    });
  }

  function onKey(e) { if (e.key === 'Escape') close(); }
  function close() {
    if (!back) return;
    document.removeEventListener('keydown', onKey);
    var b = back; back = null;
    b.classList.remove('on');
    document.documentElement.style.overflow = '';
    setTimeout(function () { b.remove(); }, 220);
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }

  // ---- floating button ----
  function fab() {
    var b = document.createElement('button');
    b.type = 'button';
    b.className = 'vgw-fab';
    b.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 12v9H4v-9"/><path d="M2 7h20v5H2z"/><path d="M12 21V7"/><path d="M12 7H7.5a2.5 2.5 0 010-5C11 2 12 7 12 7z"/><path d="M12 7h4.5a2.5 2.5 0 000-5C13 2 12 7 12 7z"/></svg><span></span>';
    var label = b.querySelector('span');
    var setLabel = function () { label.textContent = t('fab'); };
    setLabel();
    // The site switches language by changing <html lang>; keep the label in step.
    new MutationObserver(setLabel).observe(document.documentElement, { attributes: true, attributeFilter: ['lang'] });
    b.addEventListener('click', open);
    document.body.appendChild(b);
  }

  // ---- prefill the checkout promo box with a won code ----
  function prefill() {
    var v = load();
    if (!codeLive(v)) return;
    var pending = false;
    var tryFill = function () {
      pending = false;
      var el = document.getElementById('pcode');
      if (el && !el.value && !el.dataset.vgwDone) { el.value = v.code; el.dataset.vgwDone = '1'; }
    };
    new MutationObserver(function () { if (!pending) { pending = true; requestAnimationFrame(tryFill); } })
      .observe(document.body, { childList: true, subtree: true });
  }

  // Ask the server whether the wheel is on and what each slice shows; show nothing if it is off or unreachable.
  function start() {
    fetch('/api/wheel.php?config=1', { cache: 'no-store', credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (c) {
        if (!c || c.ok !== true || !c.enabled) { if (load()) prefill(); return; }
        if (c.percents && c.percents.length === SEG.length) { SEG = c.percents.map(function (n) { return +n || 0; }); paint(); }
        fab(); prefill();
      })
      .catch(function () {});
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
  window.vgWheelOpen = open;
})();
