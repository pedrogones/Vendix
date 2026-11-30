<?php

namespace App\Support;

use Filament\Forms\Components\TextInput;

final class BrMasks
{
    public static function digits(?string $value): string
    {
        return preg_replace('/\D+/', '', (string) $value) ?? '';
    }

    public static function cpf(TextInput $input): TextInput
    {
        return $input
            ->mask('999.999.999-99')
            ->placeholder('000.000.000-00')
            ->maxLength(14)
            ->formatStateUsing(fn (?string $state) => self::formatCpf($state))
            ->dehydrateStateUsing(fn (?string $state) => self::digits($state) ?: null);
    }

    public static function cnpj(TextInput $input): TextInput
    {
        return $input
            ->mask('99.999.999/9999-99')
            ->placeholder('00.000.000/0000-00')
            ->maxLength(18)
            ->formatStateUsing(fn (?string $state) => self::formatCnpj($state))
            ->dehydrateStateUsing(fn (?string $state) => self::digits($state) ?: null);
    }

    public static function phone(TextInput $input): TextInput
    {
        return $input
            ->tel()
            ->mask('(99) 99999-9999')
            ->placeholder('(00) 00000-0000')
            ->maxLength(16)
            ->formatStateUsing(fn (?string $state) => self::formatPhone($state))
            ->dehydrateStateUsing(fn (?string $state) => self::digits($state) ?: null);
    }

    public static function formatCpf(?string $value): ?string
    {
        $digits = self::digits($value);
        if (strlen($digits) !== 11) {
            return $value;
        }

        return substr($digits, 0, 3).'.'.substr($digits, 3, 3).'.'.substr($digits, 6, 3).'-'.substr($digits, 9, 2);
    }

    public static function formatCnpj(?string $value): ?string
    {
        $digits = self::digits($value);
        if (strlen($digits) !== 14) {
            return $value;
        }

        return substr($digits, 0, 2).'.'.substr($digits, 2, 3).'.'.substr($digits, 5, 3).'/'.substr($digits, 8, 4).'-'.substr($digits, 12, 2);
    }

    public static function formatPhone(?string $value): ?string
    {
        $digits = self::digits($value);
        if (strlen($digits) === 11) {
            return '('.substr($digits, 0, 2).') '.substr($digits, 2, 5).'-'.substr($digits, 7);
        }
        if (strlen($digits) === 10) {
            return '('.substr($digits, 0, 2).') '.substr($digits, 2, 4).'-'.substr($digits, 6);
        }

        return $value;
    }
}
