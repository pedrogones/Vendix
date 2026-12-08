<script>
document.addEventListener('DOMContentLoaded', function () {
    const PRODUCTS_PER_PAGE = 8;
    const productsGrid = document.getElementById('products-grid');
    const productCards = Array.from(productsGrid.querySelectorAll('[data-product-card="1"]'));
    const productsEmpty = document.getElementById('products-empty');
    const productsPagination = document.getElementById('products-pagination');
    const productsPrev = document.getElementById('products-prev');
    const productsNext = document.getElementById('products-next');
    const productsPages = document.getElementById('products-pages');
    const productsPageIndicator = document.getElementById('products-page-indicator');
    const categoryAllButton = document.querySelector('[data-category-chip="all"]');
    const categoryButtons = Array.from(document.querySelectorAll('[data-category-chip="item"]'));
    const searchInput = document.getElementById('products-search');
    const searchForm = document.getElementById('products-search-form');
    const clearSearch = document.getElementById('clear-product-search');
    const searchSummary = document.getElementById('search-summary');
    const searchEmptyHint = document.getElementById('search-empty-hint');
    const catalogTitle = document.getElementById('catalog-title');
    const storefrontMain = productsGrid.closest('main');
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const scrollBehavior = () => motion.matches ? 'instant' : 'smooth';
    let selectedCategoryId = 'all';
    let productsPage = 1;

    function normalizeText(value) { return value.normalize('NFD').replace(/\p{M}/gu, '').trim().toLowerCase(); }
    const searchIndex = new Map(productCards.map(card => [card, normalizeText(card.dataset.search)]));
    function setCategoryActiveStyles() {
        categoryAllButton.setAttribute('aria-pressed', selectedCategoryId === 'all' ? 'true' : 'false');
        categoryButtons.forEach(function (button) {
            button.setAttribute('aria-pressed', button.dataset.categoryId === selectedCategoryId ? 'true' : 'false');
        });
    }
    function getFilteredProducts() {
        const terms = normalizeText(searchInput.value).split(/\s+/).filter(Boolean);
        return productCards.filter(function (card) {
            const matchesCategory = selectedCategoryId === 'all' || card.dataset.categoryId === selectedCategoryId;
            const matchesSearch = terms.every(term => searchIndex.get(card).includes(term));
            return matchesCategory && matchesSearch;
        });
    }
    function renderProductsPagination(totalPages) {
        if (totalPages <= 1) { productsPagination.classList.add('hidden'); return; }
        productsPagination.classList.remove('hidden');
        productsPrev.disabled = productsPage === 1;
        productsNext.disabled = productsPage === totalPages;
        productsPages.innerHTML = '';
        const start = Math.max(1, productsPage - 2);
        const end = Math.min(totalPages, productsPage + 2);
        for (let page = start; page <= end; page += 1) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'page-btn' + (page === productsPage ? ' is-active' : '');
            button.textContent = String(page);
            if (page === productsPage) button.setAttribute('aria-current', 'page');
            button.addEventListener('click', function () { productsPage = page; renderProducts(); });
            productsPages.appendChild(button);
        }
    }
    function renderProducts() {
        const filteredProducts = getFilteredProducts();
        const searchTerm = searchInput.value.trim();
        const searching = Boolean(normalizeText(searchTerm));
        const resultCount = filteredProducts.length;
        const totalPages = Math.max(1, Math.ceil(filteredProducts.length / PRODUCTS_PER_PAGE));
        if (productsPage > totalPages) productsPage = totalPages;
        const start = (productsPage - 1) * PRODUCTS_PER_PAGE;
        const currentSlice = filteredProducts.slice(start, start + PRODUCTS_PER_PAGE);
        productCards.forEach(function (card) { card.classList.add('hidden'); });
        currentSlice.forEach(function (card) { card.classList.remove('hidden'); });
        const hasResults = resultCount > 0;
        storefrontMain.classList.toggle('is-searching', searching);
        catalogTitle.textContent = searching ? 'Resultados para “' + searchTerm + '”' : 'Catálogo';
        searchSummary.hidden = !searching;
        searchSummary.textContent = resultCount === 1 ? '1 produto encontrado' : resultCount + ' produtos encontrados';
        clearSearch.hidden = searchEmptyHint.hidden = !searching;
        productsEmpty.classList.toggle('hidden', hasResults);
        productsGrid.classList.toggle('hidden', !hasResults);
        productsPageIndicator.textContent = totalPages > 1 ? 'Página ' + productsPage + ' de ' + totalPages : '';
        renderProductsPagination(totalPages);
    }
    function goToCatalog() {
        catalogTitle.focus({ preventScroll: true });
        catalogTitle.scrollIntoView({ behavior: scrollBehavior(), block: 'start' });
    }
    [categoryAllButton, ...categoryButtons].forEach(function (button) {
        button.addEventListener('click', function () {
            selectedCategoryId = button.dataset.categoryId || 'all';
            productsPage = 1;
            setCategoryActiveStyles();
            renderProducts();
            goToCatalog();
        });
    });
    function updateSearch() {
        selectedCategoryId = 'all';
        productsPage = 1;
        const url = new URL(window.location.href);
        const term = searchInput.value.trim();
        if (normalizeText(term)) url.searchParams.set('q', term);
        else url.searchParams.delete('q');
        if (url.href !== window.location.href) window.history.replaceState(window.history.state, '', url);
        setCategoryActiveStyles();
        renderProducts();
        updateRailNav();
    }
    searchInput.addEventListener('input', updateSearch);
    searchForm.addEventListener('submit', function (event) {
        event.preventDefault();
        updateSearch();
        goToCatalog();
    });
    clearSearch.addEventListener('click', function () {
        searchInput.value = '';
        updateSearch();
        searchInput.focus();
    });
    productsPrev.addEventListener('click', function () { if (productsPage > 1) { productsPage -= 1; renderProducts(); } });
    productsNext.addEventListener('click', function () {
        const totalPages = Math.max(1, Math.ceil(getFilteredProducts().length / PRODUCTS_PER_PAGE));
        if (productsPage < totalPages) { productsPage += 1; renderProducts(); }
    });
    setCategoryActiveStyles();
    renderProducts();

    const rail = document.getElementById('category-chips-container');
    const railPrev = document.getElementById('rail-prev');
    const railNext = document.getElementById('rail-next');
    function updateRailNav() {
        if (!rail || !railPrev || !railNext) return;
        const max = Math.max(0, rail.scrollWidth - rail.clientWidth - 2);
        railPrev.disabled = rail.scrollLeft <= 2;
        railNext.disabled = rail.scrollLeft >= max;
        const overflow = rail.scrollWidth > rail.clientWidth + 8;
        railPrev.hidden = railNext.hidden = !overflow;
    }
    function nudgeRail(direction) {
        rail.scrollBy({ left: direction * Math.max(160, rail.clientWidth * 0.7), behavior: scrollBehavior() });
    }
    if (rail && railPrev && railNext) {
        railPrev.addEventListener('click', function () { nudgeRail(-1); });
        railNext.addEventListener('click', function () { nudgeRail(1); });
        rail.addEventListener('scroll', updateRailNav, { passive: true });
        window.addEventListener('resize', updateRailNav);
        updateRailNav();
    }

    const bannerControls = document.getElementById('banners-controls');
    if (bannerControls) {
        const carousel = bannerControls.closest('section');
        const track = document.getElementById('banners-track');
        const position = document.getElementById('banners-position');
        const rotation = document.getElementById('banners-rotation');
        const pauseIcon = rotation.querySelector('[data-banner-pause]');
        const playIcon = rotation.querySelector('[data-banner-play]');
        const thumbnails = Array.from(bannerControls.querySelectorAll('[data-banner-index]'));
        const pointerHover = window.matchMedia('(hover: hover)');
        const slideCount = track.children.length;
        const currentSlide = () => Math.min(slideCount - 1, Math.max(0, Math.round(track.scrollLeft / Math.max(1, track.clientWidth))));
        let autoAdvance = !motion.matches;
        let inView = false;
        let timer;

        function goToBanner(index, behavior = scrollBehavior()) {
            track.scrollTo({ left: index * track.clientWidth, behavior });
        }

        function stepBanner(direction) {
            const current = currentSlide();
            const next = (current + direction + slideCount) % slideCount;
            const wraps = Math.abs(next - current) > 1;
            goToBanner(next, wraps ? 'instant' : scrollBehavior());
        }

        function scheduleBanner() {
            window.clearTimeout(timer);
            const focused = carousel.querySelector(':focus-visible');
            if (!autoAdvance || !inView || document.hidden
                || (pointerHover.matches && carousel.matches(':hover'))
                || (focused && focused !== rotation)) return;

            timer = window.setTimeout(function () {
                stepBanner(1);
                scheduleBanner();
            }, 6000);
        }

        function updateRotation() {
            const label = autoAdvance ? 'Pausar carrossel' : 'Reproduzir carrossel';
            rotation.setAttribute('aria-label', label);
            rotation.title = label;
            pauseIcon.toggleAttribute('hidden', !autoAdvance);
            playIcon.toggleAttribute('hidden', autoAdvance);
            position.setAttribute('aria-live', autoAdvance ? 'off' : 'polite');
            scheduleBanner();
        }

        bannerControls.hidden = false;
        rotation.addEventListener('click', function () {
            autoAdvance = !autoAdvance;
            updateRotation();
        });
        bannerControls.querySelectorAll('[data-banner-step]').forEach(function (button) {
            button.addEventListener('click', function () {
                stepBanner(Number(button.dataset.bannerStep));
                scheduleBanner();
            });
        });
        thumbnails.forEach(function (thumbnail, index) {
            thumbnail.addEventListener('click', function () {
                goToBanner(index);
                scheduleBanner();
            });
        });
        track.addEventListener('scroll', function () {
            const current = currentSlide();
            const label = (current + 1) + ' / ' + slideCount;
            if (position.textContent !== label) {
                position.textContent = label;
                thumbnails.forEach(function (thumbnail, index) {
                    if (index === current) thumbnail.setAttribute('aria-current', 'true');
                    else thumbnail.removeAttribute('aria-current');
                });
            }
            scheduleBanner();
        }, { passive: true });
        carousel.addEventListener('mouseenter', scheduleBanner);
        carousel.addEventListener('mouseleave', scheduleBanner);
        carousel.addEventListener('focusin', scheduleBanner);
        carousel.addEventListener('focusout', function () { queueMicrotask(scheduleBanner); });
        document.addEventListener('visibilitychange', scheduleBanner);
        motion.addEventListener('change', function (event) {
            if (event.matches) {
                autoAdvance = false;
                updateRotation();
            }
        });
        new IntersectionObserver(function ([entry]) {
            inView = entry.intersectionRatio >= 0.25;
            scheduleBanner();
        }, { threshold: 0.25 }).observe(carousel);
        updateRotation();
    }
});
</script>
