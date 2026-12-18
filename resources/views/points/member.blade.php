@extends('layouts.app')
@section('title', 'Poin '.$member->name)
@section('section', 'Poin keaktifan')
@section('content')
<a class="back-link" href="{{ route('points.summary') }}"><x-icon name="back"/>Rekap poin</a>
<div class="page-heading"><div><h1>{{ $member->name }}</h1><p>{{ $member->trashed() ? 'Diarsipkan' : ($member->is_active ? 'Aktif' : 'Nonaktif') }}{{ $member->division ? ' · Divisi '.$member->division : '' }}</p></div></div>
<div class="editorial-summary"><div><strong class="summary-number" data-balance="{{ $balance }}">{{ $balance }}</strong><div>
    @can('manage-points')
    <h2>Saldo poin</h2><p>Jumlah seluruh transaksi anggota ini.</p>
    @else
    <h2>Poin di divisi {{ auth()->user()->division }}</h2><p>Hanya transaksi yang tercatat di divisimu.</p>
    @endcan
</div></div></div>
<x-point-history :transactions="$transactions"/>
@endsection
