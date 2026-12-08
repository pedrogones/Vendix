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
        const carousel = bannerControls.closest('section');
        const track = document.getElementById('banners-track');
        const position = document.getElementById('banners-position');
        const rotation = document.getElementById('banners-rotation');
        const pauseIcon = rotation.querySelector('[data-banner-pause]');
        const playIcon = rotation.querySelector('[data-banner-play]');
        const pointerHover = window.matchMedia('(hover: hover)');
        const slideCount = track.children.length;
        const currentSlide = () => Math.min(slideCount - 1, Math.round(track.scrollLeft / track.clientWidth));
        let autoAdvance = !motion.matches;
        let inView = false;
        let timer;

        function stepBanner(direction) {
            const current = currentSlide();
            const next = (current + direction + slideCount) % slideCount;
            const wraps = Math.abs(next - current) > 1;
            track.scrollTo({ left: next * track.clientWidth, behavior: wraps ? 'instant' : scrollBehavior() });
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
        track.addEventListener('scroll', function () {
            const label = (currentSlide() + 1) + ' / ' + slideCount;
            if (position.textContent !== label) position.textContent = label;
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

    const panel = document.getElementById('chatbot-panel');
    const form = document.getElementById('chatbot-form');
    const input = document.getElementById('chatbot-input');
    const messages = document.getElementById('chatbot-messages');
    const loader = document.getElementById('chatbot-loader');
    const chatToggle = document.getElementById('chatbot-toggle');
    const chatClose = document.getElementById('chatbot-minimize');
    const mobileChat = window.matchMedia('(max-width: 760px), (hover: none) and (pointer: coarse)');
    const visualViewport = window.visualViewport;
    let chatIsOpen = false;
    let chatViewportFrame = null;

    function updateChatViewport() {
        if (!chatIsOpen || !mobileChat.matches) return;

        const layoutHeight = document.documentElement.clientHeight;
        const visibleHeight = visualViewport?.height ?? layoutHeight;
        const viewportLoss = Math.max(0, layoutHeight - visibleHeight);
        const overlay = Math.max(0, viewportLoss - (visualViewport?.offsetTop ?? 0));
        const atLatestMessage = messages.scrollHeight - messages.clientHeight - messages.scrollTop < 32;

        panel.style.setProperty('--chat-viewport-height', visibleHeight + 'px');
        panel.style.setProperty('--chat-viewport-bottom', overlay + 'px');
        panel.style.setProperty('--chat-viewport-loss', viewportLoss + 'px');
        panel.classList.toggle('is-composing', !visualViewport && document.activeElement === input);
        if (atLatestMessage) messages.scrollTop = messages.scrollHeight;
    }

    function scheduleChatViewportUpdate() {
        if (chatViewportFrame !== null) return;
        chatViewportFrame = requestAnimationFrame(function () {
            chatViewportFrame = null;
            updateChatViewport();
        });
    }

    const toggleChat = function (openState, prefill) {
        chatIsOpen = openState;
        panel.classList.toggle('is-open', chatIsOpen);
        chatToggle.setAttribute('aria-expanded', String(chatIsOpen));
        if (chatIsOpen) {
            if (prefill) input.value = prefill;
            (mobileChat.matches ? chatClose : input).focus({ preventScroll: true });
            updateChatViewport();
        } else {
            input.blur();
            chatToggle.focus({ preventScroll: true });
        }
    };
    window.addEventListener('resize', scheduleChatViewportUpdate);
    visualViewport?.addEventListener('resize', scheduleChatViewportUpdate);
    visualViewport?.addEventListener('scroll', scheduleChatViewportUpdate);
    input.addEventListener('focus', updateChatViewport);
    input.addEventListener('blur', scheduleChatViewportUpdate);
    function bindOpen(id) {
        const el = document.getElementById(id);
        if (el) el.addEventListener('click', function (event) {
            if (el.tagName === 'A') event.preventDefault();
            toggleChat(true);
        });
    }
    bindOpen('chatbot-toggle'); bindOpen('hero-chat'); bindOpen('path-chat'); bindOpen('footer-chat');
    chatClose.addEventListener('click', function () { toggleChat(false); });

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
    const cartToggle = document.getElementById('topbar-cart');
    const cartClose = document.getElementById('cart-close');
    const cartItems = document.getElementById('cart-items');
    const cartRemoveTemplate = document.getElementById('cart-remove-template');
    const cartCount = document.getElementById('cart-count');
    const cartFoot = document.getElementById('cart-foot');
    const cartSubtotal = document.getElementById('cart-subtotal');
    const cartTotal = document.getElementById('cart-total');
    const cartDiscountRow = document.getElementById('cart-discount-row');
    const cartDiscountLabel = document.getElementById('cart-discount-label');
    const cartDiscount = document.getElementById('cart-discount');
    const cartWhatsApp = document.getElementById('cart-whatsapp');
    const feedback = document.getElementById('cart-feedback');
    const brl = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
    const money = value => brl.format(Number(value));
    let cartQueue = Promise.resolve();
    let pendingCartWrites = 0;
    let feedbackTimer;

    function showCartFeedback(message) {
        window.clearTimeout(feedbackTimer);
        feedback.textContent = message;
        feedbackTimer = window.setTimeout(function () { feedback.textContent = ''; }, 3500);
    }

    function whatsappOrderUrl(payload) {
        const lines = [
            'Olá! Quero fazer um pedido com estes itens da minha sacola:',
            '',
            ...payload.items.map(item => item.quantity + '× ' + item.name + ' — ' + money(item.line_total)),
            '',
            'Subtotal: ' + money(payload.subtotal),
        ];
        if (payload.coupon && Number(payload.discount) > 0) {
            lines.push('Cupom ' + payload.coupon.code + ': −' + money(payload.discount));
        }
        lines.push('Total dos itens: ' + money(payload.total), '', 'Podemos confirmar o pedido e combinar a retirada ou entrega?');
        const url = new URL(cartWhatsApp.dataset.whatsappUrl);
        url.searchParams.set('text', lines.join('\n'));
        return url.toString();
    }

    function renderCart(payload) {
        const hasItems = payload.items.length > 0;
        const totalItems = Number(payload.total_items);
        cartCount.textContent = String(totalItems);
        cartToggle.setAttribute('aria-label', totalItems ? 'Abrir sacola, ' + totalItems + (totalItems === 1 ? ' item' : ' itens') : 'Abrir sacola');
        cartFoot.hidden = !hasItems;
        if (!hasItems) {
            const empty = document.createElement('p');
            empty.className = 'cart-empty';
            empty.textContent = 'Sua sacola está vazia.';
            cartItems.replaceChildren(empty);
            cartWhatsApp?.removeAttribute('href');
            return;
        }

        cartItems.replaceChildren(...payload.items.map(function (item) {
            const row = document.createElement('div');
            row.className = 'cart-line';
            const name = document.createElement('strong');
            name.textContent = item.quantity + '× ' + item.name;
            const total = document.createElement('span');
            total.textContent = money(item.line_total);
            const unit = document.createElement('small');
            unit.textContent = money(item.unit_price) + ' por unidade';
            const remove = cartRemoveTemplate.content.firstElementChild.cloneNode(true);
            remove.dataset.productId = item.product_id;
            remove.setAttribute('aria-label', 'Remover ' + item.name + ' da sacola');
            row.append(name, total, unit, remove);
            return row;
        }));

        cartSubtotal.textContent = money(payload.subtotal);
        cartTotal.textContent = money(payload.total);
        cartDiscountRow.hidden = !payload.coupon || Number(payload.discount) <= 0;
        if (!cartDiscountRow.hidden) {
            cartDiscountLabel.textContent = 'Cupom ' + payload.coupon.code;
            cartDiscount.textContent = '−' + money(payload.discount);
        }
        if (cartWhatsApp) cartWhatsApp.href = whatsappOrderUrl(payload);
    }

    function requestCart(url, { method = 'GET', data, failureMessage = 'Não foi possível atualizar a sacola. Tente novamente.' } = {}) {
        const changesCart = method !== 'GET';
        if (changesCart) pendingCartWrites += 1;
        const operation = cartQueue.then(async function () {
            const headers = { 'Accept': 'application/json' };
            const options = { method, headers };
            if (changesCart) headers['X-CSRF-TOKEN'] = csrfToken || '';
            if (data) {
                headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(data);
            }

            let response, payload;
            try {
                response = await fetch(url, options);
                payload = await response.json();
            } catch {
                throw new Error(failureMessage);
            }

            if (Array.isArray(payload?.items)) renderCart(payload);
            if (!response.ok || !Array.isArray(payload?.items)) {
                throw new Error(payload?.reply || failureMessage);
            }
            return payload;
        }).finally(function () {
            if (changesCart) pendingCartWrites -= 1;
        });
        cartQueue = operation.catch(() => {});
        return operation;
    }

    function refreshCart() {
        return requestCart(@json(route('storefront.cart.show'))).catch(error => showCartFeedback(error.message));
    }

    function addToCart(product, quantity) {
        return requestCart(@json(route('storefront.cart.add')), {
            method: 'POST',
            data: { product_id: Number(product.dataset.productId), quantity },
            failureMessage: 'Não foi possível adicionar o produto. Tente novamente.',
        });
    }

    function openCart() {
        window.clearTimeout(feedbackTimer);
        feedback.textContent = '';
        cartDrawer.classList.add('is-open');
        cartToggle.setAttribute('aria-expanded', 'true');
        cartClose.focus();
        refreshCart();
    }

    function closeCart() {
        cartDrawer.classList.remove('is-open');
        cartToggle.setAttribute('aria-expanded', 'false');
        cartToggle.focus();
    }

    cartToggle.addEventListener('click', openCart);
    cartClose.addEventListener('click', closeCart);
    document.getElementById('cart-checkout').addEventListener('click', function () {
        closeCart();
        toggleChat(true, 'finalizar pedido');
    });
    cartWhatsApp?.addEventListener('click', function (event) {
        if (pendingCartWrites === 0) return;
        event.preventDefault();
        showCartFeedback('Aguarde a sacola atualizar antes de continuar.');
    });

    const couponForm = document.getElementById('cart-coupon-form');
    const couponMessage = document.getElementById('cart-coupon-msg');
    cartItems.addEventListener('click', async function (event) {
        const button = event.target.closest('[data-cart-remove]');
        if (!button || button.disabled) return;

        const index = Array.from(cartItems.querySelectorAll('[data-cart-remove]')).indexOf(button);
        const hadFocus = document.activeElement === button;
        button.disabled = true;
        try {
            await requestCart(cartRemoveTemplate.dataset.removeUrl.replace('__product__', button.dataset.productId), {
                method: 'DELETE',
                failureMessage: 'Não foi possível remover o item. Tente novamente.',
            });
            couponMessage.textContent = '';
            showCartFeedback('Item removido da sacola.');
        } catch (error) {
            showCartFeedback(error.message);
        } finally {
            button.disabled = false;
            if (hadFocus && cartDrawer.classList.contains('is-open') && document.activeElement === document.body) {
                const remaining = cartItems.querySelectorAll('[data-cart-remove]');
                (remaining[Math.min(index, remaining.length - 1)] ?? cartClose).focus({ preventScroll: true });
            }
        }
    });
    couponForm.addEventListener('submit', async function (event) {
        event.preventDefault();
        const code = document.getElementById('cart-coupon-code').value.trim();
        if (!code) return;
        const button = couponForm.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
            await requestCart(@json(route('storefront.cart.coupon')), {
                method: 'POST', data: { code }, failureMessage: 'Não foi possível aplicar o cupom.',
            });
            couponMessage.textContent = 'Cupom aplicado.';
        } catch (error) {
            couponMessage.textContent = error.message;
        } finally {
            button.disabled = false;
        }
    });

    document.querySelectorAll('[data-cart-quick-add]').forEach(function (button) {
        button.addEventListener('click', async function () {
            const product = button.closest('[data-product-id]');
            button.disabled = true;
            try {
                await addToCart(product, 1);
                if (!cartDrawer.classList.contains('is-open')) {
                    showCartFeedback(product.dataset.productName + ' adicionado à sacola.');
                }
            } catch (error) {
                showCartFeedback(error.message);
            } finally {
                button.disabled = false;
            }
        });
    });

    const pdp = document.getElementById('pdp');
    const pdpName = document.getElementById('pdp-name');
    const pdpPrice = document.getElementById('pdp-price');
    const pdpOldPrice = document.getElementById('pdp-price-old');
    const pdpImage = document.getElementById('pdp-img');
    const pdpCategory = document.getElementById('pdp-category');
    const pdpDescription = document.getElementById('pdp-description');
    const pdpPurchase = document.getElementById('pdp-purchase');
    const pdpUnavailable = document.getElementById('pdp-unavailable');
    const pdpOutput = document.getElementById('pdp-qty');
    const pdpMinus = document.getElementById('pdp-minus');
    const pdpPlus = document.getElementById('pdp-plus');
    const pdpAdd = document.getElementById('pdp-add');
    const pdpError = document.getElementById('pdp-error');
    let selectedProduct;
    let pdpQty = 1;
    let pdpAdding = false;

    function showProductText(element, value) {
        const text = (value || '').trim();
        element.textContent = text;
        element.hidden = !text;
    }

    function changePdpQuantity(quantity) {
        pdpQty = Math.min(99, Math.max(1, quantity));
        pdpOutput.value = String(pdpQty);
        pdpMinus.disabled = pdpQty <= 1;
        pdpPlus.disabled = pdpQty >= 99;
    }

    function openPdp(product) {
        selectedProduct = product;
        pdpName.textContent = product.dataset.productName;
        pdpPrice.textContent = money(product.dataset.productPrice);
        showProductText(pdpOldPrice, product.dataset.productOriginalPrice ? money(product.dataset.productOriginalPrice) : '');
        showProductText(pdpCategory, product.dataset.productCategory);
        showProductText(pdpDescription, product.dataset.productDescription);
        pdpError.textContent = '';
        const isAvailable = product.dataset.productAvailable === 'true';
        pdpPurchase.hidden = !isAvailable;
        pdpUnavailable.hidden = isAvailable;
        changePdpQuantity(1);

        pdpImage.replaceChildren();
        pdpImage.hidden = !product.dataset.productImage;
        if (!pdpImage.hidden) {
            const image = document.createElement('img');
            image.src = product.dataset.productImage;
            image.alt = '';
            pdpImage.append(image);
        }
        pdp.showModal();
        if (csrfToken) {
            const url = @json(route('storefront.products.views', ['productId' => 'PRODUCT_ID']));
            fetch(url.replace('PRODUCT_ID', product.dataset.productId), {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken },
                keepalive: true,
            }).catch(() => {});
        }
    }

    document.querySelectorAll('[data-product-details]').forEach(function (button) {
        button.addEventListener('click', function () { openPdp(button.closest('[data-product-id]')); });
    });
    pdp.addEventListener('click', function (event) { if (event.target === pdp) pdp.close(); });
    pdpMinus.addEventListener('click', function () { changePdpQuantity(pdpQty - 1); });
    pdpPlus.addEventListener('click', function () { changePdpQuantity(pdpQty + 1); });
    pdpAdd.addEventListener('click', async function () {
        if (pdpAdding) return;
        pdpAdding = true;
        pdpAdd.disabled = true;
        pdpError.textContent = '';
        const product = selectedProduct;
        try {
            await addToCart(product, pdpQty);
            if (pdp.open && selectedProduct === product) {
                pdp.close();
                openCart();
            } else {
                showCartFeedback(product.dataset.productName + ' adicionado à sacola.');
            }
        } catch (error) {
            if (pdp.open && selectedProduct === product) {
                pdpError.textContent = error.message;
            } else {
                showCartFeedback(error.message);
            }
        } finally {
            pdpAdding = false;
            pdpAdd.disabled = false;
        }
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !pdp.open && cartDrawer.classList.contains('is-open')) closeCart();
    });
    refreshCart();
});
</script>
