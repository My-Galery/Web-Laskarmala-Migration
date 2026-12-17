<?php

namespace App\Services;

final class ContentQualityChecker
{
    private const STOP_WORDS = 'yang dan di ke dari untuk dengan pada adalah itu ini atau akan juga dalam tidak ada sebagai oleh karena saya kita kami dapat bisa lebih sudah telah para secara serta antara hingga setiap agar saat jika maka dalam bagi sehingga mereka kamu anda mereka dapat satu dua tiga sebuah seperti tetapi namun masih hanya sangat banyak semua bahwa lalu setelah sebelum ketika sambil';

    private const ABBREVIATIONS = ['dll', 'dsb', 'dst', 'dkk', 'mis', 'no', 'hlm', 'sdr', 'tgl', 'dr', 'yth', 'ybs'];

    private const SPAM_TERMS = ['slot gacor', 'slot online', 'judi online', 'situs judi', 'togel', 'kasino', 'casino', 'pinjol', 'pinjaman online', 'viagra', 'obat kuat', 'bokep'];

    private const MAX_LINKS = 3;

    private const MAX_TITLE_LENGTH = 65;

    private const MIRROR_THRESHOLD = 0.7;

    /** @var list<array{0:string,1:string}>|null */
    private ?array $dictionary = null;

