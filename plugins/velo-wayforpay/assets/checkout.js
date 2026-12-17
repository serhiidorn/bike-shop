(() => {
  const data = window.wc.wcSettings.getSetting('velo_wayforpay_data', {});
  const { createElement } = window.wp.element;
  const content = createElement('div', null, data.description);
  window.wc.wcBlocksRegistry.registerPaymentMethod({
    name: 'velo_wayforpay', label: createElement('span', null, data.title), ariaLabel: data.title,
    content, edit: content, canMakePayment: () => true, supports: { features: data.supports ?? ['products'] },
  });
})();
