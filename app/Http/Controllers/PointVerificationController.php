<?php

namespace App\Http\Controllers;

use App\Actions\Points\VerifyActivities;
use App\Support\PointCandidates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PointVerificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('points.verification', ['candidates' => PointCandidates::for($request->user())
            ->orderByDesc('occurred_at')->orderBy('source_type')->orderByDesc('source_id')->orderBy('rule_id')->paginate(50)]);
    }

    public function store(Request $request, VerifyActivities $verify): RedirectResponse
    {
        $data = $request->validate(['items' => ['required', 'array', 'max:50'],
            'items.*' => ['required', 'string', 'distinct', 'regex:/\A\d{1,18}:\d{1,18}:\d{1,18}\z/']],
            ['items.required' => 'Pilih minimal satu aktivitas.']);
        $keys = array_values($data['items']);
        $recorded = $verify->handle($request->user(), $keys);
        $skipped = count($keys) - $recorded;

        return redirect()->route('points.verification.index')->with('success', $recorded.' aktivitas dicatat.'
            .($skipped ? " {$skipped} dilewati karena sudah tercatat atau tidak lagi memenuhi syarat." : ''));
    }
}
