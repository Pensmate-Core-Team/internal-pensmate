<?php

namespace App\Actions\Points;

use App\Models\PointRule;
use App\Models\PointTransaction;
use App\Models\User;
use App\Support\PointCandidates;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VerifyActivities
{
    /**
     * @param  list<string>  $keys  "rule:source:member" keys from PointCandidates::key()
     * @return int number of activities recorded
     */
    public function handle(User $verifier, array $keys): int
    {
        return DB::transaction(function () use ($verifier, $keys) {
            $parts = collect($keys)->map(fn (string $key) => explode(':', $key));
            // Serializes concurrent verifiers and rule edits before eligibility is read.
            PointRule::query()->whereIn('id', $parts->pluck(0))->orderBy('id')->lockForUpdate()->get();

            $candidates = PointCandidates::for($verifier)->whereIn('rule_id', $parts->pluck(0))
                ->whereIn('source_id', $parts->pluck(1))->whereIn('user_id', $parts->pluck(2))->get()
                ->filter(fn ($candidate) => in_array(PointCandidates::key($candidate), $keys, true));
            if ($candidates->isEmpty()) {
                throw ValidationException::withMessages(['items' => 'Aktivitas yang dipilih sudah tercatat atau tidak memenuhi syarat.']);
            }

            foreach ($candidates as $candidate) {
                PointTransaction::create(['user_id' => $candidate->user_id, 'point_rule_id' => $candidate->rule_id, 'kind' => 'award',
                    'amount' => $candidate->points, 'activity' => $candidate->rule_name, 'source_type' => $candidate->source_type,
                    'source_id' => $candidate->source_id, 'source_label' => PointCandidates::label($candidate),
                    'division' => $candidate->division, 'verified_by' => $verifier->id]);
            }

            return $candidates->count();
        }, 3);
    }
}
