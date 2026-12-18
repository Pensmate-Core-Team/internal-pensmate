<?php

namespace App\Http\Controllers;

use App\Models\PointRule;
use App\Models\PointTransaction;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PointController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->user()->isAdmin()) {
            return redirect()->route('points.summary');
        }
        $own = PointTransaction::query()->where('user_id', $request->user()->id);

        return view('points.index', [
            'balance' => (int) (clone $own)->sum('amount'),
            'transactions' => $this->history($own),
            'rules' => PointRule::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function summary(Request $request): View
    {
        $filters = $request->validate(['division' => ['nullable', 'string', 'max:120']]);
        $visible = PointTransaction::query()->reportableTo($request->user());
        $divisions = (clone $visible)->whereNotNull('division')->distinct()->orderBy('division')->pluck('division')
            ->unique(fn ($division) => User::divisionKey($division))->values();
        $visible->when($filters['division'] ?? null, fn ($query, $division) => $query->forDivision($division));

        // Ordered by name, never by points: the PRD rules out a ranking.
        $members = (clone $visible)->join('users', 'users.id', '=', 'point_transactions.user_id')
            ->groupBy('users.id', 'users.name', 'users.is_active')->orderBy('users.name')->orderBy('users.id')
            ->selectRaw('users.id AS member_id, users.name, users.is_active, SUM(point_transactions.amount) AS total, COUNT(*) AS entries')
            ->toBase()->paginate(30)->withQueryString();

        return view('points.summary', ['members' => $members, 'divisions' => $divisions,
            'total' => (int) (clone $visible)->sum('amount'), 'division' => $filters['division'] ?? null]);
    }

    public function member(Request $request, User $member): View
    {
        $visible = PointTransaction::query()->reportableTo($request->user())->where('user_id', $member->id);
        abort_unless((clone $visible)->exists(), 404);

        return view('points.member', ['member' => $member, 'balance' => (int) (clone $visible)->sum('amount'),
            'transactions' => $this->history($visible)]);
    }

    private function history(Builder $query): LengthAwarePaginator
    {
        return $query->with(['verifier:id,name', 'corrections.reviewer:id,name'])->latest('id')->paginate(20);
    }
}
