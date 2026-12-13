<?php

namespace App\Services;

final class BeritaContent
{
    /** @return list<array{type:string,text?:string,items?:list<string>}> */
    public function parseBody(string $body): array
    {
        $blocks = [];

        foreach (preg_split('/\n{2,}/u', str_replace("\r", '', $body)) ?: [] as $chunk) {
            $text = trim($chunk);

            if ($text === '') {
                continue;
            }

            if (str_starts_with($text, '## ')) {
                $blocks[] = ['type' => 'h2', 'text' => trim(substr($text, 3))];

                continue;
            }

            $lines = preg_split('/\n/u', $text) ?: [];
            $isList = count($lines) > 0;

            foreach ($lines as $line) {
                if (! str_starts_with(trim($line), '- ')) {
                    $isList = false;

                    break;
                }
            }

            if ($isList) {
                $items = array_values(array_filter(array_map(
                    static fn (string $line): string => trim(substr(trim($line), 2)),
                    $lines,
                ), static fn (string $item): bool => $item !== ''));

                if ($items !== []) {
                    $blocks[] = ['type' => 'ul', 'items' => $items];
                }

                continue;
            }

            $blocks[] = ['type' => 'p', 'text' => preg_replace('/\n/u', ' ', $text) ?? $text];
        }

        return $blocks;
    }

    /** @param list<array<string, mixed>> $blocks */
    public function blocksToText(array $blocks): string
    {
        return implode("\n\n", array_map(static function (array $block): string {
            return match ($block['type'] ?? null) {
                'h2' => '## '.($block['text'] ?? ''),
                'ul' => implode("\n", array_map(static fn (string $item): string => '- '.$item, $block['items'] ?? [])),
                'p' => (string) ($block['text'] ?? ''),
                default => '',
            };
        }, $blocks));
    }

    /** @param list<array<string, mixed>> $blocks */
    public function plainText(array $blocks): string
    {
        return implode(' ', array_map(static fn (array $block): string => ($block['type'] ?? null) === 'ul'
            ? implode(' ', $block['items'] ?? [])
            : (string) ($block['text'] ?? ''), $blocks));
    }

    /** @return list<string> */
    public function parseTags(?string $tags): array
    {
        $items = array_values(array_filter(array_map(
            static fn (string $tag): string => mb_strtolower(trim($tag)),
            explode(',', (string) $tags),
        ), static fn (string $tag): bool => $tag !== ''));

        return array_slice($items, 0, 12);
    }
}
