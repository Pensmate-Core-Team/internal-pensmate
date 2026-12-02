@extends('layouts.app')
@section('title', 'Absensi')
@section('section', 'Absensi')
@section('content')
<a class="back-link" href="{{ route('dashboard.index') }}"><x-icon name="back"/>Dashboard</a>
<div class="page-heading">
    <div><h1>Absensi</h1><p>{{ $admin ? 'Kelola kode sesi dan lihat kehadiran tim.' : 'Masukkan kode sesi dari admin untuk mencatat kehadiran.' }}</p></div>
</div>

<div class="detail-grid">
    <section class="panel form-stack" aria-labelledby="attendance-session">
        <h2 id="attendance-session">{{ $admin ? 'Sesi absensi' : 'Catat kehadiran' }}</h2>
        @if($admin)
            @if($active)
                <p class="hint">Kode aktif sampai {{ $active->expires_at->format('H:i') }}.</p>
                <p class="text-3xl font-semibold tracking-widest"><code>{{ $active->code }}</code></p>
                <form method="POST" action="{{ route('attendance.close', $active) }}">
                    @csrf
                    @method('PATCH')
                    <button class="button button-secondary">Tutup sesi</button>
                </form>
            @else
                <p class="hint">Belum ada sesi aktif. Kode berlaku selama 10 menit.</p>
                <form method="POST" action="{{ route('attendance.store') }}">
                    @csrf
                    <button class="button button-primary">Buat kode absensi</button>
                </form>
            @endif
        @else
            <form class="form-stack" method="POST" action="{{ route('attendance.check-in') }}">
                @csrf
                <x-field name="code" label="Kode absensi" required minlength="8" maxlength="8" autocomplete="off" autocapitalize="characters"/>
                <div><button class="button button-primary">Catat kehadiran</button></div>
            </form>
        @endif
    </section>

    <section class="panel form-stack" aria-labelledby="attendance-history">
        <h2 id="attendance-history">{{ $admin ? 'Rekap kehadiran tim' : 'Riwayat kehadiran' }}</h2>
        @forelse($history as $entry)
            <div class="dashboard-row flex-wrap gap-2">
                @if($admin)<strong>{{ $entry->name }}</strong>@endif
                <span>Sesi #{{ $entry->session_id }}</span>
                <time datetime="{{ \Illuminate\Support\Carbon::parse($entry->created_at)->toAtomString() }}">
                    {{ \Illuminate\Support\Carbon::parse($entry->created_at)->locale('id')->translatedFormat('d M Y, H:i') }}
                </time>
            </div>
        @empty
            <p class="hint">Belum ada kehadiran tercatat.</p>
        @endforelse
        {{ $history->links() }}
    </section>
</div>
@endsection
