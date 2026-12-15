<aside class="cart-drawer" id="cart-drawer" aria-labelledby="cart-title">
    <header class="cart-drawer__head">
        <h2 id="cart-title"><x-storefront-icon name="bag" /> Sua sacola</h2>
        <button type="button" id="cart-close" class="icon-btn" aria-label="Fechar sacola"><x-storefront-icon name="close" /></button>
    </header>
    <div class="cart-drawer__body" id="cart-items"><p class="cart-empty">Sua sacola está vazia.</p></div>
    <template id="cart-remove-template" data-remove-url="{{ route('storefront.cart.remove', ['productId' => '__product__'], absolute: false) }}">
        <button type="button" class="cart-line__remove" data-cart-remove><x-storefront-icon name="trash" /> Remover</button>
    </template>
    <div class="cart-foot" id="cart-foot" hidden>
        <form id="cart-coupon-form" class="cart-coupon">
            <label class="sr-only" for="cart-coupon-code">Cupom</label>
            <input id="cart-coupon-code" name="code" type="text" maxlength="40" placeholder="Cupom" autocomplete="off" />
            <button type="submit">Aplicar</button>
        </form>
        <p id="cart-coupon-msg" class="cart-coupon__msg" role="status"></p>
        <dl class="cart-totals">
            <div><dt>Subtotal</dt><dd id="cart-subtotal"></dd></div>
            <div id="cart-discount-row" hidden><dt id="cart-discount-label">Desconto</dt><dd id="cart-discount"></dd></div>
            <div class="cart-totals__total"><dt>Total dos itens</dt><dd id="cart-total"></dd></div>
        </dl>
        @if ($whatsappUrl)
            <section class="cart-whatsapp" aria-labelledby="cart-whatsapp-title">
                <h3 id="cart-whatsapp-title">Quer finalizar pelo WhatsApp?</h3>
                <p>Envie os itens da sua sacola. A gente combina o restante do pedido por lá.</p>
                <a class="btn cart-whatsapp__action" id="cart-whatsapp" data-whatsapp-url="{{ $whatsappUrl }}"
                    target="_blank" rel="noopener noreferrer">
                    <x-storefront-icon name="whatsapp" /> Enviar itens pelo WhatsApp
                </a>
            </section>
        @endif
        <button type="button" class="btn {{ $whatsappUrl ? 'btn--ghost' : 'btn--primary' }} cart-chat" id="cart-checkout">Continuar pelo chat</button>
    </div>
</aside>
<p class="cart-feedback" id="cart-feedback" role="status" aria-atomic="true"></p>

<dialog class="pdp" id="pdp" aria-labelledby="pdp-name">
    <div class="pdp__card">
        <form method="dialog" class="pdp__dismiss">
            <button type="submit" class="icon-btn" aria-label="Fechar detalhes" autofocus><x-storefront-icon name="close" /></button>
        </form>
        <div class="pdp__img" id="pdp-img" hidden></div>
        <div class="pdp__body">
            <p class="pdp__category" id="pdp-category" hidden></p>
            <h2 id="pdp-name"></h2>
            <div class="pdp__prices">
                <p class="price-old" id="pdp-price-old" hidden></p>
                <p class="price-now" id="pdp-price"></p>
            </div>
            <p class="pdp__description" id="pdp-description" hidden></p>
            <p class="pdp__availability" id="pdp-unavailable" hidden>Produto indisponível.</p>
            <div class="pdp__purchase" id="pdp-purchase">
                <div class="qty" role="group" aria-label="Quantidade">
                    <button type="button" id="pdp-minus" aria-label="Reduzir quantidade"><x-storefront-icon name="minus" /></button>
                    <output id="pdp-qty" aria-live="polite">1</output>
                    <button type="button" id="pdp-plus" aria-label="Aumentar quantidade"><x-storefront-icon name="plus" /></button>
                </div>
                <button type="button" class="btn btn--primary" id="pdp-add"><x-storefront-icon name="cart-add" /> Adicionar à sacola</button>
            </div>
            <p class="pdp__error" id="pdp-error" role="status"></p>
        </div>
    </div>
</dialog>

<button type="button" class="chat-fab" id="chatbot-toggle" aria-label="Abrir chat" aria-controls="chatbot-panel" aria-expanded="false"><x-storefront-icon name="chat" /></button>
<section class="chat-panel" id="chatbot-panel" aria-live="polite">
    <header class="chat-panel__head">
        <div>
            <p class="chat-panel__eyebrow">Assistente da loja</p>
            <p class="chat-panel__title">{{ $company['name'] }}</p>
        </div>
        <button type="button" class="chat-panel__close" id="chatbot-minimize" aria-label="Fechar chat"><x-storefront-icon name="close" /></button>
    </header>
    <div id="chatbot-messages" class="chat-panel__msgs">
        <div class="chatbot-bubble chatbot-bubble--bot">Olá! Diga o que precisa — posso montar o pedido e combinar retirada ou entrega.</div>
    </div>
    <div id="chatbot-loader" class="chat-loader">Consultando resposta...</div>
    <form id="chatbot-form" class="chat-panel__form">
        <label for="chatbot-input" class="sr-only">Mensagem</label>
        <input id="chatbot-input" type="text" maxlength="500" enterkeyhint="send" placeholder="Ex.: quero 2 arroz" />
        <button type="submit">Enviar</button>
    </form>
</section>
