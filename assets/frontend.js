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

  input.addEventListener('change', () => {
    out.textContent = '';
    if (input.files[0]) { img.src = URL.createObjectURL(input.files[0]); img.hidden = false; }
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
      out.textContent = '';
      const card = add(out, 'div', ''); card.className = 'mrs-aicp-card';
      add(card, 'h4', r.title || t.total);
      add(card, 'p', `${t.total}: ${Math.round(r.totals.kcal)} kcal`).className = 'mrs-aicp-kcal';
      if (r.tip) { const tip = add(card, 'div', ''); tip.className = 'mrs-aicp-tip'; add(tip, 'strong', t.tip); add(tip, 'p', r.tip); }
      add(card, 'h5', t.breakdown);
      const row = (key, label) => { const l = r.levels[key]; if (l) bar(card, label, l.level, l.fill); };
      row('protein_g', t.protein); row('fiber_g', t.fiber);
      if (r.processing) bar(card, t.processing, r.processing, { low: 15, moderate: 50, high: 90 }[r.processing]);
      row('added_sugar_g', t.sugar); row('fat_g', t.fat); row('carbs_g', t.carbs);
      add(card, 'p', t.ref).className = 'mrs-aicp-note';
      const sums = (v) => `${t.protein} ${Math.round(v.protein_g)} g, ${t.carbs} ${Math.round(v.carbs_g)} g, ${t.fat} ${Math.round(v.fat_g)} g`;
      const details = add(card, 'details', '');
      add(details, 'summary', t.details);
      const list = add(details, 'ul', '');
      r.items.forEach((i) => {
        const li = add(list, 'li', '');
        add(li, 'strong', `${i.name}: ${Math.round(i.kcal)} kcal`);
        add(li, 'div', `${Math.round(i.grams)} g, ${sums(i)}, ${t.confidence}: ${t[i.confidence] || t.low}`);
      });
      if (r.notes) add(card, 'p', r.notes);
    } catch { say(t.error); }
    finally { button.disabled = false; }
  });
});
