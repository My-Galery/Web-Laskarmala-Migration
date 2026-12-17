<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\HackRequest;
use App\Models\Category;
use App\Models\Hack;
use App\Services\ContentQualityChecker;
use App\Support\HackCategories;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HackController extends Controller
{
    public function index(): View
    {
        return view('admin.hacks.index', [
            'hacks' => Hack::query()->with('category')->orderByDesc('created_at')->orderByDesc('id')->get(),
            'categories' => HackCategories::LABELS,
        ]);
    }

    public function create(): View
    {
        return view('admin.hacks.form', ['hack' => null, 'categories' => HackCategories::LABELS]);
    }

    public function store(HackRequest $request, ContentQualityChecker $checker): RedirectResponse
    {
        return $this->persist($request, new Hack, $checker);
    }

    public function edit(Hack $hack): View
    {
        return view('admin.hacks.form', ['hack' => $hack, 'categories' => HackCategories::LABELS]);
    }

    public function update(HackRequest $request, Hack $hack, ContentQualityChecker $checker): RedirectResponse
    {
        return $this->persist($request, $hack, $checker);
    }

    public function destroy(Hack $hack): RedirectResponse
    {
        $hack->delete();

        return to_route('admin.dashboard.hacks.index')->with('status', 'Hack berhasil dihapus.');
    }

    private function persist(HackRequest $request, Hack $hack, ContentQualityChecker $checker): RedirectResponse
    {
        $data = $request->validated();
        $steps = $this->lines($data['steps']);
        $keywords = $this->csv($data['keywords'] ?? '');
        $body = implode("\n", [...$steps, $data['quick']]);
        $others = Hack::query()->when($hack->exists, fn ($query) => $query->whereKeyNot($hack->getKey()))
            ->limit(300)->get(['id', 'title', 'steps', 'quick'])->map(fn (Hack $item): array => [
                'id' => $item->id,
                'title' => $item->title,
                'text' => implode("\n", [...($item->steps ?? []), $item->quick]),
            ])->all();
        $report = $checker->check($data['title'], $data['summary'], $body, $keywords, $others, 'hack');

        if ($data['intent'] === 'check') {
            return back()->withInput()->with('quality_report', $report)->with('status', 'Pemeriksaan selesai; perubahan belum disimpan.');
        }

        if ($report['blockers'] !== []) {
            return back()->withInput()->with('quality_report', $report)->withErrors(['quality' => 'Perbaiki penghambat sebelum menerbitkan.']);
        }

        if ($report['warnings'] !== [] && ! $request->boolean('confirm_warnings')) {
            return back()->withInput()->with('quality_report', $report)->withErrors(['confirm_warnings' => 'Konfirmasi bahwa peringatan sudah dibaca.']);
        }

        DB::transaction(function () use ($data, $hack, $steps, $keywords): void {
            $category = Category::query()->firstOrCreate([
                'type' => 'hacks',
                'slug' => $data['category'],
            ], ['name' => HackCategories::LABELS[$data['category']]]);

            $hack->fill([
                'category_id' => $category->id,
                'category_label' => HackCategories::LABELS[$data['category']],
                'title' => $data['title'],
                'summary' => $data['summary'],
                'keywords' => $keywords,
                'steps' => $steps,
                'quick' => $data['quick'],
                'status' => 'published',
            ]);

            if (! $hack->exists) {
                $hack->slug = $this->uniqueSlug($data['title']);
            }

            $hack->save();
        });

        return to_route('admin.dashboard.hacks.index')->with('status', $hack->wasRecentlyCreated ? 'Hack berhasil ditambahkan.' : 'Hack berhasil diperbarui.');
    }

    private function uniqueSlug(string $title): string
    {
        $base = trim(Str::limit(Str::slug($title), 180, ''), '-') ?: 'hack';

        for ($suffix = 1; $suffix <= 10; $suffix++) {
            $slug = $suffix === 1 ? $base : Str::limit($base, 175, '').'-'.$suffix;
            if (! Hack::query()->where('slug', $slug)->exists()) {
                return $slug;
            }
        }

        abort(409, 'Tidak dapat membuat slug unik untuk hack ini.');
    }

    private function lines(string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', trim($value)) ?: []), fn (string $line): bool => $line !== ''));
    }

    private function csv(string $value): array
    {
        return array_slice(array_values(array_filter(array_map(
            static fn (string $item): string => mb_strtolower(trim($item)),
            explode(',', $value),
        ), fn (string $item): bool => $item !== '')), 0, 12);
    }
}
