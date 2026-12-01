<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\ContentHistory;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public const MODULES = [
        'absensi' => ['title' => 'Absensi', 'icon' => 'check', 'features' => ['Presensi melalui QR atau kode sesi', 'Riwayat kehadiran anggota']],
        'poin-keaktifan' => ['title' => 'Poin keaktifan', 'icon' => 'upload', 'features' => ['Rekap poin per anggota', 'Riwayat penambahan dan koreksi poin']],
        'plotting-job' => ['title' => 'Plotting job', 'icon' => 'users', 'features' => ['Pembagian tugas dan penanggung jawab', 'Pemantauan tenggat dan status tugas']],
    ];

    public function index(Request $request)
    {
        $contents = Content::visibleTo($request->user());
        $counts = (clone $contents)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $upcoming = (clone $contents)->where('scheduled_at', '>=', now())->where('status', '<>', 'published')
            ->timelineOrder()->limit(3)->get();

        $today = today()->toImmutable();
        $scheduled = (clone $contents)->where('status', '<>', 'published')
            ->whereBetween('scheduled_at', [$today, $today->addDays(13)->endOfDay()])
            ->get(['scheduled_at'])->countBy(fn (Content $content) => $content->scheduled_at->toDateString());
        $days = collect(range(0, 13))->map(function (int $offset) use ($today, $scheduled) {
            $date = $today->addDays($offset);

            return ['date' => $date, 'count' => $scheduled->get($date->toDateString(), 0)];
        });

        $activity = ContentHistory::query()->whereIn('content_id', (clone $contents)->select('contents.id'))
            ->with(['content:id,title', 'actor:id,name'])->latest('id')->limit(5)->get();
        $memberNames = ContentHistory::memberNames($activity);
        $activeMembers = $request->user()->can('manage-members')
            ? User::whereIn('role', ['member', 'coordinator'])->where('is_active', true)->count()
            : null;

        return view('dashboard.index', compact('counts', 'upcoming', 'activeMembers', 'days', 'activity', 'memberNames'));
    }

    public function module(string $module)
    {
        abort_unless(isset(self::MODULES[$module]), 404);

        return view('dashboard.module', ['module' => self::MODULES[$module]]);
    }
}
