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
    const catalogTitle = document.getElementById('catalog-title');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const scrollBehavior = () => motion.matches ? 'instant' : 'smooth';
    let selectedCategoryId = 'all';
    let productsPage = 1;

    function normalizeText(value) { return value.normalize('NFD').replace(/\p{M}/gu, '').trim().toLowerCase(); }
    function setCategoryActiveStyles() {
        categoryAllButton.setAttribute('aria-pressed', selectedCategoryId === 'all' ? 'true' : 'false');
        categoryButtons.forEach(function (button) {
            button.setAttribute('aria-pressed', button.dataset.categoryId === selectedCategoryId ? 'true' : 'false');
        });
    }
    function getFilteredProducts() {
        const searchTerm = normalizeText(searchInput.value);
        return productCards.filter(function (card) {
            const matchesCategory = selectedCategoryId === 'all' || card.dataset.categoryId === selectedCategoryId;
            const matchesSearch = searchTerm === '' || normalizeText(card.dataset.search).includes(searchTerm);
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
        const totalPages = Math.max(1, Math.ceil(filteredProducts.length / PRODUCTS_PER_PAGE));
        if (productsPage > totalPages) productsPage = totalPages;
        const start = (productsPage - 1) * PRODUCTS_PER_PAGE;
        const currentSlice = filteredProducts.slice(start, start + PRODUCTS_PER_PAGE);
        productCards.forEach(function (card) { card.classList.add('hidden'); });
        currentSlice.forEach(function (card) { card.classList.remove('hidden'); });
        const hasResults = filteredProducts.length > 0;
        productsEmpty.classList.toggle('hidden', hasResults);
        productsGrid.classList.toggle('hidden', !hasResults);
        productsPageIndicator.textContent = hasResults ? 'Página ' + productsPage + ' de ' + totalPages : 'Nenhum resultado';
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
    searchInput.addEventListener('input', function () { productsPage = 1; renderProducts(); });
    searchInput.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') goToCatalog();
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
        const track = document.getElementById('banners-track');
        const position = document.getElementById('banners-position');
        const slideCount = track.children.length;
        const currentSlide = () => Math.min(slideCount - 1, Math.round(track.scrollLeft / track.clientWidth));

        bannerControls.hidden = false;
        bannerControls.querySelectorAll('[data-banner-step]').forEach(function (button) {
            button.addEventListener('click', function () {
                const next = (currentSlide() + Number(button.dataset.bannerStep) + slideCount) % slideCount;
                track.scrollTo({ left: next * track.clientWidth, behavior: scrollBehavior() });
            });
        });
        track.addEventListener('scroll', function () {
            const label = (currentSlide() + 1) + ' / ' + slideCount;
            if (position.textContent !== label) position.textContent = label;
        }, { passive: true });
    }

    const panel = document.getElementById('chatbot-panel');
    const form = document.getElementById('chatbot-form');
    const input = document.getElementById('chatbot-input');
    const messages = document.getElementById('chatbot-messages');
    const loader = document.getElementById('chatbot-loader');
    const chatToggle = document.getElementById('chatbot-toggle');
    let chatIsOpen = false;
    const toggleChat = function (openState, prefill) {
        chatIsOpen = openState;
        panel.classList.toggle('is-open', chatIsOpen);
        chatToggle.setAttribute('aria-expanded', String(chatIsOpen));
        if (chatIsOpen && typeof prefill === 'string' && prefill !== '') input.value = prefill;
        if (chatIsOpen) input.focus();
    };
    function bindOpen(id) {
        const el = document.getElementById(id);
        if (el) el.addEventListener('click', function (event) {
            if (el.tagName === 'A') event.preventDefault();
            toggleChat(true);
        });
    }
    bindOpen('chatbot-toggle'); bindOpen('hero-chat'); bindOpen('path-chat'); bindOpen('footer-chat');
    document.getElementById('chatbot-minimize').addEventListener('click', function () { toggleChat(false); });

    const appendMessage = function (role, text) {
        const bubble = document.createElement('div');
        bubble.className = role === 'user' ? 'chatbot-bubble chatbot-bubble--user' : 'chatbot-bubble chatbot-bubble--bot';
        bubble.textContent = text;
        messages.appendChild(bubble);
        messages.scrollTop = messages.scrollHeight;
    };
    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        const message = input.value.trim();
        if (!message) return;
        appendMessage('user', message);
        input.value = '';
        loader.classList.add('is-visible');
        try {
            const response = await fetch(@json(route('chatbot.message')), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken || '' },
                body: JSON.stringify({ message: message }),
            });
            const payload = await response.json();
            appendMessage('assistant', payload.reply || 'Não consegui responder agora.');
            refreshCart();
        } catch (error) {
            appendMessage('assistant', 'Não consegui responder agora. Tente novamente em alguns segundos.');
        } finally {
            loader.classList.remove('is-visible');
        }
    });

    const cartDrawer = document.getElementById('cart-drawer');
    const cartItems = document.getElementById('cart-items');
    const cartCount = document.getElementById('cart-count');
    const cartSubtotal = document.getElementById('cart-subtotal');
    function money(value) {
        return 'R$ ' + Number(value).toFixed(2).replace('.', ',');
    }
    async function refreshCart() {
        const response = await fetch(@json(route('storefront.cart.show')), { headers: { 'Accept': 'application/json' } });
        const payload = await response.json();
        cartCount.textContent = String(payload.total_items || 0);
        if (!payload.items || payload.items.length === 0) {
            cartItems.textContent = 'Sacola vazia.';
            cartSubtotal.textContent = '';
            return payload;
        }
        cartItems.replaceChildren(...payload.items.map(function (item) {
            const row = document.createElement('p');
            row.textContent = item.quantity + '× ' + item.name + ' · ' + money(item.unit_price);
            return row;
        }));
        var totals = 'Subtotal ' + money(payload.subtotal);
        if (Number(payload.discount || 0) > 0) {
            totals += ' · Cupom ' + ((payload.coupon && payload.coupon.code) || '') + ' −' + money(payload.discount);
            totals += ' · Total ' + money(payload.total);
        }
        cartSubtotal.textContent = totals;
        return payload;
    }
    const couponForm = document.getElementById('cart-coupon-form');
    const couponMsg = document.getElementById('cart-coupon-msg');
    if (couponForm) {
        couponForm.addEventListener('submit', async function (event) {
            event.preventDefault();
            const code = document.getElementById('cart-coupon-code').value.trim();
            if (!code) return;
            const response = await fetch(@json(route('storefront.cart.coupon')), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken || '' },
                body: JSON.stringify({ code: code }),
            });
            const payload = await response.json();
            if (couponMsg) couponMsg.textContent = payload.ok ? 'Cupom aplicado.' : (payload.reply || 'Cupom inválido.');
            refreshCart();
        });
    }
    document.getElementById('topbar-cart').addEventListener('click', function () {
        cartDrawer.classList.add('is-open');
        refreshCart();
    });
    document.getElementById('cart-close').addEventListener('click', function () { cartDrawer.classList.remove('is-open'); });
    document.getElementById('cart-checkout').addEventListener('click', function () {
        cartDrawer.classList.remove('is-open');
        toggleChat(true, 'finalizar pedido');
    });
    refreshCart();

    const pdp = document.getElementById('pdp');
    let pdpProductId = null;
    let pdpQty = 1;
    function openPdp(card) {
        pdpProductId = card.dataset.productId;
        pdpQty = 1;
        document.getElementById('pdp-name').textContent = card.dataset.productName || '';
        document.getElementById('pdp-price').textContent = 'R$ ' + (card.dataset.productPrice || '');
        document.getElementById('pdp-qty').textContent = '1';
        const imgWrap = document.getElementById('pdp-img');
        imgWrap.replaceChildren();
        if (card.dataset.productImage) {
            const image = document.createElement('img');
            image.src = card.dataset.productImage;
            image.alt = '';
            imgWrap.append(image);
        }
        pdp.hidden = false;
        pdp.classList.add('is-open');
    }
    document.querySelectorAll('[data-product-id]').forEach(function (card) {
        card.addEventListener('click', function () { openPdp(card); });
    });
    document.getElementById('pdp-close').addEventListener('click', function () { pdp.classList.remove('is-open'); pdp.hidden = true; });
    document.getElementById('pdp-minus').addEventListener('click', function () { pdpQty = Math.max(1, pdpQty - 1); document.getElementById('pdp-qty').textContent = String(pdpQty); });
    document.getElementById('pdp-plus').addEventListener('click', function () { pdpQty += 1; document.getElementById('pdp-qty').textContent = String(pdpQty); });
    document.getElementById('pdp-add').addEventListener('click', async function () {
        const response = await fetch(@json(route('storefront.cart.add')), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken || '' },
            body: JSON.stringify({ product_id: Number(pdpProductId), quantity: pdpQty }),
        });
        const payload = await response.json();
        if (!response.ok) {
            alert(payload.reply || 'Não foi possível adicionar.');
            return;
        }
        pdp.classList.remove('is-open');
        pdp.hidden = true;
        cartDrawer.classList.add('is-open');
        await refreshCart();
    });
});
</script>
