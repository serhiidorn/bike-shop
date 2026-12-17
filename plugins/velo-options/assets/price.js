// The same rules as src/OptionSet.php, only for showing the price at once. The server always counts again.
// Both are checked by tests/cases.json.
export function quote(fields, input) {
  const clean = {}, lines = [], invalid = [];
  let total = 0;
  for (const field of fields) {
    if (field.when && String(clean[field.when.field] ?? '') !== field.when.value) continue;
    const raw = String(input[field.id] ?? '');
    let value = null, amount = 0;
    if (field.type === 'choice' && raw !== '') {
      const choice = field.choices.find((c) => c.id === raw);
      if (choice) [clean[field.id], value, amount] = [raw, choice.label, choice.price];
      else invalid.push(field.id);
    } else if (field.type === 'toggle' && raw === '1') {
      [clean[field.id], value, amount] = ['1', 'так', field.price];
    } else if (field.type === 'quantity' && raw !== '' && raw !== '0') {
      if (!/^\d{1,3}$/.test(raw) || +raw > field.max) invalid.push(field.id);
      else if (+raw > 0) [clean[field.id], value, amount] = [+raw, String(+raw), +raw * field.price];
    } else if (field.type === 'text') {
      const text = raw.replace(/[\s\p{C}]+/gu, ' ').trim();
      if (text !== '') {
        if ([...text].length > field.max || !/^[\p{L}\p{M}\p{N} .,!?&+\-'’ʼ№#]+$/u.test(text)) invalid.push(field.id);
        else [clean[field.id], value, amount] = [text, text, [...text.replaceAll(' ', '')].length * field.price];
      }
    }
    if (value !== null) {
      lines.push({ field: field.id, label: field.label, value, amount });
      total += amount;
    } else if (field.required && !invalid.includes(field.id)) invalid.push(field.id);
  }
  return { input: clean, lines, total, invalid };
}
