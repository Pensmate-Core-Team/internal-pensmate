<?php

namespace App\Actions\Points;

use App\Models\AuditLog;
use App\Models\PointCorrectionRequest;
use App\Models\PointTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DecideCorrection
{
    /** @param  array{decision: string, decision_reason: string, amount?: int|string}  $data */
    public function handle(User $admin, PointCorrectionRequest $request, array $data): void
    {
        DB::transaction(function () use ($admin, $request, $data) {
            $correction = PointCorrectionRequest::query()->lockForUpdate()->findOrFail($request->id);
            if ($correction->status !== 'submitted') {
                throw ValidationException::withMessages(['decision' => 'Pengajuan koreksi ini sudah diputuskan.']);
            }

            $result = null;
            if ($data['decision'] === 'approved') {
                $original = $correction->transaction;
                $result = PointTransaction::create(['user_id' => $original->user_id, 'corrects_id' => $original->id,
                    'kind' => 'correction', 'amount' => (int) $data['amount'], 'activity' => $original->activity,
                    'source_type' => 'point_correction', 'source_id' => $correction->id, 'source_label' => $original->source_label,
                    'division' => $original->member->division, 'verified_by' => $admin->id, 'reason' => $data['decision_reason']]);
            }

            $correction->forceFill(['status' => $data['decision'], 'reviewed_by' => $admin->id, 'reviewed_at' => now(),
                'decision_reason' => $data['decision_reason'], 'result_transaction_id' => $result?->id])->save();
            AuditLog::record($admin, 'point_correction.'.$data['decision'], $correction, ['status' => 'submitted'],
                ['status' => $data['decision'], 'amount' => $result?->amount, 'result_transaction_id' => $result?->id], $data['decision_reason']);
        }, 3);
    }
}
