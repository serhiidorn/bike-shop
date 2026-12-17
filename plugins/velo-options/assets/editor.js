// Editor of an option group. State lives in `fields`; every change is written to the hidden JSON input.
(() => {
  const root = document.getElementById('velo-editor');
  const json = document.getElementById('velo-json');
  const pictures = JSON.parse(root.dataset.pictures);
  const fields = JSON.parse(json.value);
  const TYPES = { choice: 'Один зі списку', toggle: 'Так або ні', quantity: 'Кількість', text: 'Напис' };

  const el = (tag, props = {}, ...children) => {
    const node = Object.assign(document.createElement(tag), props);
    node.append(...children.filter(Boolean));
    return node;
  };
  const save = () => { json.value = JSON.stringify(fields); };
  const newId = (prefix, taken) => { let n = taken.length + 1; while (taken.includes(prefix + n)) n++; return prefix + n; };
  const move = (list, i, step) => { const [x] = list.splice(i, 1); list.splice(i + step, 0, x); draw(); };

  function input(label, row, key, { type = 'text', money = false, width = '' } = {}) {
    const box = el('input', { type, value: money ? (row[key] ?? 0) / 100 : row[key] ?? '' });
    if (type === 'number') Object.assign(box, { min: 0, step: money ? 0.01 : 1 });
    box.addEventListener('input', () => { row[key] = money ? Math.round(box.value * 100) : type === 'number' ? +box.value : box.value; save(); });
    if (key === 'label') box.addEventListener('change', draw);
    return el('label', { className: `ke-input ${width}` }, el('span', { textContent: label }), box);
  }

  function layer(row) {
    const button = el('button', { type: 'button', className: 'button ke-layer', title: 'Малюнок поверх фото товару' });
    if (row.layer) button.append(el('img', { src: pictures[row.layer] ?? '', alt: 'Шар вибрано' })); else button.textContent = 'Шар на фото';
    button.addEventListener('click', () => {
      const frame = wp.media({ title: 'Малюнок поверх фото товару', library: { type: 'image' }, multiple: false });
      frame.on('select', () => { const a = frame.state().get('selection').first().toJSON(); row.layer = a.id; pictures[a.id] = a.sizes?.thumbnail?.url ?? a.url; draw(); });
      frame.open();
    });
    return el('span', { className: 'ke-layer-box' }, button, row.layer && act('Прибрати шар', '×', () => { row.layer = 0; draw(); }));
  }

  function act(title, text, onclick, disabled = false) {
    const b = el('button', { type: 'button', className: 'button-link ke-act', textContent: text, disabled });
    b.setAttribute('aria-label', title); b.title = title; b.addEventListener('click', onclick);
    return b;
  }
  const actions = (list, i, what) => el('span', { className: 'ke-acts' },
    act(`${what}: вище`, '↑', () => move(list, i, -1), i === 0), act(`${what}: нижче`, '↓', () => move(list, i, 1), i === list.length - 1),
    act(`${what}: видалити`, '×', () => { list.splice(i, 1); draw(); }));

  function condition(field, index) {
    const select = el('select');
    select.append(el('option', { value: '', textContent: 'завжди' }));
    for (const f of fields.slice(0, index)) {
      const values = f.type === 'choice' ? f.choices.map((c) => [c.id, c.label]) : f.type === 'toggle' ? [['1', 'так']] : [];
      for (const [value, label] of values) select.append(el('option', { value: `${f.id}|${value}`, textContent: `якщо «${f.label}»: ${label}` }));
    }
    select.value = field.when ? `${field.when.field}|${field.when.value}` : '';
    select.addEventListener('change', () => { const [f, value] = select.value.split('|'); if (f) field.when = { field: f, value }; else delete field.when; save(); });
    return el('label', { className: 'ke-input ke-wide' }, el('span', { textContent: 'Показувати' }), select);
  }

  function card(field, i) {
    const required = el('input', { type: 'checkbox', checked: !!field.required });
    required.addEventListener('change', () => { field.required = required.checked; save(); });
    const box = el('section', { className: 'ke-card' },
      el('header', {}, el('b', { textContent: field.label || 'Нова опція' }), el('span', { textContent: TYPES[field.type] }), actions(fields, i, field.label)),
      el('div', { className: 'ke-row' }, input('Назва', field, 'label', { width: 'ke-wide' }), condition(field, i), el('label', { className: 'ke-check' }, required, ' Обов’язкова')));
    if (field.type === 'choice') {
      const list = el('div', { className: 'ke-choices' });
      field.choices.forEach((choice, n) => list.append(el('div', { className: 'ke-row' },
        input('Варіант', choice, 'label', { width: 'ke-wide' }), input('Примітка', choice, 'note'), input('Доплата, ₴', choice, 'price', { type: 'number', money: true, width: 'ke-price' }),
        input('Колір', choice, 'swatch', { width: 'ke-price' }), layer(choice), actions(field.choices, n, choice.label))));
      const add = el('button', { type: 'button', className: 'button', textContent: 'Додати варіант' });
      add.addEventListener('click', () => { field.choices.push({ id: newId('v', field.choices.map((c) => c.id)), label: '', note: '', price: 0, layer: 0, swatch: '' }); draw(); });
      box.append(list, add);
    } else {
      const price = { toggle: 'Доплата, ₴', quantity: 'Ціна за штуку, ₴', text: 'Ціна за знак, ₴' }[field.type];
      box.append(el('div', { className: 'ke-row' }, input(price, field, 'price', { type: 'number', money: true, width: 'ke-price' }),
        field.type !== 'toggle' && input(field.type === 'text' ? 'Найбільше знаків' : 'Найбільше штук', field, 'max', { type: 'number', width: 'ke-price' }), field.type === 'toggle' && layer(field)));
    }
    return box;
  }

  function draw() {
    const buttons = Object.entries(TYPES).map(([type, label]) => {
      const b = el('button', { type: 'button', className: 'button', textContent: `+ ${label}` });
      b.addEventListener('click', () => {
        const field = { id: newId('o', fields.map((f) => f.id)), type, label: '', required: false };
        if (type === 'choice') field.choices = [1, 2].map((n) => ({ id: `v${n}`, label: '', note: '', price: 0, layer: 0, swatch: '' })); else field.price = 0;
        if (type === 'quantity' || type === 'text') field.max = 10;
        fields.push(field); draw(); root.querySelector('.ke-card:last-of-type input')?.focus();
      });
      return b;
    });
    root.replaceChildren(...fields.map(card), el('div', { className: 'ke-add' }, ...buttons));
    save();
  }
  draw();
})();
