<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Finished activities that match an active rule and have not been recorded yet. */
class PointCandidates
{
    public static function for(User $verifier): Builder
    {
        $contents = self::eligible('content', DB::table('contents')
            ->join('users', 'users.id', '=', 'contents.assigned_to')
            ->where('contents.status', 'published'), 'contents.id', $verifier)
            ->addSelect(['contents.title as label', 'contents.published_at as occurred_at', 'contents.published_url as evidence_url']);

        $attendance = self::eligible('attendance', DB::table('attendance_check_ins')
            ->join('users', 'users.id', '=', 'attendance_check_ins.user_id'), 'attendance_check_ins.id', $verifier)
            ->addSelect(['attendance_check_ins.attendance_session_id as label', 'attendance_check_ins.created_at as occurred_at', DB::raw('NULL as evidence_url')]);

        return DB::query()->fromSub($contents->unionAll($attendance), 'candidates');
    }

    public static function key(object $candidate): string
    {
        return $candidate->rule_id.':'.$candidate->source_id.':'.$candidate->user_id;
    }

    public static function label(object $candidate): string
    {
        return $candidate->source_type === 'attendance' ? 'Sesi absensi #'.$candidate->label : $candidate->label;
    }

    private static function eligible(string $source, Builder $query, string $sourceId, User $verifier): Builder
    {
        return $query
            ->join('point_rules', fn ($join) => $join->where('point_rules.source_type', $source)->where('point_rules.is_active', true))
            ->whereNotExists(fn ($recorded) => $recorded->from('point_transactions')
                ->whereColumn('point_transactions.user_id', 'users.id')
                ->whereColumn('point_transactions.point_rule_id', 'point_rules.id')
                ->whereColumn('point_transactions.source_id', $sourceId)
                ->where('point_transactions.source_type', $source))
            ->whereIn('users.role', ['member', 'coordinator'])->where('users.is_active', true)->whereNull('users.deleted_at')
            ->where('users.id', '<>', $verifier->id)
            ->unless($verifier->can('manage-points'), fn ($scoped) => $scoped
                ->whereRaw('LOWER(TRIM(users.division)) = ?', [User::divisionKey($verifier->division)]))
            ->select(['point_rules.id as rule_id', 'point_rules.name as rule_name', 'point_rules.points', 'point_rules.source_type',
                $sourceId.' as source_id', 'users.id as user_id', 'users.name as member_name', 'users.division']);
    }
}
