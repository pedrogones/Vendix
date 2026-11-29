<?php

namespace App\Services\Chatbot;

final class ChatbotState
{
    public const IDLE = 'idle';
    public const AWAITING_QUANTITY = 'awaiting_quantity';
    public const AWAITING_FULFILLMENT_MODE = 'awaiting_fulfillment_mode';
    public const AWAITING_DELIVERY_ADDRESS = 'awaiting_delivery_address';
    public const AWAITING_DELIVERY_NEIGHBORHOOD = 'awaiting_delivery_neighborhood';
    public const AWAITING_PAYMENT_METHOD = 'awaiting_payment_method';
    public const AWAITING_CONFIRMATION = 'awaiting_confirmation';

    /**
     * @return array<int,string>
     */
    public static function all(): array
    {
        return [
            self::IDLE,
            self::AWAITING_QUANTITY,
            self::AWAITING_FULFILLMENT_MODE,
            self::AWAITING_DELIVERY_ADDRESS,
            self::AWAITING_DELIVERY_NEIGHBORHOOD,
            self::AWAITING_PAYMENT_METHOD,
            self::AWAITING_CONFIRMATION,
        ];
    }

    public static function isValid(?string $step): bool
    {
        return is_string($step) && in_array($step, self::all(), true);
    }
}
