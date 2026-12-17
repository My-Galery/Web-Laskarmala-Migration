<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Hack;
use App\Support\HackCategories;
use Illuminate\View\View;

class HackController extends Controller
{
    public function index(): View
    {
        $hacks = Hack::query()->where('status', 'published')->with('category')
            ->orderByDesc('created_at')->get()
            ->map(fn (Hack $hack): array => [
                'slug' => $hack->slug,
                'title' => $hack->title,
                'category' => $hack->category?->slug ?? $hack->category_label,
                'categoryLabel' => $hack->category?->name ?? $hack->category_label ?? 'Pramuka',
                'summary' => $hack->summary,
                'keywords' => $hack->keywords ?? [],
                'steps' => $hack->steps ?? [],
                'quick' => $hack->quick,
            ])->values();

        return view('public.hacks.index', ['hacks' => $hacks, 'categories' => HackCategories::LABELS]);
    }
}
