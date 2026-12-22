@extends('layouts.app')
@section('title', 'Rekap poin')
@section('section', 'Poin keaktifan')
@section('content')
@php($everyone = auth()->user()->can('manage-points'))
<div class="page-heading"><div><h1>Rekap kontribusi</h1><p>{{ $everyone ? 'Poin seluruh tim' : 'Transaksi yang tercatat di divisi '.auth()->user()->division }}, diurutkan menurut nama. Rekap ini bukan penilaian atau peringkat.</p></div></div>
<x-point-tabs/>
@if($everyone)
<form class="filter-bar" method="GET" action="{{ route('points.summary') }}">
    <label class="sr-only" for="division">Divisi saat poin dicatat</label>
    <select id="division" name="division"><option value="">Semua divisi</option>@foreach($divisions as $option)<option value="{{ $option }}" @selected(\App\Models\User::divisionKey($option) === \App\Models\User::divisionKey($division))>{{ $option }}</option>@endforeach</select>
    <button class="button button-secondary">Terapkan filter</button>
    @if($division)<a class="text-link" href="{{ route('points.summary') }}">Reset filter</a>@endif
</form>
@endif
<section class="panel" aria-labelledby="members-heading">
    <div class="flex items-center justify-between gap-4"><h2 id="members-heading">Anggota</h2><strong class="tabular-nums" data-total="{{ $total }}">Total {{ $total }} poin</strong></div>
    @forelse($members as $member)
        <a class="dashboard-row dashboard-link" href="{{ route('points.members.show', $member->member_id) }}">
            <span class="min-w-0"><strong>{{ $member->name }}</strong>@unless($member->is_active) <span class="hint">Nonaktif</span>@endunless<span class="hint block">{{ $member->entries }} transaksi</span></span>
            <span class="shrink-0 tabular-nums">{{ (int) $member->total }} poin</span>
        </a>
    @empty
        <p class="hint mt-3">Belum ada poin tercatat.</p>
    @endforelse
    {{ $members->links() }}
</section>
@endsection
