@extends('layouts.app')
@section('title', 'Verifikasi poin')
@section('section', 'Poin keaktifan')
@section('content')
<div class="page-heading"><div><h1>Verifikasi aktivitas</h1><p>Pilih aktivitas yang benar-benar selesai. Poin baru dicatat setelah kamu memverifikasinya.</p></div></div>
<x-point-tabs/>
@if($candidates->isEmpty())
<div class="panel empty-state"><x-icon name="check"/><h2>Tidak ada yang menunggu verifikasi</h2><p>Konten terunggah dan kehadiran muncul di sini jika cocok dengan aturan poin yang aktif.</p>@can('manage-points')<a class="button button-secondary" href="{{ route('points.rules.index') }}">Lihat aturan</a>@endcan</div>
@else
<form class="panel" method="POST" action="{{ route('points.verification.store') }}">
    @csrf
    <div class="section-heading">
        <h2>{{ $candidates->total() }} menunggu verifikasi</h2>
        <label class="check-row" hidden><input type="checkbox" data-check-all="items[]">Pilih semua di halaman ini</label>
    </div>
    @foreach($candidates as $candidate)
        @php($key = \App\Support\PointCandidates::key($candidate))
        <div class="dashboard-row flex-wrap">
            <label class="check-row min-w-0">
                <input type="checkbox" name="items[]" value="{{ $key }}" @checked(in_array($key, (array) old('items', []), true))>
                <span class="min-w-0"><strong>{{ \App\Support\PointCandidates::label($candidate) }}</strong>
                    <span class="hint block">{{ collect([$candidate->member_name, $candidate->division, $candidate->rule_name, $candidate->occurred_at ? \Illuminate\Support\Carbon::parse($candidate->occurred_at)->locale('id')->translatedFormat('d M Y') : null])->filter()->join(' · ') }}</span></span>
            </label>
            <span class="ml-auto flex shrink-0 items-center gap-4">
                @if($candidate->evidence_url)<a class="text-link" href="{{ $candidate->evidence_url }}" target="_blank" rel="noopener noreferrer">Lihat bukti<span class="sr-only"> {{ $candidate->label }}</span></a>@endif
                <span class="tabular-nums">{{ $candidate->points }} poin</span>
            </span>
        </div>
    @endforeach
    <div class="mt-6"><button class="button button-primary" data-loading="Mencatat...">Verifikasi dan catat poin</button></div>
</form>
<div class="pagination-row">{{ $candidates->links() }}</div>
@endif
@endsection
