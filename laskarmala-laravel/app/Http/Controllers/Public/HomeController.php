<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Berita;
use App\Models\Hack;
use App\Support\HackCategories;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class HomeController extends Controller
{
    private const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public function index(): View
    {
        $berita = Berita::query()->published()->orderByDesc('published_at')->orderByDesc('id')->limit(4)->get();
        $lead = $berita->first();
        $hacks = Hack::query()->where('status', 'published')->with('category')
            ->orderByDesc('created_at')->orderByDesc('id')->get();

        $catatan = null;
        if ($hacks->isNotEmpty()) {
            $hack = $hacks[intdiv(now()->getTimestamp(), 86400) % $hacks->count()];
            $slug = $hack->category?->slug;
            $catatan = [
                'slug' => $hack->slug,
                'title' => $hack->title,
                'category' => ($slug && isset(HackCategories::LABELS[$slug]))
                    ? HackCategories::LABELS[$slug]
                    : ($hack->category?->name ?? $hack->category_label ?? $slug ?? 'Pramuka'),
                'steps' => $hack->steps ?? [],
                'quick' => $hack->quick,
            ];
        }

        return view('public.home.index', [
            'lead' => $lead ? $this->newsCard($lead) : null,
            'side' => $berita->slice(1)->map(fn (Berita $item): array => $this->newsCard($item))->values(),
            'catatan' => $catatan,
            'heroUrl' => $this->publicAsset('master/foto/hero-latar.jpg'),
            'anggotaUrl' => $this->publicAsset('master/anggota.jpeg') ?? $this->publicAsset('master/foto/anggota.jpeg'),
            'contours' => $this->contourPaths(),
        ]);
    }

    private function newsCard(Berita $item): array
    {
        $date = $item->published_at?->format('Y-m-d');
        $month = $date ? (int) substr($date, 5, 2) : 0;

        return [
            'slug' => $item->slug,
            'title' => $item->title,
            'excerpt' => $item->excerpt,
            'category' => $item->category_name ?? 'Berita',
            'dateLabel' => $item->published_at
                ? Carbon::parse($date.' 12:00:00', 'Asia/Jakarta')->locale('id')->translatedFormat('j F Y')
                : '',
            'day' => $date ? (int) substr($date, 8, 2) : '',
            'month' => self::MONTHS[$month - 1] ?? '',
        ];
    }

    private function publicAsset(string $path): ?string
    {
        return is_file(public_path($path)) ? asset($path) : null;
    }

    /**
     * @return list<array{d: string, width: string, opacity: string}>
     */
    private function contourPaths(): array
    {
        return array_merge(
            $this->rings(290, 120, 16, 200, 18, 1.1),
            $this->rings(60, 220, 14, 110, 18, 2.4),
        );
    }

    /**
     * @return list<array{d: string, width: string, opacity: string}>
     */
    private function rings(float $cx, float $cy, float $from, float $to, float $step, float $phase): array
    {
        $paths = [];
        $index = 0;
        for ($radius = $from; $radius <= $to; $radius += $step, $index++) {
            $major = $index % 4 === 0;
            $paths[] = [
                'd' => $this->blob($cx, $cy, $radius, $phase + $radius * 0.004),
                'width' => $major ? '1.6' : '0.9',
                'opacity' => $major ? '0.55' : '0.32',
            ];
        }

        return $paths;
    }

    private function blob(float $cx, float $cy, float $radius, float $phase): string
    {
        $points = [];
        for ($index = 0; $index < 72; $index++) {
            $angle = ($index / 72) * M_PI * 2;
            $scale = 1
                + 0.1 * sin(3 * $angle + $phase)
                + 0.06 * sin(5 * $angle + $phase * 1.7)
                + 0.03 * sin(8 * $angle + $phase * 0.6);
            $points[] = $this->coordinate($cx + cos($angle) * $radius * $scale)
                .' '.$this->coordinate($cy + sin($angle) * $radius * $scale * 0.82);
        }

        return 'M'.implode('L', $points).'Z';
    }

    private function coordinate(float $value): string
    {
        return number_format($value, 1, '.', '');
    }
}
