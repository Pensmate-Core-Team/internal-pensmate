<?php

namespace App\Http\Controllers;

use App\Models\AttendanceSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $admin = $request->user()->isAdmin();
        if ($request->query->has('qr')) {
            $code = $request->query->all()['qr'];
            $redirect = redirect()->route('attendance.index')->header('Referrer-Policy', 'no-referrer');

            if (! $admin && is_string($code) && preg_match('/\A[A-Z0-9]{8}\z/', $code)) {
                $redirect->with('attendance_qr_code', $code);
            }

            return $redirect;
        }

        $active = $admin ? AttendanceSession::query()->open()->latest('id')->first() : null;
        $history = DB::table('attendance_check_ins')
            ->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_check_ins.attendance_session_id')
            ->join('users', 'users.id', '=', 'attendance_check_ins.user_id')
            ->when(! $admin, fn ($query) => $query->where('attendance_check_ins.user_id', $request->user()->id))
            ->orderByDesc('attendance_check_ins.id')
            ->paginate(20, ['users.name', 'attendance_check_ins.created_at', 'attendance_sessions.id as session_id']);

        return view('attendance.index', compact('admin', 'active', 'history'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        DB::transaction(function () use ($request) {
            AttendanceSession::query()->whereNull('closed_at')->update(['closed_at' => now()]);
            AttendanceSession::create([
                'code' => Str::upper(Str::random(8)),
                'created_by' => $request->user()->id,
                'expires_at' => now()->addMinutes(10),
            ]);
        }, 3);

        return back()->with('success', 'Kode absensi tersedia selama 10 menit.');
    }

    public function close(Request $request, AttendanceSession $attendanceSession): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        AttendanceSession::query()->whereKey($attendanceSession->id)->whereNull('closed_at')
            ->update(['closed_at' => now()]);

        return back()->with('success', 'Sesi absensi ditutup.');
    }

    public function checkIn(Request $request): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['member', 'coordinator'], true), 403);

        $validated = $request->validate(['code' => ['required', 'string', 'alpha_num:ascii', 'size:8']]);

        DB::transaction(function () use ($request, $validated) {
            $session = AttendanceSession::query()->open()->where('code', Str::upper($validated['code']))
                ->lockForUpdate()->first();

            if (! $session || $session->expires_at->isPast()) {
                throw ValidationException::withMessages(['code' => 'Kode salah atau sesi sudah berakhir.']);
            }

            $added = DB::table('attendance_check_ins')->insertOrIgnore([
                'attendance_session_id' => $session->id,
                'user_id' => $request->user()->id,
                'created_at' => now(),
            ]);

            if (! $added) {
                throw ValidationException::withMessages(['code' => 'Kamu sudah absen di sesi ini.']);
            }
        }, 3);

        return back()->with('success', 'Absensi berhasil dicatat.');
    }
}