    /**
     * @param list<string> $tags
     * @param list<array{id:int|string,title:string,text:string}> $others
     * @return array{blockers:list<array<string,string>>,warnings:list<array<string,string>>}
     */
    public function check(string $title, string $excerpt, string $body, array $tags = [], array $others = [], string $kind = 'berita'): array
    {
        $blockers = [];
        $warnings = [];
        $bodyPlain = $this->plain($body);
        $words = $this->words($bodyPlain);
        $wordCount = count($kind === 'hack' ? $this->words($excerpt.' '.$body) : $words);
        $minimumWords = $kind === 'hack' ? 40 : 100;

        if ($wordCount < $minimumWords) {
            $blockers[] = $this->issue('Kualitas', "Isi terlalu pendek ({$wordCount} kata, minimal {$minimumWords}).", '', 'Tambahkan penjelasan agar bermanfaat bagi pembaca. Google menilai konten yang terlalu tipis sebagai berkualitas rendah.');
        }

        $counts = [];

        foreach ($words as $word) {
            if (mb_strlen($word) >= 4 && ! in_array($word, explode(' ', self::STOP_WORDS), true)) {
                $counts[$word] = ($counts[$word] ?? 0) + 1;
            }
        }

        arsort($counts);
        $topWord = (string) (array_key_first($counts) ?? '');
        $topCount = $counts[$topWord] ?? 0;

        if ($wordCount > 0 && $topCount >= 7 && ($topCount / $wordCount) > 0.07) {
            $blockers[] = $this->issue('Kualitas', "Kata “{$topWord}” diulang {$topCount}× (".round(($topCount / $wordCount) * 100)."% isi), terkesan menjejali kata kunci.", '', 'Variasikan kata atau gunakan sinonim.');
        }

        if (count($tags) !== count(array_unique($tags))) {
            $blockers[] = $this->issue('Kualitas', 'Kata kunci/tag terlalu banyak atau ada yang kembar.', '', 'Gunakan maksimal beberapa kata kunci yang relevan.');
        } elseif ($kind === 'hack' && count($tags) > 12) {
            $blockers[] = $this->issue('Kualitas', 'Kata kunci/tag terlalu banyak atau ada yang kembar.', '', 'Gunakan maksimal beberapa kata kunci yang relevan.');
        } elseif (count($tags) > 8) {
            $warnings[] = $this->issue('Kualitas', 'Kata kunci/tag sebaiknya tidak lebih dari 8.');
        }

        $letters = preg_replace('/[^\p{L}]/u', '', $title) ?? '';
        $upper = preg_replace('/[^\p{Lu}]/u', '', $letters) ?? '';

        if (mb_strlen($letters) >= 8 && mb_strlen($upper) / mb_strlen($letters) > 0.7) {
            $blockers[] = $this->issue('Kualitas', 'Judul ditulis dengan huruf kapital semua.', $title, 'Gunakan huruf kapital hanya di awal kata penting.');
        }

        if (preg_match('/wajib baca|heboh|gempar|bikin (?:kaget|geger|syok)|shocking|tidak akan percaya|nomor \d+ bikin|ternyata ini|viral/iu', $title)) {
            $blockers[] = $this->issue('Kualitas', 'Judul bernada menjebak (clickbait).', $title, 'Tulis judul yang menggambarkan isi secara jujur.');
        }

        if (preg_match('/[!?]{2,}/u', $title) || substr_count($title, '!') > 1) {
            $blockers[] = $this->issue('Kualitas', 'Judul memuat tanda seru atau tanya berulang.', $title);
        }

        if (mb_strlen($title) > self::MAX_TITLE_LENGTH) {
            $warnings[] = $this->issue('Kualitas', 'Judul '.mb_strlen($title).' karakter; Google biasanya memotong setelah sekitar 65.', '', 'Persingkat judul.');
        }

        if (mb_strlen($excerpt) < 70 || mb_strlen($excerpt) > 160) {
            $warnings[] = $this->issue('Kualitas', 'Ringkasan '.mb_strlen($excerpt).' karakter. Panjang ideal untuk deskripsi di Google sekitar 70–160.');
        }

        $all = mb_strtolower($title.' '.$excerpt.' '.$body);

        foreach (self::SPAM_TERMS as $term) {
            if (str_contains($all, $term)) {
                $blockers[] = $this->issue('Kualitas', "Memuat istilah yang lazim dipakai spam: “{$term}”.", '', 'Hapus kata tersebut.');
            }
        }

        preg_match_all('/https?:\/\/\S+|www\.\S+/iu', $all, $links);

        if (count($links[0]) > self::MAX_LINKS) {
            $blockers[] = $this->issue('Kualitas', 'Terlalu banyak tautan ('.count($links[0]).', maksimal 3).', '', 'Tautan berlebih dinilai sebagai spam.');
        }

        if (preg_match('/<\s*(?:script|iframe|a\s|img|style)|javascript:|onerror\s*=/iu', $title.' '.$excerpt.' '.$body)) {
            $blockers[] = $this->issue('Kualitas', 'Memuat kode HTML atau skrip.', '', 'Tulis teks biasa saja.');
        }

        $normalizedTitle = $this->normalize($title);
        $normalizedBody = $this->normalize($body);
        $bodyShingles = $this->shingles($body);

        foreach ($others as $other) {
            if ($this->normalize($other['title']) === $normalizedTitle) {
                $blockers[] = $this->issue('Kualitas', 'Judul sama persis dengan “'.$other['title'].'”.', '', 'Gunakan judul yang berbeda.');
                break;
            }

            $otherText = $other['text'];

            if ($this->normalize($otherText) === $normalizedBody
                || $this->jaccard($bodyShingles, $this->shingles($otherText)) >= self::MIRROR_THRESHOLD) {
                $blockers[] = $this->issue('Kualitas', 'Isi sangat mirip dengan “'.$other['title'].'”.', '', 'Konten ganda merugikan peringkat. Ubah atau gabungkan dengan yang sudah ada.');
                break;
            }
        }

        if ($wordCount > 300 && ! preg_match('/^##\s/mu', $body)) {
            $warnings[] = $this->issue('Kualitas', 'Tulisan panjang tanpa subjudul.', '', 'Tambahkan subjudul dengan awalan “## ” agar mudah dipindai.');
        }

        foreach (preg_split('/\n{2,}/u', $this->plain($body)) ?: [] as $paragraph) {
            if (count($this->words($paragraph)) > 150) {
                $warnings[] = $this->issue('Kualitas', 'Ada paragraf lebih dari 150 kata.', '', 'Pecah menjadi paragraf lebih pendek.');
                break;
            }
        }

        foreach ([['judul', $title], ['ringkasan', $excerpt], ['isi', $body]] as [$label, $text]) {
            $warnings = [...$warnings, ...$this->languageWarnings($label, $text)];
        }

        return ['blockers' => $blockers, 'warnings' => $warnings];
    }

    /** @return list<array<string,string>> */
    private function languageWarnings(string $label, string $raw): array
    {
        $text = $this->plain($raw);
        $issues = [];
        $add = function (string $message, string $quote = '', string $suggestion = '') use (&$issues, $label): void {
            $issues[] = $this->issue('Bahasa', "{$message} ({$label})", $quote, $suggestion);
        };

        foreach ($this->dictionary() as [$wrong, $right]) {
            $pattern = '/(?<!\p{L})'.preg_quote($wrong, '/').'(?!\p{L})/iu';

            if (! preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE)) {
                continue;
            }

            $index = $matches[0][0][1];
            $matchCount = count($matches[0]);
            $suggestion = $right !== '' ? "Gunakan “{$right}”." : 'Hapus pada tulisan formal.';
            $add('Kata “'.$matches[0][0][0].'” belum baku'.($matchCount > 1 ? ", muncul {$matchCount}×" : '').'.', $this->snippet($text, $index), $suggestion);
        }

        if (preg_match_all('/(?<!\p{L})(\p{L}{2,})[ \t]+\1(?![\p{L}])/iu', $text, $repeats, PREG_OFFSET_CAPTURE)) {
            foreach ($repeats[0] as $index => $repeat) {
                $word = $repeats[1][$index][0];
                $add("Kata “{$word}” terulang berurutan.", $this->snippet($text, $repeat[1]), 'Hapus salah satunya, atau tulis kata ulang dengan tanda hubung (contoh: anak-anak).');
            }
        }

