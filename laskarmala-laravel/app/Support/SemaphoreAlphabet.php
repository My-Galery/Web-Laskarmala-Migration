<?php

namespace App\Support;

/**
 * International flag semaphore alphabet, recorded as signaler's left/right arms.
 * Source mapping: Australian National Botanic Gardens, "Semaphore Flag Signalling
 * System" (https://www.anbg.gov.au/flags/semaphore.html). The Scouts BSA 2025
 * handbook confirms the clock-face directions and across-body positions
 * (https://filestore.scouting.org/filestore/Merit_Badge_ReqandRes/Pamphlets/Signs%20Signals%20Codes_2025.pdf).
 *
 * In the front-facing illustration, the signaler's left arm is on screen-right.
 * "Across" reverses the horizontal component so that the arm crosses the torso.
 */
final class SemaphoreAlphabet
{
    /** @var array<string, string> Semaphore numeral sign followed by A-I and K. */
    public const DIGIT_LETTERS = [
        '0' => 'K', '1' => 'A', '2' => 'B', '3' => 'C', '4' => 'D',
        '5' => 'E', '6' => 'F', '7' => 'G', '8' => 'H', '9' => 'I',
    ];

    /** @var array<string, array{left: string, right: string}> */
    public const SIGNAL_POSITIONS = [
        'NUM' => ['left' => 'high', 'right' => 'up'],
        'ALPHA' => ['left' => 'out', 'right' => 'up'],
        'ANNUL' => ['left' => 'low', 'right' => 'high'],
    ];

    /** @var array<string, array{left: string, right: string}> */
    public const POSITIONS = [
        'A' => ['left' => 'down', 'right' => 'low'],
        'B' => ['left' => 'down', 'right' => 'out'],
        'C' => ['left' => 'down', 'right' => 'high'],
        'D' => ['left' => 'down', 'right' => 'up'],
        'E' => ['left' => 'high', 'right' => 'down'],
        'F' => ['left' => 'out', 'right' => 'down'],
        'G' => ['left' => 'low', 'right' => 'down'],
        'H' => ['left' => 'across_low', 'right' => 'out'],
        'I' => ['left' => 'across_low', 'right' => 'up'],
        'J' => ['left' => 'out', 'right' => 'up'],
        'K' => ['left' => 'up', 'right' => 'low'],
        'L' => ['left' => 'high', 'right' => 'low'],
        'M' => ['left' => 'out', 'right' => 'low'],
        'N' => ['left' => 'low', 'right' => 'low'],
        'O' => ['left' => 'across_high', 'right' => 'out'],
        'P' => ['left' => 'up', 'right' => 'out'],
        'Q' => ['left' => 'high', 'right' => 'out'],
        'R' => ['left' => 'out', 'right' => 'out'],
        'S' => ['left' => 'low', 'right' => 'out'],
        'T' => ['left' => 'up', 'right' => 'high'],
        'U' => ['left' => 'high', 'right' => 'high'],
        'V' => ['left' => 'low', 'right' => 'up'],
        'W' => ['left' => 'out', 'right' => 'across_high'],
        'X' => ['left' => 'low', 'right' => 'across_high'],
        'Y' => ['left' => 'out', 'right' => 'high'],
        'Z' => ['left' => 'out', 'right' => 'across_low'],
    ];

    /**
     * Canonical positions in the signaller's frame: up/down are vertical,
     * out is horizontal away from the torso, high/low are 45-degree diagonals.
     * Across positions mirror the horizontal component across the torso.
     *
     * @return array{left: array{x: float, y: float}, right: array{x: float, y: float}}|null
     */
    public static function pose(string $letter): ?array
    {
        $symbol = strtoupper(trim($letter));
        $positions = self::POSITIONS[$symbol] ?? null;

        if ($positions === null && isset(self::DIGIT_LETTERS[$symbol])) {
            $positions = self::POSITIONS[self::DIGIT_LETTERS[$symbol]];
        }

        if ($positions === null) {
            $positions = self::SIGNAL_POSITIONS[$symbol] ?? null;
        }

        if ($positions === null) {
            return null;
        }

        return [
            'left' => self::vector($positions['left'], 1),
            'right' => self::vector($positions['right'], -1),
        ];
    }

    /** @return list<string> */
    public static function letters(): array
    {
        return array_keys(self::POSITIONS);
    }

    /** @return list<string> */
    public static function digits(): array
    {
        return array_map('strval', array_keys(self::DIGIT_LETTERS));
    }

    /** @return list<string> */
    public static function symbols(string $group): array
    {
        return $group === 'angka' ? self::digits() : self::letters();
    }

    /** @return array{symbol: string, title: string, kind: string, pose: array{left: array{x: float, y: float}, right: array{x: float, y: float}}, explanation: string, equivalent?: string}|null */
    public static function catalogEntry(string $symbol): ?array
    {
        $symbol = strtoupper(trim($symbol));

        if (isset(self::POSITIONS[$symbol])) {
            return [
                'symbol' => $symbol,
                'title' => 'Huruf '.$symbol,
                'kind' => 'huruf',
                'pose' => self::pose($symbol),
                'explanation' => 'Kenali pasangan posisi kedua bendera pada tubuh pemberi isyarat.',
            ];
        }

        if (isset(self::DIGIT_LETTERS[$symbol])) {
            $letter = self::DIGIT_LETTERS[$symbol];

            return [
                'symbol' => $symbol,
                'title' => 'Angka '.$symbol,
                'kind' => 'angka',
                'pose' => self::pose($letter),
                'equivalent' => $letter,
                'explanation' => 'Kirim tanda angka terlebih dahulu. Angka '.$symbol.' memakai posisi huruf '.$letter.'.',
            ];
        }

        if (isset(self::SIGNAL_POSITIONS[$symbol])) {
            [$title, $explanation] = match ($symbol) {
                'NUM' => ['Tanda angka', 'Kirim sebelum rangkaian posisi A–I atau K yang dibaca sebagai angka.'],
                'ALPHA' => ['Tanda kembali ke huruf', 'Posisinya sama dengan J dan menandai kembali ke mode huruf.'],
                default => ['Tanda annul', 'Tanda untuk membatalkan sinyal sebelumnya.'],
            };

            return [
                'symbol' => $symbol,
                'title' => $title,
                'kind' => 'tanda',
                'pose' => self::pose($symbol),
                'explanation' => $explanation,
            ];
        }

        return null;
    }

    public static function letterFromContentKey(string $contentKey): ?string
    {
        if (! preg_match('/^(?:huruf-)?([a-z])$/i', trim($contentKey), $matches)) {
            return null;
        }

        $letter = strtoupper($matches[1]);

        return isset(self::POSITIONS[$letter]) ? $letter : null;
    }

    /** @return array{x: float, y: float} */
    private static function vector(string $position, int $side): array
    {
        $diagonal = sqrt(0.5);
        $vectors = [
            'up' => [0.0, -1.0],
            'high' => [$diagonal, -$diagonal],
            'out' => [1.0, 0.0],
            'low' => [$diagonal, $diagonal],
            'down' => [0.0, 1.0],
            'across_high' => [-$diagonal, -$diagonal],
            'across_low' => [-$diagonal, $diagonal],
        ];
        [$x, $y] = $vectors[$position];

        if ($position !== 'up' && $position !== 'down') {
            $x *= $side;
        }

        return ['x' => round($x, 6), 'y' => round($y, 6)];
    }
}
