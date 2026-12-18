@extends('layouts.app')
@section('title', 'Aturan poin')
@section('section', 'Poin keaktifan')
@section('content')
<div class="page-heading"><div><h1>Aturan poin</h1><p>Perubahan hanya berlaku untuk transaksi baru dan tercatat di log.</p></div></div>
<x-point-tabs/>
<div class="detail-grid">
    <div class="form-stack">
        <section class="panel" aria-labelledby="rules-heading">
            <h2 id="rules-heading">Daftar aturan</h2>
            @forelse($rules as $rule)
                <div class="dashboard-row">
                    <div class="min-w-0"><strong>{{ $rule->name }}</strong><p class="hint">{{ \App\Models\PointRule::SOURCES[$rule->source_type] }} · {{ $rule->points }} poin</p></div>
                    <span class="flex shrink-0 items-center gap-3"><span class="status {{ $rule->is_active ? 'status-ready' : 'status-draft' }}"><span class="status-dot" aria-hidden="true"></span>{{ $rule->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    <a class="icon-button" href="{{ route('points.rules.index', ['edit' => $rule->id]) }}" aria-label="Edit {{ $rule->name }}" title="Edit aturan"><x-icon name="edit"/></a></span>
                </div>
            @empty
                <p class="hint mt-3">Belum ada aturan. Sepakati aktivitas dan nilainya dengan pengurus, lalu tambahkan di sini.</p>
            @endforelse
        </section>
        @if($logs->isNotEmpty())
        <section class="panel" aria-labelledby="log-heading">
            <h2 id="log-heading">Perubahan terakhir</h2>
            @php($show = fn ($value) => is_bool($value) ? ($value ? 'Aktif' : 'Nonaktif') : $value)
            <ul>
            @foreach($logs as $log)
                <li class="dashboard-row"><div class="min-w-0"><p><strong>{{ $log->actor?->name ?? 'Sistem' }}</strong> {{ $log->action === 'point_rule.created' ? 'menambahkan '.$log->new_values['name'].' ('.$log->new_values['points'].' poin)' : 'mengubah aturan #'.$log->auditable_id }}</p>
                    @foreach($log->old_values ?? [] as $field => $old)<p class="hint">{{ ['name' => 'Nama', 'points' => 'Poin', 'is_active' => 'Status'][$field] ?? $field }}: {{ $show($old) }} → {{ $show($log->new_values[$field]) }}</p>@endforeach</div>
                    <time class="hint shrink-0" datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->locale('id')->translatedFormat('d M Y, H:i') }}</time></li>
            @endforeach
            </ul>
        </section>
        @endif
    </div>
    <section class="panel" aria-labelledby="form-heading">
        <h2 id="form-heading" class="mb-6">{{ $editing ? 'Edit aturan' : 'Tambah aturan' }}</h2>
        <form class="form-stack" method="POST" action="{{ $editing ? route('points.rules.update', $editing) : route('points.rules.store') }}">
            @csrf
            @if($editing) @method('PUT') @endif
            <x-field name="name" label="Nama aktivitas" :value="$editing?->name" required maxlength="120"/>
            @if($editing)
                <div><p class="field-label">Sumber aktivitas</p><p class="text-sm">{{ \App\Models\PointRule::SOURCES[$editing->source_type] }}</p></div>
            @else
                <div class="field"><label for="source_type">Sumber aktivitas</label><select id="source_type" name="source_type" required>@foreach(\App\Models\PointRule::SOURCES as $value => $label)<option value="{{ $value }}" @selected(old('source_type') === $value)>{{ $label }}</option>@endforeach</select></div>
            @endif
            <x-field name="points" label="Nilai poin" type="number" :value="$editing?->points" required min="1" max="1000" step="1"/>
            @php($activeRule = (bool) old('is_active', $editing ? $editing->is_active : true))
            <div class="field"><label for="is_active">Status</label><select id="is_active" name="is_active"><option value="1" @selected($activeRule)>Aktif</option><option value="0" @selected(! $activeRule)>Nonaktif</option></select></div>
            <button class="button button-primary" data-loading="Menyimpan...">Simpan aturan</button>
            @if($editing)<a class="text-link" href="{{ route('points.rules.index') }}">Batal</a>@endif
        </form>
    </section>
</div>
@endsection
