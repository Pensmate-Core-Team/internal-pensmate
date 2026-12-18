@extends('layouts.app')
@section('title', 'Dashboard')
@section('section', 'Dashboard')
@section('content')
<div class="page-heading desk-heading">
    <div><h1>Dashboard Pensmate</h1><p>{{ now()->locale('id')->translatedFormat('l, d F Y') }}</p></div>
    <a class="button button-primary" href="{{ route('contents.create') }}"><x-icon name="plus"/>Buat draf</a>
</div>

<div class="desk-grid">
    <div class="desk-main">
        <section aria-labelledby="upcoming-heading">
            <div class="desk-section-head">
                <h2 id="upcoming-heading">Publikasi berikutnya</h2>
                <a class="text-link" href="{{ route('timeline.index') }}">Buka kalender<x-icon name="arrow"/></a>
            </div>
            @if($upcoming->isEmpty())
                <p class="desk-empty">Belum ada konten dengan jadwal mendatang.</p>
            @else
                <ul class="desk-upcoming">
                    @foreach($upcoming as $content)
                        <li><a class="desk-content" href="{{ route('contents.show', $content) }}">
                            <span class="desk-content-meta"><x-icon name="calendar"/><time datetime="{{ $content->scheduled_at->toIso8601String() }}">{{ $content->scheduled_at->locale('id')->translatedFormat('d M, H:i') }} WIB</time></span>
                            <strong>{{ $content->title }}</strong>
                            <span class="desk-content-meta">{{ $content->platform }}<x-status :status="$content->status"/></span>
                        </a></li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="desk-chart-section" aria-labelledby="schedule-heading">
            <div class="desk-section-head">
                <div><h2 id="schedule-heading">Jadwal konten</h2><p class="hint">{{ $days->first()['date']->locale('id')->translatedFormat('d M') }} – {{ $days->last()['date']->locale('id')->translatedFormat('d M Y') }} · Belum terunggah</p></div>
                <span class="desk-chart-total">{{ $days->sum('count') }} konten</span>
            </div>
            @php($max = max(1, $days->max('count')))
            <ol class="desk-chart" aria-label="Jumlah jadwal konten per hari">
                @foreach($days as $day)
                    <li class="desk-chart-day">
                        <span class="sr-only">{{ $day['date']->locale('id')->translatedFormat('d F') }}, {{ $day['count'] }} konten</span>
                        <div class="desk-bar-slot" aria-hidden="true">
                            <span class="desk-bar" style="--bar-height: {{ floor(100 * $day['count'] / $max) }}%">
                                @if($day['count'] > 0)<span>{{ $day['count'] }}</span>@endif
                            </span>
                        </div>
                        <time aria-hidden="true" datetime="{{ $day['date']->toDateString() }}">{{ $day['date']->format('d') }}</time>
                    </li>
                @endforeach
            </ol>
            @if($days->sum('count') === 0)<p class="hint mt-3">Belum ada jadwal dalam periode ini.</p>@endif
        </section>

        <section aria-labelledby="workflow-heading">
            <div class="desk-section-head"><h2 id="workflow-heading">Tahap konten</h2></div>
            <ul class="desk-statuses">
                @foreach(\App\Models\Content::STATUSES as $status => $label)
                    <li><a href="{{ route('timeline.list', ['status' => $status]) }}"><x-status :status="$status"/><strong>{{ $counts[$status] ?? 0 }}</strong></a></li>
                @endforeach
            </ul>
        </section>
    </div>

    <aside class="desk-rail" aria-label="Aktivitas dan modul tim">
        <section aria-labelledby="activity-heading">
            <h2 id="activity-heading">Aktivitas terbaru</h2>
            @if($activity->isEmpty())
                <p class="hint mt-3">Perubahan status, jadwal, dan PIC akan muncul di sini.</p>
            @else
                <ul class="desk-activity">
                    @foreach($activity as $event)
                        @php($actor = $event->actor?->name ?? 'Sistem')
                        <li>
                            <span class="avatar avatar-small" aria-hidden="true">{{ mb_substr($actor, 0, 1) }}</span>
                            <div><p><strong>{{ $actor }}</strong> {{ $event->describe($memberNames) }}</p>
                                <a class="desk-activity-link" href="{{ route('contents.show', $event->content) }}">{{ $event->content->title }}</a>
                                <time class="hint" datetime="{{ $event->created_at->toIso8601String() }}">{{ $event->created_at->locale('id')->diffForHumans() }}</time>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="desk-rail-modules" aria-labelledby="team-heading">
            <h2 id="team-heading">Akses tim</h2>
            @if($activeMembers !== null)
                <a class="dashboard-row dashboard-link" href="{{ route('members.index', ['active' => 1]) }}"><span>Member aktif</span><strong class="tabular-nums">{{ $activeMembers }}</strong></a>
            @endif
            <a class="dashboard-row dashboard-link" href="{{ route('attendance.index') }}"><span>Absensi</span></a>
            <a class="dashboard-row dashboard-link" href="{{ route('points.index') }}"><span>Poin keaktifan</span></a>
            @foreach(\App\Http\Controllers\DashboardController::MODULES as $slug => $module)
                <a class="dashboard-row dashboard-link" href="{{ route('dashboard.module', $slug) }}"><span>{{ $module['title'] }}</span><span class="hint">Pratinjau</span></a>
            @endforeach
        </section>
    </aside>
</div>
@endsection
