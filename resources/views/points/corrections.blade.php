@extends('layouts.app')
@section('title', 'Koreksi poin')
@section('section', 'Poin keaktifan')
@section('content')
<div class="page-heading"><div><h1>Koreksi dan penyesuaian</h1><p>Transaksi lama tidak diubah. Setiap perubahan saldo dicatat sebagai transaksi baru.</p></div></div>
<x-point-tabs/>
<div class="detail-grid">
    <section class="panel" aria-labelledby="pending-heading">
        <h2 id="pending-heading">Menunggu keputusan</h2>
        @forelse($corrections as $correction)
            @php($transaction = $correction->transaction)
            @php($retry = (string) old('correction_id') === (string) $correction->id)
            <article class="point-entry">
                <h3>{{ $correction->requester->name }}</h3>
                <p class="hint">#{{ $transaction->id }} · {{ $transaction->source_label }} · {{ $transaction->activity }} · {{ sprintf('%+d', $transaction->amount) }} poin · Dicatat oleh {{ $transaction->verifier->name }}</p>
                <p class="my-3 whitespace-pre-wrap text-sm">{{ $correction->reason }}</p>
                <form class="form-stack" method="POST" action="{{ route('points.corrections.update', $correction) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="correction_id" value="{{ $correction->id }}">
                    <div class="field"><label for="amount-{{ $correction->id }}">Selisih poin</label>
                        <input id="amount-{{ $correction->id }}" name="amount" type="number" min="-1000" max="1000" step="1" value="{{ $retry && is_scalar(old('amount')) ? old('amount') : '' }}" aria-describedby="amount-hint-{{ $correction->id }}">
                        <p class="hint" id="amount-hint-{{ $correction->id }}">Isi jika disetujui. Contoh: -4 mengurangi 4 poin, 4 menambah 4 poin.</p></div>
                    <div class="field"><label for="decision-{{ $correction->id }}">Alasan keputusan</label>
                        <textarea id="decision-{{ $correction->id }}" name="decision_reason" rows="2" maxlength="2000" required>{{ $retry && is_string(old('decision_reason')) ? old('decision_reason') : '' }}</textarea></div>
                    <div class="flex flex-wrap gap-3"><button class="button button-primary" name="decision" value="approved">Setujui koreksi</button><button class="button button-secondary" name="decision" value="rejected">Tolak</button></div>
                </form>
            </article>
        @empty
            <p class="hint mt-3">Tidak ada pengajuan koreksi.</p>
        @endforelse
        {{ $corrections->links() }}
    </section>
    <section class="panel" aria-labelledby="adjust-heading">
        <div class="panel-heading mb-6"><h2 id="adjust-heading">Penyesuaian manual</h2><p>Untuk kekeliruan rekap di luar pengajuan anggota.</p></div>
        <form class="form-stack" method="POST" action="{{ route('points.adjustments.store') }}">
            @csrf
            <div class="field"><label for="user_id">Anggota</label>
                <select id="user_id" name="user_id" required><option value="">Pilih anggota</option>@foreach($members as $member)<option value="{{ $member->id }}" @selected((string) old('user_id') === (string) $member->id)>{{ $member->name }}{{ $member->division ? ' ('.$member->division.')' : '' }}</option>@endforeach</select></div>
            <div class="field"><label for="adjust-amount">Selisih poin</label>
                <input id="adjust-amount" name="amount" type="number" min="-1000" max="1000" step="1" required value="{{ old('correction_id') === null && is_scalar(old('amount')) ? old('amount') : '' }}"></div>
            <div class="field"><label for="adjust-reason">Alasan</label>
                <textarea id="adjust-reason" name="reason" rows="3" maxlength="2000" required>{{ is_string(old('reason')) ? old('reason') : '' }}</textarea></div>
            <button class="button button-primary" data-loading="Menyimpan...">Catat penyesuaian</button>
        </form>
    </section>
</div>
@endsection
