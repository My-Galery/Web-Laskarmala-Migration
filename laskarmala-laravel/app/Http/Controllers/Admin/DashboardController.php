<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Berita;
use App\Models\Galeri;
use App\Models\Hack;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.dashboard.index', [
            'user' => $request->user(),
            'newsCount' => Berita::query()->count(),
            'hackCount' => Hack::query()->count(),
            'galleryCount' => Galeri::query()->count(),
            'adminCount' => $request->user()->role === 'owner'
                ? User::query()->whereIn('role', ['admin', 'owner'])->count()
                : null,
            'recentNews' => Berita::query()->orderByDesc('created_at')->limit(5)->get(),
        ]);
    }
}
