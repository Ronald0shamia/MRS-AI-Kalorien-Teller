document.querySelectorAll('.mrs-aicp').forEach((box) => {
  const t = mrsAicp.t, form = box.querySelector('form'), input = box.querySelector('input[type=file]');
  const out = box.querySelector('.mrs-aicp-result'), img = box.querySelector('img'), button = box.querySelector('button[type=submit]');
  const add = (parent, tag, text) => { const el = document.createElement(tag); el.textContent = text; parent.appendChild(el); return el; };
  // One panel at a time: camera, upload or barcode.
  const panel = box.querySelector('.mrs-aicp-photo'), barcode = box.querySelector('.mrs-aicp-barcode');
  const setMode = (mode) => {
    const isCode = mode === 'barcode';
    panel.hidden = isCode; barcode.hidden = !isCode; button.hidden = isCode;
    box.querySelector('.mrs-aicp-extra').hidden = isCode;
    const consent = box.querySelector('.mrs-aicp-consent');
    if (consent) consent.hidden = isCode;
    if (mode === 'camera') input.setAttribute('capture', 'environment'); else input.removeAttribute('capture');
    if (!isCode) panel.querySelector('.mrs-aicp-btn span').textContent = t[`mode_${mode}_btn`];
    input.value = ''; img.hidden = true; out.textContent = '';
    box.classList.remove('has-photo');
  };
  box.querySelectorAll('input[name=mode]').forEach((r) => r.addEventListener('change', () => setMode(r.value)));

  // The ad is requested once per page view, on the first analysis. Reloading it on every click is not allowed.
  const ad = box.querySelector('.mrs-aicp-ad');
  const showAd = () => {
    if (!ad || !ad.hidden) return;
    ad.hidden = false;
    if (!document.querySelector('script[src*="adsbygoogle.js"]')) {
      const s = add(document.head, 'script', '');
      s.async = true; s.crossOrigin = 'anonymous';
      s.src = `https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=${mrsAicp.ads.client}`;
    }
    (window.adsbygoogle = window.adsbygoogle || []).push({});
  };

  const say = (text) => { out.textContent = ''; add(out, 'p', text); };

  // Shrinks the photo in the browser; re-encoding also removes EXIF data such as the location.
  const shrink = async (file) => {
    const bmp = await createImageBitmap(file);
    const scale = Math.min(1, 1600 / Math.max(bmp.width, bmp.height));
    const c = document.createElement('canvas');
    c.width = Math.round(bmp.width * scale); c.height = Math.round(bmp.height * scale);
    c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
    return new Promise((ok, fail) => c.toBlob((b) => (b ? ok(b) : fail()), 'image/jpeg', 0.85));
  };

  let r_meal = 'lunch';
  const hour = new Date().getHours();
  const now = hour < 11 ? 'breakfast' : hour < 15 ? 'lunch' : hour >= 17 && hour < 22 ? 'dinner' : 'snack';
  box.querySelector(`input[value=${now}]`).checked = true;

  const bar = (parent, label, text, fill) => {
    const row = add(parent, 'div', ''); row.className = 'mrs-aicp-row';
    add(row, 'span', label); add(row, 'span', text).className = 'mrs-aicp-level';
    const track = add(row, 'div', ''); track.className = 'mrs-aicp-track';
    add(track, 'div', '').style.width = `${Math.min(100, Math.max(2, fill))}%`;
  };

  const show = (r) => {
    render(r);
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    out.scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'start' });
  };

  // Barcode: decoded in the browser, looked up through our own server.
  const [scan, number, search] = box.querySelectorAll('.mrs-aicp-barcode input, .mrs-aicp-barcode button');
  const lookup = async (code) => {
    if (!/^\d{8,14}$/.test(code)) { say(t.nocode); return; }
    say(t.wait);
    try {
      const url = new URL(mrsAicp.product + code, location.href);
      r_meal = new FormData(form).get('meal');
      url.searchParams.set('meal', r_meal);
      const res = await fetch(url, { headers: mrsAicp.nonce ? { 'X-WP-Nonce': mrsAicp.nonce } : {} });
      const r = await res.json();
      if (res.ok) show(r); else say(r.message || t.error);
    } catch { say(t.error); }
  };
  const library = () => window.ZXing || new Promise((ok, fail) => {
    const s = add(document.head, 'script', ''); s.onload = ok; s.onerror = fail; s.src = mrsAicp.zxing;
  });
  scan.addEventListener('change', async () => {
    if (!scan.files[0]) return;
    say(t.wait);
    try {
      await library();
      const url = URL.createObjectURL(await shrink(scan.files[0]));
      const found = await new window.ZXing.BrowserMultiFormatReader().decodeFromImageUrl(url);
      number.value = found.getText();
      await lookup(number.value);
    } catch { say(t.nocode); }
    scan.value = '';
  });
  search.addEventListener('click', () => lookup(number.value.trim()));
  number.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); lookup(number.value.trim()); } });

  // Corrected portions are recalculated in the browser, without another AI request.
  const render = (r) => {
    out.textContent = '';
    const card = add(out, 'div', ''); card.className = 'mrs-aicp-card';
    add(card, 'h4', r.title || t.total);
    add(card, 'p', t[r.source] || t.estimate).className = 'mrs-aicp-note';
    const kcal = add(card, 'p', ''); kcal.className = 'mrs-aicp-kcal';
    if (r.tip) { const tip = add(card, 'div', ''); tip.className = 'mrs-aicp-tip'; add(tip, 'strong', t.tip); add(tip, 'p', r.tip); }
    const share = add(card, 'p', ''); share.className = 'mrs-aicp-share';
    add(card, 'h5', `${t.breakdown}: ${t.daily}`);
    const bars = add(card, 'div', '');
    add(card, 'p', t.ref).className = 'mrs-aicp-note';
    const sums = (v) => `${t.protein} ${Math.round(v.protein_g)} g, ${t.carbs} ${Math.round(v.carbs_g)} g, ${t.fat} ${Math.round(v.fat_g)} g`;
    const factors = r.items.map(() => 1);
    const update = () => {
      const sum = (key) => r.items.reduce((total, item, n) => total + (item[key] || 0) * factors[n], 0);
      // Estimates are shown as a range; its width follows the model's confidence.
      const spread = (item, n) => r.source !== 'estimate' && r.source ? 0 : factors[n] !== 1 ? 0.1 : ({ high: 0.1, medium: 0.2, low: 0.3 }[item.confidence] || 0.3);
      const bound = (sign) => Math.round(r.items.reduce((total, item, n) => total + item.kcal * factors[n] * (1 + sign * spread(item, n)), 0) / 5) * 5;
      const exact = r.source === 'database' || r.source === 'label';
      const weight = r.items.reduce((total, item, n) => total + item.grams * factors[n], 0);
      kcal.textContent = '';
      add(kcal, 'strong', exact ? Math.round(sum('kcal')) : `${bound(-1)}–${bound(1)}`);
      add(kcal, 'span', exact ? ` kcal in ${Math.round(weight)} g` : ' kcal');
      share.textContent = `≈ ${Math.round((sum('kcal') / r.ref.meal_kcal) * 100)} % ${t.of} ${t[r_meal]} (${r.ref.meal_kcal} kcal)`;
      bars.textContent = '';
      const row = (key, label) => {
        if (r.totals[key] === null) return;
        const percent = Math.round((sum(key) / r.ref[key]) * 100);
        bar(bars, label, `${percent} %`, percent);
      };
      row('protein_g', t.protein); row('fiber_g', t.fiber); row('added_sugar_g', t.sugar); row('fat_g', t.fat); row('carbs_g', t.carbs);
      if (r.processing) bar(bars, t.processing, t[r.processing], { low: 15, moderate: 50, high: 90 }[r.processing]);
    };
    const details = add(card, 'details', '');
    details.className = 'mrs-aicp-adjust';
    add(details, 'summary', `✏️ ${t.adjust}`);
    const list = add(details, 'ul', '');
    r.items.forEach((item, n) => {
      const li = add(list, 'li', '');
      const title = add(li, 'strong', '');
      const label = add(li, 'label', '');
      const grams = add(label, 'input', '');
      Object.assign(grams, { type: 'number', min: 0, max: 5000, step: 1, value: Math.round(item.grams), inputMode: 'numeric', disabled: !item.grams });
      grams.setAttribute('aria-label', `${item.name} (g)`);
      add(label, 'span', ' g');
      const info = add(li, 'div', '');
      const show = () => {
        const v = {};
        ['kcal', 'protein_g', 'carbs_g', 'fat_g'].forEach((k) => { v[k] = item[k] * factors[n]; });
        title.textContent = `${item.name}: ${Math.round(v.kcal)} kcal`;
        info.textContent = sums(v) + (item.confidence ? `, ${t.confidence}: ${t[item.confidence] || t.low}` : '');
      };
      grams.addEventListener('input', () => {
        if (grams.value === '' || !item.grams) return;
        factors[n] = Math.min(5000, Math.max(0, +grams.value)) / item.grams;
        show(); update();
      });
      show();
      if (r.items.length === 1 && r.package_g > item.grams && item.grams) {
        const choice = document.createElement('div'); choice.className = 'mrs-aicp-choice';
        [[t.serving, item.grams], [t.package, r.package_g]].forEach(([name, g]) => {
          const b = add(choice, 'button', `${name} (${Math.round(g)} g)`); b.type = 'button';
          b.addEventListener('click', () => { grams.value = Math.round(g); grams.dispatchEvent(new Event('input')); });
        });
        card.insertBefore(choice, kcal);
      }
    });
    if (r.notes) add(card, 'p', r.notes);
    update();
  };

  input.addEventListener('change', () => {
    out.textContent = '';
    if (input.files[0]) { img.src = URL.createObjectURL(input.files[0]); img.hidden = false; }
    box.classList.toggle('has-photo', !!input.files[0]);
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!input.files[0]) { say(t.need); return; }
    button.disabled = true; say(t.wait); showAd();
    try {
      let photo;
      try { photo = await shrink(input.files[0]); } catch { say(t.badimg); return; }
      const data = new FormData();
      data.append('photo', photo, 'teller.jpg');
      data.append('meal', new FormData(form).get('meal'));
      data.append('note', form.note.value.trim());
      r_meal = new FormData(form).get('meal');
      if (form.consent && form.consent.checked) data.append('consent', '1');
      const res = await fetch(mrsAicp.url, { method: 'POST', body: data, headers: mrsAicp.nonce ? { 'X-WP-Nonce': mrsAicp.nonce } : {} });
      const r = await res.json();
      if (!res.ok) { say(r.message || t.error); return; }
      if (r.status === 'no_food') { say(t.none); return; }
      show(r);
    } catch { say(t.error); }
    finally { button.disabled = false; }
  });
});
