<?php

namespace App\Services\StoreAssistant;

enum AssistantIntent: string
{
    case LowStock = 'low_stock';
    case ChatQueue = 'chat_queue';
    case CashStatus = 'cash_status';
    case Receipts = 'receipts';
    case CloseCashHelp = 'close_cash_help';
    case OpenCashHelp = 'open_cash_help';
    case StockHelp = 'stock_help';
    case OrdersHelp = 'orders_help';
    case SalesHelp = 'sales_help';
    case Clarify = 'clarify';
    case Unsupported = 'unsupported';
}
