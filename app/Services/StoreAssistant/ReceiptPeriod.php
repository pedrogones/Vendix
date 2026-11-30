<?php

namespace App\Services\StoreAssistant;

use Carbon\CarbonImmutable;

enum ReceiptPeriod: string
{
    case Today = 'today';
    case Yesterday = 'yesterday';
    case LastSevenDays = 'last_seven_days';
    case LastThirtyDays = 'last_thirty_days';

    public static function fromQuestion(string $question): ?self
    {
        if (preg_match('/\b(?:entre|desde|ate|anterior|antes de|depois de|dias uteis)\b/', $question)) {
            return null;
        }

        $matches = [];
        foreach ([
            '\bhoje\b' => self::Today,
            '\bontem\b' => self::Yesterday,
            '\bultimos (?:7|sete) dias\b' => self::LastSevenDays,
            '\bultimos (?:30|trinta) dias\b' => self::LastThirtyDays,
        ] as $pattern => $period) {
            if (preg_match('/'.$pattern.'/', $question)) {
                $matches[] = $period;
            }
        }

        return count($matches) === 1 ? $matches[0] : null;
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    public function dates(CarbonImmutable $today): array
    {
        return match ($this) {
            self::Today => [$today, $today],
            self::Yesterday => [$today->subDay(), $today->subDay()],
            self::LastSevenDays => [$today->subDays(6), $today],
            self::LastThirtyDays => [$today->subDays(29), $today],
        };
    }
}
