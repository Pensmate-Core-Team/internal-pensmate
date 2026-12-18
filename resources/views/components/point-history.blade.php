@props(['transactions', 'requestable' => false])
<section class="panel" aria-labelledby="history-heading">
    <h2 id="history-heading">Riwayat transaksi</h2>
    @if($transactions->isEmpty())
        <p class="hint mt-3">Belum ada poin tercatat. Poin muncul setelah aktivitas selesai dan diverifikasi.</p>
    @else
    <ul class="mt-3">
        @foreach($transactions as $transaction)
        <li class="point-entry">
            <div class="flex items-start justify-between gap-4">
                <div class="min-w-0">
                    <p class="text-sm font-semibold">{{ $transaction->source_label }}</p>
                    <p class="hint">{{ \App\Models\PointTransaction::KINDS[$transaction->kind] }} · {{ $transaction->activity }}@if($transaction->corrects_id) · untuk transaksi #{{ $transaction->corrects_id }}@endif</p>
                    <p class="hint">#{{ $transaction->id }} · <time datetime="{{ $transaction->created_at->toIso8601String() }}">{{ $transaction->created_at->locale('id')->translatedFormat('d M Y, H:i') }}</time> · Dicatat oleh {{ $transaction->verifier->name }}@if($transaction->division) · Divisi {{ $transaction->division }}@endif</p>
                    @if($transaction->reason)<p class="mt-2 whitespace-pre-wrap text-sm">Alasan: {{ $transaction->reason }}</p>@endif
                </div>
                <strong class="shrink-0 tabular-nums">{{ sprintf('%+d', $transaction->amount) }} poin</strong>
            </div>
            @foreach($transaction->corrections as $correction)
                <div class="point-correction">
                    <p class="font-semibold">{{ \App\Models\PointCorrectionRequest::STATUSES[$correction->status] }}</p>
                    <p class="whitespace-pre-wrap">Pengajuan: {{ $correction->reason }}</p>
                    @if($correction->decision_reason)<p class="whitespace-pre-wrap">Keputusan {{ $correction->reviewer->name }}: {{ $correction->decision_reason }}</p>@endif
                </div>
            @endforeach
            @if($requestable && ! $transaction->corrections->contains('status', 'submitted'))
                @php($retry = (string) old('transaction_id') === (string) $transaction->id)
                <details @if($retry) open @endif>
                    <summary class="text-link">Ajukan koreksi<span class="sr-only"> untuk transaksi #{{ $transaction->id }}</span></summary>
                    <form class="form-stack" method="POST" action="{{ route('points.corrections.store', $transaction) }}">
                        @csrf
                        <input type="hidden" name="transaction_id" value="{{ $transaction->id }}">
                        <div class="field">
                            <label for="reason-{{ $transaction->id }}">Apa yang perlu dikoreksi?</label>
                            <textarea id="reason-{{ $transaction->id }}" name="reason" rows="3" maxlength="2000" required>{{ $retry && is_string(old('reason')) ? old('reason') : '' }}</textarea>
                        </div>
                        <div><button class="button button-secondary" data-loading="Mengirim...">Kirim pengajuan</button></div>
                    </form>
                </details>
            @endif
        </li>
        @endforeach
    </ul>
    {{ $transactions->links() }}
    @endif
</section>
