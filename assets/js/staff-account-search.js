function normalizeSearchText(value) {
    return value
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd')
        .replace(/Đ/g, 'D')
        .toLocaleLowerCase('vi');
}

document.querySelectorAll('[data-account-search]').forEach((input) => {
    const list = input.closest('.staff-list-panel')?.querySelector('.staff-account-list');
    if (!list) return;

    const cards = [...list.querySelectorAll('[data-account-card]')];
    const count = input.closest('.staff-list-panel').querySelector('[data-account-count]');
    const noResults = list.querySelector('[data-account-no-results]');
    const total = cards.length;

    const updateResults = () => {
        const terms = normalizeSearchText(input.value).trim().split(/\s+/).filter(Boolean);
        let visibleCount = 0;

        cards.forEach((card) => {
            const text = normalizeSearchText(card.dataset.search || '');
            const matches = terms.every((term) => text.includes(term));
            card.hidden = !matches;
            if (matches) visibleCount++;
        });

        if (count) count.textContent = `Hiển thị ${visibleCount}/${total} tài khoản`;
        if (noResults) noResults.hidden = visibleCount > 0;
    };

    input.addEventListener('input', updateResults);
});
