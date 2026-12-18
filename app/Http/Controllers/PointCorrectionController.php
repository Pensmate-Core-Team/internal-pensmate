<?php

namespace App\Http\Controllers;

use App\Actions\Points\DecideCorrection;
use App\Models\AuditLog;
use App\Models\PointCorrectionRequest;
use App\Models\PointTransaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PointCorrectionController extends Controller
{
    public function index(): View
    {
        return view('points.corrections', [
            'corrections' => PointCorrectionRequest::query()->where('status', 'submitted')
                ->with(['transaction.verifier:id,name', 'requester:id,name'])->oldest('id')->paginate(20),
            'members' => User::query()->whereIn('role', ['member', 'coordinator'])->orderBy('name')->get(['id', 'name', 'division']),
        ]);
    }

    public function store(Request $request, PointTransaction $transaction): RedirectResponse
    {
        abort_unless($transaction->user_id === $request->user()->id, 404);
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);

        DB::transaction(function () use ($request, $transaction, $data) {
            PointTransaction::query()->lockForUpdate()->findOrFail($transaction->id);
            if ($transaction->corrections()->where('status', 'submitted')->exists()) {
                throw ValidationException::withMessages(['reason' => 'Masih ada pengajuan koreksi yang belum diputuskan untuk transaksi ini.']);
            }
            $correction = PointCorrectionRequest::create(['point_transaction_id' => $transaction->id,
                'requested_by' => $request->user()->id, 'reason' => $data['reason']]);
            AuditLog::record($request->user(), 'point_correction.submitted', $correction, null,
                ['point_transaction_id' => $transaction->id], $data['reason']);
        }, 3);

        return back()->with('success', 'Pengajuan koreksi terkirim ke admin.');
    }

    public function update(Request $request, PointCorrectionRequest $correction, DecideCorrection $decide): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'amount' => ['exclude_if:decision,rejected', ...$this->amountRules()],
            'decision_reason' => ['required', 'string', 'max:2000'],
        ], $this->messages());
        $decide->handle($request->user(), $correction, $data);

        return back()->with('success', $data['decision'] === 'approved' ? 'Koreksi disetujui dan dicatat sebagai transaksi baru.' : 'Koreksi ditolak.');
    }

    public function adjust(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('role', ['member', 'coordinator'])->whereNull('deleted_at')],
            'amount' => $this->amountRules(),
            'reason' => ['required', 'string', 'max:2000'],
        ], $this->messages());

        DB::transaction(function () use ($request, $data) {
            $member = User::query()->findOrFail($data['user_id']);
            $transaction = PointTransaction::create(['user_id' => $member->id, 'kind' => 'adjustment', 'amount' => (int) $data['amount'],
                'activity' => 'Di luar aturan poin', 'source_type' => 'manual_adjustment', 'source_label' => 'Penyesuaian oleh admin',
                'division' => $member->division, 'verified_by' => $request->user()->id, 'reason' => $data['reason']]);
            AuditLog::record($request->user(), 'point_adjustment.created', $transaction, null,
                ['user_id' => $member->id, 'amount' => $transaction->amount], $data['reason']);
        }, 3);

        return redirect()->route('points.corrections.index')->with('success', 'Penyesuaian poin dicatat.');
    }

    private function amountRules(): array
    {
        return ['required', 'integer', 'between:-1000,1000', 'not_in:0'];
    }

    private function messages(): array
    {
        return ['amount.required' => 'Selisih poin wajib diisi.', 'amount.not_in' => 'Selisih poin tidak boleh nol.',
            'amount.between' => 'Selisih poin harus antara -1000 dan 1000.'];
    }
}
