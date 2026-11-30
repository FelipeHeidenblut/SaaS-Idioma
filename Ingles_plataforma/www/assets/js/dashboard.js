function normalize(value) {
    return value.trim().toLocaleLowerCase('pt-BR').normalize('NFD').replace(/\p{Diacritic}/gu, '');
}

for (const form of document.querySelectorAll('[data-track-form]')) {
    form.querySelector('button').hidden = true;
    form.querySelector('select').addEventListener('change', () => form.requestSubmit());
}

const menu = document.querySelector('#menu');
for (const button of document.querySelectorAll('[data-open]')) {
    button.addEventListener('click', () => {
        const dialog = document.getElementById(button.dataset.open);
        if (menu.open && dialog !== menu) menu.close();
        if (!dialog.open) dialog.showModal();
    });
}
for (const dialog of document.querySelectorAll('dialog')) {
    dialog.addEventListener('click', (event) => {
        if (event.target !== dialog) return;
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right
            || event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
    });
}
for (const link of menu.querySelectorAll('[data-lessons-link]')) {
    link.addEventListener('click', () => menu.close());
}
const mobile = window.matchMedia('(max-width: 900px)');
mobile.addEventListener('change', () => {
    if (!mobile.matches && menu.open) menu.close();
});

const search = document.querySelector('#lesson-search');
const filters = [...document.querySelectorAll('[data-filter]')];
const modules = [...document.querySelectorAll('[data-module]')].map((element) => ({
    element,
    lessons: [...element.querySelectorAll('[data-lesson]')],
}));
const empty = document.querySelector('[data-empty]');
let selected = '';
let openBeforeSearch = null;
document.querySelector('[data-search-control]').hidden = false;
document.querySelector('[data-filters]').hidden = false;

function applyFilters() {
    const query = normalize(search.value);
    if (query && !openBeforeSearch) {
        openBeforeSearch = modules.map(({ element }) => element.open);
    }
    let count = 0;
    for (const [index, { element, lessons }] of modules.entries()) {
        const matchesModule = selected === '' || selected === element.dataset.module;
        let matches = 0;
        for (const lesson of lessons) {
            const visible = matchesModule && normalize(lesson.dataset.lesson).includes(query);
            lesson.hidden = !visible;
            if (visible) matches++;
        }
        element.hidden = matches === 0;
        if (query) element.open = matches > 0;
        else if (openBeforeSearch) element.open = selected === '' ? openBeforeSearch[index] : matches > 0;
        count += matches;
    }
    if (!query) openBeforeSearch = null;
    empty.hidden = count !== 0;
}

for (const filter of filters) {
    filter.addEventListener('click', () => {
        selected = filter.dataset.filter;
        for (const button of filters) button.setAttribute('aria-pressed', String(button === filter));
        if (selected !== '') {
            modules.find(({ element }) => element.dataset.module === selected).element.open = true;
        }
        applyFilters();
    });
}
search.addEventListener('input', applyFilters);

const glossary = document.querySelector('#glossary-search');
const terms = [...document.querySelectorAll('[data-term]')];
glossary.addEventListener('input', () => {
    const query = normalize(glossary.value);
    for (const term of terms) term.hidden = !normalize(term.textContent).includes(query);
    document.querySelector('[data-term-empty]').hidden = terms.some((term) => !term.hidden);
});
