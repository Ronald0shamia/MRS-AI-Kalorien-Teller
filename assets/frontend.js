document.querySelectorAll('.mrs-aicp').forEach((box) => {
  const t = mrsAicp.t, form = box.querySelector('form'), input = box.querySelector('input[type=file]');
  const out = box.querySelector('.mrs-aicp-result'), img = box.querySelector('img'), button = box.querySelector('button');
  const add = (parent, tag, text) => { const el = document.createElement(tag); el.textContent = text; parent.appendChild(el); return el; };
  const say = (text) => { out.textContent = ''; add(out, 'p', text); };

  // Shrinks the photo in the browser; re-encoding also removes EXIF data such as the location.
  const shrink = async (file) => {
    const bmp = await createImageBitmap(file);
    const scale = Math.min(1, 1280 / Math.max(bmp.width, bmp.height));
    const c = document.createElement('canvas');
    c.width = Math.round(bmp.width * scale); c.height = Math.round(bmp.height * scale);
    c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
    return new Promise((ok, fail) => c.toBlob((b) => (b ? ok(b) : fail()), 'image/jpeg', 0.85));
  };

  const hour = new Date().getHours();
  const now = hour < 11 ? 'breakfast' : hour < 15 ? 'lunch' : hour >= 17 && hour < 22 ? 'dinner' : 'snack';
  box.querySelector(`input[value=${now}]`).checked = true;

  const bar = (parent, label, level, fill) => {
    const row = add(parent, 'div', ''); row.className = 'mrs-aicp-row';
    add(row, 'span', label); add(row, 'span', t[level]).className = 'mrs-aicp-level';
    const track = add(row, 'div', ''); track.className = 'mrs-aicp-track';
    add(track, 'div', '').style.width = `${Math.max(4, fill)}%`;
  };

  // Corrected portions are recalculated in the browser, without another AI request.
  const render = (r) => {
    out.textContent = '';
    const card = add(out, 'div', ''); card.className = 'mrs-aicp-card';
    add(card, 'h4', r.title || t.total);
    const kcal = add(card, 'p', ''); kcal.className = 'mrs-aicp-kcal';
    if (r.tip) { const tip = add(card, 'div', ''); tip.className = 'mrs-aicp-tip'; add(tip, 'strong', t.tip); add(tip, 'p', r.tip); }
    add(card, 'h5', t.breakdown);
    const bars = add(card, 'div', '');
    add(card, 'p', t.ref).className = 'mrs-aicp-note';
    const sums = (v) => `${t.protein} ${Math.round(v.protein_g)} g, ${t.carbs} ${Math.round(v.carbs_g)} g, ${t.fat} ${Math.round(v.fat_g)} g`;
    const factors = r.items.map(() => 1);
    const update = () => {
      const sum = (key) => r.items.reduce((total, item, n) => total + (item[key] || 0) * factors[n], 0);
      kcal.textContent = '';
      add(kcal, 'strong', Math.round(sum('kcal')));
      add(kcal, 'span', ` kcal (${t.total.toLowerCase()})`);
      bars.textContent = '';
      const row = (key, label) => {
        if (r.totals[key] === null) return;
        const ratio = sum(key) / r.ref[key];
        bar(bars, label, ratio < 0.67 ? 'low' : ratio <= 1.33 ? 'moderate' : 'high', Math.min(1, ratio / 2) * 100);
      };
      row('protein_g', t.protein); row('fiber_g', t.fiber);
      if (r.processing) bar(bars, t.processing, r.processing, { low: 15, moderate: 50, high: 90 }[r.processing]);
      row('added_sugar_g', t.sugar); row('fat_g', t.fat); row('carbs_g', t.carbs);
    };
    const details = add(card, 'details', '');
    add(details, 'summary', `${t.details}: ${t.adjust}`);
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
        info.textContent = `${sums(v)}, ${t.confidence}: ${t[item.confidence] || t.low}`;
      };
      grams.addEventListener('input', () => {
        if (grams.value === '' || !item.grams) return;
        factors[n] = Math.min(5000, Math.max(0, +grams.value)) / item.grams;
        show(); update();
      });
      show();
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
    button.disabled = true; say(t.wait);
    try {
      let photo;
      try { photo = await shrink(input.files[0]); } catch { say(t.badimg); return; }
      const data = new FormData();
      data.append('photo', photo, 'teller.jpg');
      data.append('meal', new FormData(form).get('meal'));
      if (form.consent && form.consent.checked) data.append('consent', '1');
      const res = await fetch(mrsAicp.url, { method: 'POST', body: data, headers: mrsAicp.nonce ? { 'X-WP-Nonce': mrsAicp.nonce } : {} });
      const r = await res.json();
      if (!res.ok) { say(r.message || t.error); return; }
      if (r.status === 'no_food') { say(t.none); return; }
      render(r);
      const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      out.scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'start' });
    } catch { say(t.error); }
    finally { button.disabled = false; }
  });
});
