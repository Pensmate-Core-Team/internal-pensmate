@extends('layouts.app')
@section('title', 'Poin keaktifan')
@section('section', 'Poin keaktifan')
@section('content')
<div class="page-heading"><div><h1>Poin keaktifan</h1><p>Rekap kontribusimu yang sudah diverifikasi. Catatan ini bukan penilaian.</p></div></div>
<x-point-tabs/>
<div class="editorial-summary"><div><strong class="summary-number" data-balance="{{ $balance }}">{{ $balance }}</strong><div><h2>Saldo poin</h2><p>Jumlah seluruh transaksi di riwayatmu.</p></div></div></div>
<div class="detail-grid">
    <x-point-history :transactions="$transactions" requestable/>
    <aside class="editor-note" aria-labelledby="rules-heading">
        <h2 id="rules-heading">Aturan yang berlaku</h2>
        @forelse($rules as $rule)
            <div class="dashboard-row"><div class="min-w-0"><strong>{{ $rule->name }}</strong><p class="hint">{{ \App\Models\PointRule::SOURCES[$rule->source_type] }}</p></div><span class="shrink-0 tabular-nums">{{ $rule->points }} poin</span></div>
        @empty
            <p>Belum ada aturan aktif.</p>
        @endforelse
    </aside>
</div>
@endsection
