import { quote } from './price.js';

const PREFIX = 'velo[';

const money = (k) => (k / 100).toLocaleString('uk-UA', { minimumFractionDigits: k % 100 ? 2 : 0 }).replace(/\s/g, '\u202f') + '\u202f₴';

for (const root of document.querySelectorAll('.velo-options')) {
  const form = root.closest('form');
  const fields = JSON.parse(root.dataset.fields);
  const sum = root.querySelector('.ko-sum');
  let base = { price: +root.dataset.base, label: '' };

  const read = () => Object.fromEntries([...new FormData(form)].flatMap(([k, v]) => (k.startsWith(PREFIX) ? [[k.slice(PREFIX.length, -1), v]] : [])));

  function layers(input) {
    // Option pictures lie over the product photo: a saddle, tyres, a rack.
    return fields.flatMap((f) => {
      const url = f.type === 'choice' ? f.choices.find((c) => c.id === input[f.id])?.layerUrl : input[f.id] && f.layerUrl;
      return url ? [url] : [];
    });
  }

  function draw() {
    const input = read();
    const result = quote(fields, input);
    let changed = false;
    for (const field of fields) {
      const box = root.querySelector(`[data-field="${field.id}"]`);
      const shown = !field.when || String(result.input[field.when.field] ?? '') === field.when.value;
      changed ||= box.disabled === shown;
      box.hidden = !shown;
      box.disabled = !shown;
      const error = box.querySelector('.ko-error');
      const wrong = shown && result.invalid.includes(field.id) && input[field.id];
      error.hidden = !wrong;
      error.textContent = wrong ? 'Перевірте значення: задовге або має недозволені знаки.' : '';
    }
    if (changed) return draw(); // a field that has just appeared brings its own value
    const rows = [[base.label || 'Товар', base.price], ...result.lines.map((l) => [fields.find((f) => f.id === l.field).type === 'toggle' ? l.label : `${l.label}: ${l.value}`, l.amount])];
    sum.hidden = false;
    sum.querySelector('ul').replaceChildren(...rows.map(([name, price]) => {
      const li = document.createElement('li');
      li.append(Object.assign(document.createElement('span'), { textContent: name }), Object.assign(document.createElement('span'), { textContent: price ? money(price) : '' }));
      return li;
    }));
    sum.querySelector('strong').textContent = money(base.price + result.total);
    const engraved = fields.find((f) => f.type === 'text' && f.price > 0);
    document.dispatchEvent(new CustomEvent('velo:quote', { detail: { total: base.price + result.total, layers: layers(result.input), text: engraved ? String(result.input[engraved.id] ?? '') : null } }));
  }

  form.addEventListener('input', draw);
  // The theme tells which variation is chosen.
  form.addEventListener('velo:variation', (e) => { base = e.detail; draw(); });
  draw();
}
