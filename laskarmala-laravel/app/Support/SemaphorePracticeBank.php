<?php

namespace App\Support;

use InvalidArgumentException;

/** Pilihan latihan dirakit dari peta Semaphore resmi yang juga dipakai katalog. */
final class SemaphorePracticeBank
{
    /** @return list<string> */
    public static function symbols(string $mode): array
    {
        return match ($mode) {
            'alfabet' => SemaphoreAlphabet::letters(),
            'angka' => SemaphoreAlphabet::digits(),
            'campuran' => array_merge(SemaphoreAlphabet::letters(), SemaphoreAlphabet::digits()),
            default => throw new InvalidArgumentException('Cakupan latihan Semaphore tidak dikenal.'),
        };
    }

    /** @return list<string> */
    public static function options(string $symbol, string $mode): array
    {
        $symbols = self::symbols($mode);
        if (! in_array($symbol, $symbols, true)) {
            throw new InvalidArgumentException('Karakter tidak termasuk cakupan latihan.');
        }

        $alternatives = collect($symbols)->reject(fn (string $candidate): bool => $candidate === $symbol)->shuffle()->take(3)->all();
        $options = [...$alternatives, $symbol];
        shuffle($options);

        return $options;
    }
}
