for (const name of ['irpg_zarinpal', 'irpg_irandargah', 'irpg_aqayepardakht']) {
    const data = window.wc.wcSettings.getSetting(name + '_data', null);
    if (!data?.title) continue;

    const create = window.wp.element.createElement;
    const label = create('span', { style: { display: 'inline-flex', alignItems: 'center', gap: '8px' } },
        data.logo && create('img', { src: data.logo, alt: data.alt, width: 44, height: 28, style: { objectFit: 'contain' } }),
        data.title);
    const description = create('div', { style: { whiteSpace: 'pre-line' } }, data.description);

    window.wc.wcBlocksRegistry.registerPaymentMethod({
        name, label, ariaLabel: data.title, content: description, edit: description,
        canMakePayment: ({ cartTotals }) => {
            if (!cartTotals) return true;
            const scale = { IRR: 0, IRT: 1, IRHR: 3, IRHT: 4 }[cartTotals.currency_code];
            const digits = cartTotals.currency_minor_unit;
            if (scale === undefined || !Number.isInteger(digits) || digits < 0 || digits > 12 ||
                !/^[0-9]{1,36}$/.test(cartTotals.total_price)) return false;
            const amount = BigInt(cartTotals.total_price) * 10n ** BigInt(scale);
            const divisor = 10n ** BigInt(digits);
            const rials = amount / divisor;
            return amount % divisor === 0n && rials % BigInt(data.increment) === 0n
                && rials >= BigInt(data.minimum) && rials <= BigInt(data.maximum);
        },
        supports: { features: data.supports }
    });
}
