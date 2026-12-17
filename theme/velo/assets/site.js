(() => {
  const money = (k) => (k / 100).toLocaleString('uk-UA', { maximumFractionDigits: 2 }).replace(/\s/g, '\u202f') + '\u202f₴';

  // Puts a new photo in place only when it is ready: the old one stays until then, nothing blinks.
  function swap(img, src, srcset = '') {
    const next = new Image();
    if (srcset) { next.sizes = img.sizes; next.srcset = srcset; }
    next.src = src;
    img.wanted = src;
    next.decode().catch(() => {}).then(() => {
      if (img.wanted !== src) return; // another colour has been chosen meanwhile
      img.srcset = srcset;
      img.src = src;
    });
  }

  // Colour dots on the first screen and on catalog cards: they change the photo, the background and the link.
  document.addEventListener('click', (e) => {
    const dot = e.target.closest('[data-switch] button[data-ink]');
    if (!dot) return;
    const box = dot.closest('[data-switch]');
    const scope = box.classList.contains('hero') ? document.body : box;
    scope.style.setProperty('--frame', dot.dataset.ink);
    scope.style.setProperty('--field', dot.dataset.field);
    swap(box.querySelector('[data-bike]'), dot.dataset.src);
    box.querySelectorAll('[data-link]').forEach((a) => { a.href = dot.dataset.href; });
    box.querySelectorAll('button[data-ink]').forEach((b) => b.setAttribute('aria-pressed', b === dot));
  });

  document.addEventListener('wheel', () => { if (document.activeElement?.type === 'number') document.activeElement.blur(); }, { passive: true });

  const layersBox = document.querySelector('.layers');
  document.addEventListener('velo:quote', ({ detail }) => {
    document.querySelectorAll('[data-total]').forEach((node) => { node.textContent = money(detail.total); });
    if (layersBox) {
      const have = [...layersBox.children];
      const now = detail.layers.map((src) => have.find((img) => img.src === src) ?? Object.assign(new Image(), { src, alt: '' }));
      const token = layersBox.token = {};
      Promise.all(now.map((img) => img.decode().catch(() => {}))).then(() => { if (layersBox.token === token) layersBox.replaceChildren(...now); });
    }
    const plate = document.querySelector('.plate');
    if (plate && detail.text !== null) {
      plate.hidden = !detail.text;
      plate.textContent = detail.text;
    }
  });

  const bar = document.querySelector('.buybar');
  const form = document.querySelector('form.cart-form');
  if (bar) bar.querySelector('button').addEventListener('click', () => form.requestSubmit());
  if (!form) return;

  const data = JSON.parse(form.dataset.variations);
  const stage = document.querySelector('[data-stage]');
  const stock = form.querySelector('.stock');
  const button = form.querySelector('button[type=submit]');
  const value = (name) => form.querySelector(`input[name=attribute_pa_${name}]:checked`)?.value ?? '';

  function choose() {
    const color = value('color'), size = value('size');
    // Sizes that are sold out in this colour stay visible but crossed out.
    form.querySelectorAll('input[name=attribute_pa_size]').forEach((input) => {
      input.closest('label').classList.toggle('off', !data.variations.some((v) => v.color === color && v.size === input.value && v.stock));
    });
    const now = data.variations.find((v) => v.color === color && v.size === size);
    const look = data.colors[color];
    if (look) {
      document.body.style.setProperty('--frame', look.ink);
      document.body.style.setProperty('--field', look.field);
      form.querySelector('[data-color-name]').textContent = form.querySelector('input[name=attribute_pa_color]:checked').dataset.name;
      if (look.src && stage.dataset.color !== color) { swap(stage, look.src, look.srcset); stage.dataset.color = color; }
    }
    form.elements.variation_id.value = now?.id ?? '';
    const ok = !!now?.stock;
    button.disabled = !ok;
    if (bar) bar.querySelector('button').disabled = !ok;
    const left = now?.left;
    stock.textContent = !ok ? 'Цього поєднання немає в наявності. Оберіть інший розмір або колір.' : left !== null && left <= 3 ? `Залишилось: ${left}` : 'Є в наявності';
    stock.classList.toggle('no', !ok);
    if (now) {
      const label = [data.name, form.querySelector('input[name=attribute_pa_color]:checked')?.dataset.name.toLowerCase(), form.querySelector('input[name=attribute_pa_size]:checked + b')?.textContent].filter(Boolean).join(', ');
      document.querySelectorAll('[data-total]').forEach((node) => { node.textContent = money(now.price); });
      form.dispatchEvent(new CustomEvent('velo:variation', { detail: { price: now.price, label } }));
    }
  }
  form.addEventListener('change', (e) => { if (e.target.name?.startsWith('attribute_')) choose(); });
  // The options script is a module and starts later: repeat once for it.
  choose();
  window.addEventListener('load', choose);
})();