        if (preg_match('/([!?])\1+|\.{4,}/u', $text, $match, PREG_OFFSET_CAPTURE)) {
            $add('Tanda baca berulang.', $this->snippet($text, $match[0][1]), 'Cukup satu tanda baca.');
        }

        if (preg_match('/\s[,;:!?]|\s\.(?!\d)/u', $text, $match, PREG_OFFSET_CAPTURE)) {
            $add('Ada spasi sebelum tanda baca.', $this->snippet($text, $match[0][1]), 'Rapatkan tanda baca dengan kata di depannya.');
        }

        if (preg_match('/(?<=\p{L})\s+nya(?![\p{L}])/iu', $text, $match, PREG_OFFSET_CAPTURE)) {
            $add('Akhiran “-nya” ditulis terpisah.', $this->snippet($text, $match[0][1]), 'Gabungkan dengan kata di depannya (contoh: lokasinya).');
        }

        if (preg_match('/\p{L},\p{L}/u', $text, $match, PREG_OFFSET_CAPTURE)) {
            $add('Koma tidak diikuti spasi.', $this->snippet($text, $match[0][1]), 'Beri spasi setelah koma.');
        }

        preg_match_all('/(\p{L}+)([.!?])\s+(\p{Ll})/u', $text, $sentences, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        $lowerSentences = array_values(array_filter($sentences, static fn (array $match): bool => ! in_array(mb_strtolower($match[1][0]), self::ABBREVIATIONS, true)));
        preg_match_all('/^\p{Ll}/mu', $text, $lowerLines, PREG_OFFSET_CAPTURE);

        if ($lowerSentences !== [] || $lowerLines[0] !== []) {
            $count = count($lowerSentences) + count($lowerLines[0]);
            $index = $lowerSentences[0][0][1] ?? $lowerLines[0][0][1];
            $add("Ada {$count} kalimat atau baris yang diawali huruf kecil.", $this->snippet($text, $index), 'Awali kalimat dengan huruf kapital.');
        }

        $parts = preg_split('/(?<=[.!?])\s+/u', $text) ?: [];

        foreach (array_slice($parts, 0, 2) as $sentence) {
            $count = count($this->words($sentence));

            if ($count > 35) {
                $add("Kalimat terlalu panjang ({$count} kata).", implode(' ', array_slice($this->words($sentence), 0, 10)).'…', 'Pecah menjadi dua kalimat agar mudah dibaca.');
            }
        }

        return $issues;
    }

    /** @return list<array{0:string,1:string}> */
    private function dictionary(): array
    {
        return $this->dictionary ??= json_decode(file_get_contents(resource_path('data/kata-tidak-baku.json')) ?: '[]', true, flags: JSON_THROW_ON_ERROR);
    }

    private function plain(string $text): string
    {
        return preg_replace('/^(?:##\s+|-\s+)/mu', '', $text) ?? $text;
    }

    /** @return list<string> */
    private function words(string $text): array
    {
        preg_match_all('/\p{L}[\p{L}\'-]*/u', $text, $matches);

        return array_map('mb_strtolower', $matches[0]);
    }

    private function normalize(string $text): string
    {
        return implode(' ', $this->words($text));
    }

    /** @return array<string,string> */
    private function issue(string $category, string $message, string $quote = '', string $suggestion = ''): array
    {
        return array_filter([
            'kategori' => $category,
            'pesan' => $message,
            'kutipan' => $quote,
            'saran' => $suggestion,
        ], static fn (string $value): bool => $value !== '');
    }

    private function snippet(string $text, int $byteIndex, int $length = 50): string
    {
        $charIndex = mb_strlen(substr($text, 0, $byteIndex));
        $start = max(0, $charIndex - 15);
        $quote = mb_substr($text, $start, $length + 15);

        return ($start > 0 ? '…' : '').preg_replace('/\s+/u', ' ', $quote).'…';
    }

    /** @return list<string> */
    private function shingles(string $text): array
    {
        $words = $this->words($text);
        $shingles = [];

        for ($index = 0; $index + 2 < count($words); $index++) {
            $shingles[] = implode(' ', array_slice($words, $index, 3));
        }

        return array_values(array_unique($shingles));
    }

    /** @param list<string> $left @param list<string> $right */
    private function jaccard(array $left, array $right): float
    {
        if ($left === [] || $right === []) {
            return 0;
        }

        $intersection = count(array_intersect($left, $right));
        $union = count(array_unique([...$left, ...$right]));

        return $union === 0 ? 0 : $intersection / $union;
    }
}
