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

  input.addEventListener('change', () => {
    out.textContent = '';
    if (input.files[0]) { img.src = URL.createObjectURL(input.files[0]); img.hidden = false; }
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    button.disabled = true; say(t.wait);
    try {
      let photo;
      try { photo = await shrink(input.files[0]); } catch { say(t.badimg); return; }
      const data = new FormData();
      data.append('photo', photo, 'teller.jpg');
      if (form.consent && form.consent.checked) data.append('consent', '1');
      const res = await fetch(mrsAicp.url, { method: 'POST', body: data, headers: mrsAicp.nonce ? { 'X-WP-Nonce': mrsAicp.nonce } : {} });
      const r = await res.json();
      if (!res.ok) { say(r.message || t.error); return; }
      if (r.status === 'no_food') { say(t.none); return; }
      out.textContent = '';
      add(out, 'h4', `${t.total}: ${Math.round(r.totals.kcal)} kcal`);
      const sums = (v) => `${t.protein} ${Math.round(v.protein_g)} g · ${t.carbs} ${Math.round(v.carbs_g)} g · ${t.fat} ${Math.round(v.fat_g)} g`;
      add(out, 'p', sums(r.totals));
      const list = add(out, 'ul', '');
      r.items.forEach((i) => {
        const li = add(list, 'li', '');
        add(li, 'strong', `${i.name}: ${Math.round(i.kcal)} kcal`);
        add(li, 'div', `${Math.round(i.grams)} g · ${sums(i)} · ${t.confidence}: ${t[i.confidence] || t.low}`);
      });
      if (r.notes) add(out, 'p', r.notes);
    } catch { say(t.error); }
    finally { button.disabled = false; }
  });
});
