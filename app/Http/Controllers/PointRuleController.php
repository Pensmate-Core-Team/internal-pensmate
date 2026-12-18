<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PointRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PointRuleController extends Controller
{
    public function index(Request $request): View
    {
        return view('points.rules', [
            'rules' => PointRule::query()->orderByDesc('is_active')->orderBy('name')->get(),
            'editing' => $request->integer('edit') ? PointRule::query()->findOrFail($request->integer('edit')) : null,
            'logs' => AuditLog::query()->where('auditable_type', 'point_rules')->with('actor:id,name')->latest('id')->limit(20)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules() + ['source_type' => ['required', Rule::in(array_keys(PointRule::SOURCES))]]);
        DB::transaction(function () use ($request, $data) {
            $rule = PointRule::create($data);
            AuditLog::record($request->user(), 'point_rule.created', $rule, null, $rule->only($rule->getFillable()));
        });

        return redirect()->route('points.rules.index')->with('success', 'Aturan poin ditambahkan.');
    }

    /** The source type is fixed: past transactions are de-duplicated against it. */
    public function update(Request $request, PointRule $rule): RedirectResponse
    {
        $data = $request->validate($this->rules());
        DB::transaction(function () use ($request, $rule, $data) {
            $rule = PointRule::query()->lockForUpdate()->findOrFail($rule->id);
            $old = $rule->only(['name', 'points', 'is_active']);
            $rule->fill($data);
            if ($rule->isDirty()) {
                $changed = array_keys($rule->getDirty());
                $rule->save();
                AuditLog::record($request->user(), 'point_rule.updated', $rule, array_intersect_key($old, array_flip($changed)), $rule->only($changed));
            }
        });

        return redirect()->route('points.rules.index')->with('success', 'Aturan poin diperbarui. Transaksi lama tidak berubah.');
    }

    private function rules(): array
    {
        return ['name' => ['required', 'string', 'max:120'], 'points' => ['required', 'integer', 'between:1,1000'],
            'is_active' => ['required', 'boolean']];
    }
}
