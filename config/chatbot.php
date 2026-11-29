<?php

return [
    'log_channel' => env('CHATBOT_LOG_CHANNEL', 'stack'),

    'states' => [
        'idle' => [
            'description' => 'Aguardando nova intencao.',
        ],
        'awaiting_quantity' => [
            'description' => 'Aguardando quantidade para o produto selecionado.',
        ],
        'awaiting_fulfillment_mode' => [
            'description' => 'Aguardando confirmacao entre retirada ou entrega.',
        ],
        'awaiting_delivery_address' => [
            'description' => 'Aguardando endereco da entrega.',
        ],
        'awaiting_delivery_neighborhood' => [
            'description' => 'Aguardando bairro da entrega.',
        ],
        'awaiting_payment_method' => [
            'description' => 'Aguardando forma de pagamento.',
        ],
        'awaiting_confirmation' => [
            'description' => 'Aguardando confirmacao final do pedido.',
        ],
    ],

    'messages' => [
        'fallback.empty' => 'Me conta o que voce precisa e eu te ajudo: produto, promocao, entrega ou pedido.',
        'fallback.default' => 'Posso te ajudar com produtos, promocoes, entrega, pagamento e pedidos. O que voce quer agora?',
        'fallback.with_cart' => 'Posso continuar seu pedido. Diga "mostrar resumo" ou "finalizar pedido" quando quiser.',
        'fallback.start_order' => 'Vamos montar seu pedido! Me diga o nome do primeiro produto.',
        'fallback.out_of_scope' => 'Posso te ajudar normalmente, mas mantenha uma linguagem respeitosa para continuarmos.',

        'product.not_found' => 'Nao encontrei esse produto. Me manda um nome mais especifico que eu procuro pra voce.',
        'product.ask_name' => 'Perfeito, vamos montar seu pedido! Me diga o nome do produto que deseja adicionar.',
        'product.unavailable_now' => 'Esse produto nao esta mais disponivel. Me diga outro item para continuar.',

        'promotion.none' => 'No momento nao temos promocoes ativas, mas posso sugerir os produtos mais vendidos.',

        'delivery.unavailable' => 'No momento o delivery esta desativado. Podemos seguir com retirada no local.',
        'delivery.available' => 'Fazemos delivery sim! Raio maximo de {max_radius}, taxa base {base_fee} + {price_per_km} por km.',
        'delivery.ask_address' => 'Perfeito, entrega selecionada! Me informe o endereco completo para calcular taxa e prazo.',
        'delivery.ask_neighborhood' => 'Endereco recebido! Agora me diga o bairro.',
        'delivery.neighborhood_invalid' => 'Me informe um bairro valido.',
        'delivery.quote_ok' => 'Perfeito! Distancia estimada em {distance} km, taxa de entrega {fee} e prazo em torno de {eta} minutos. Agora me diga a forma de pagamento.',

        'payment.ask' => 'Qual forma de pagamento voce prefere? (pix, credito, debito ou dinheiro)',
        'payment.ask_retry' => 'Me confirme a forma de pagamento: pix, credito, debito, cartao ou dinheiro.',
        'payment.supported' => 'Aceitamos pix, credito, debito e dinheiro. Se quiser, ja posso fechar seu pedido.',

        'order.empty_cart' => 'Carrinho vazio. Adicione itens antes de confirmar o pedido.',
        'order.awaiting_mode' => 'Seu carrinho esta pronto! Esse pedido e para retirada ou entrega?',
        'order.pickup_selected' => 'Fechado, pedido para retirada! Agora me diga a forma de pagamento (pix, credito, debito ou dinheiro).',
        'order.awaiting_confirmation' => 'Se estiver tudo certo, responda SIM para confirmar.',
        'order.confirm_yes_or_no' => 'Responda com SIM para confirmar o pedido ou NAO para cancelar a confirmacao.',
        'order.cancel_confirmation' => 'Sem problema! Pedido nao confirmado. Seu carrinho continua salvo.',
        'order.confirmed' => 'Pedido confirmado com sucesso! Numero do pedido: {order_number}. Seu pedido ficou no total de {total}.',
        'order.delivery_eta' => 'Entrega estimada em {eta} minutos.',
    ],

    'ai_suggestions' => [
        'enabled' => env('CHATBOT_AI_SUGGESTIONS_ENABLED', false),
        'cooldown_seconds' => env('CHATBOT_AI_SUGGESTIONS_COOLDOWN', 1200),
    ],
];
