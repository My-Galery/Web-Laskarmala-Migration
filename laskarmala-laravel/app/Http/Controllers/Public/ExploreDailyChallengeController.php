<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\ExploreDailyChallengeService;
use Illuminate\View\View;

class ExploreDailyChallengeController extends Controller
{
    public function index(ExploreDailyChallengeService $challenges): View
    {
        $challenge = $challenges->current();
        return view('public.explore.challenge', ['challenge' => $challenge, 'today' => $challenges->today()]);
    }

    public function achievements(): View
    {
        return view('public.explore.achievements');
    }
}
