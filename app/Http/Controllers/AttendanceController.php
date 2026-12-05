<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\AuditLogWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->hasRole('hr_officer') || $user->can('create', Employee::class), 403);

        $todayManila = now('Asia/Manila')->toDateString();
        $date = $request->query('date', $todayManila);
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date)) {
            $date = $todayManila;
        }
        $missingOnly = $request->boolean('missing_only');

        $sessions = DB::table('attendance as a')
            ->join('employees as e', 'e.id', '=', 'a.employee_id')
            ->where('a.company_id', $user->company_id)
            ->when(! $missingOnly, fn ($query) => $query->where('a.work_date', $date))
            ->when($missingOnly, fn ($query) => $query->whereNull('a.time_out_at'))
            ->orderByDesc('a.work_date')
            ->orderByDesc('a.time_in_at')
            ->limit(100)
            ->select(
                'a.public_id',
                'a.work_date',
                'a.status',
                'a.time_in_at',
                'a.time_out_at',
                'a.time_in_at as time_in',
                'a.time_out_at as time_out',
                'a.time_in_source',
                'a.time_out_source',
                'e.employee_no',
                'e.name as employee_name',
                'e.department_name',
            )
            ->get();

        $missingCount = DB::table('attendance')
            ->where('company_id', $user->company_id)
            ->whereNull('time_out_at')
            ->count();

        return view('attendance.index', [
            'sessions' => $sessions,
            'date' => $date,
            'missingOnly' => $missingOnly,
            'missingCount' => $missingCount,
        ]);
    }

    public function fillMissingTimeOut(
        Request $request,
        string $sessionPublicId,
        AuditLogWriter $auditLogWriter,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user->hasRole('hr_officer') || $user->can('create', Employee::class), 403);

        $validated = $request->validate([
            'time_out' => ['required', 'date_format:H:i'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $session = DB::table('attendance')
            ->where('public_id', $sessionPublicId)
            ->where('company_id', $user->company_id)
            ->first();

        abort_if($session === null, 404);

        if ($session->time_out_at !== null) {
            return back()->withErrors([
                'time_out' => 'This attendance record already has a recorded time-out. Scanner times cannot be edited.',
            ]);
        }

        $timeOutManila = Carbon::createFromFormat(
            'Y-m-d H:i',
            $session->work_date.' '.$validated['time_out'],
            'Asia/Manila'
        );

        if ($session->time_in_at !== null) {
            $timeInManila = Carbon::parse($session->time_in_at, 'UTC')->timezone('Asia/Manila');
            if ($timeOutManila->lessThanOrEqualTo($timeInManila)) {
                return back()->withErrors([
                    'time_out' => 'Time-out must be later than the recorded time-in ('.$timeInManila->format('g:i A').').',
                ]);
            }
        }

        $timeOutUtc = $timeOutManila->copy()->utc()->format('Y-m-d H:i:s');
        $employee = Employee::query()->findOrFail($session->employee_id);

        DB::transaction(function () use ($session, $user, $timeOutUtc, $validated, $employee, $auditLogWriter): void {
            DB::table('attendance')
                ->where('id', $session->id)
                ->update([
                    'time_out_at' => $timeOutUtc,
                    'time_out_source' => 'hr_missing_timeout',
                    'time_out_kiosk_at' => null,
                    'status' => 'CORRECTED',
                    'correction_field' => 'time_out',
                    'correction_original' => null,
                    'correction_new' => $timeOutUtc,
                    'correction_reason_code' => 'missing_timeout',
                    'correction_reason' => trim($validated['reason']),
                    'correction_status' => 'applied',
                    'correction_applied_at' => now('UTC'),
                    'correction_requested_by' => $user->getKey(),
                    'updated_at' => now('UTC'),
                ]);

            $auditLogWriter->record(
                $user,
                'attendance.missing_timeout_recorded',
                $employee,
                ['session_public_id' => $session->public_id, 'time_out' => null],
                ['session_public_id' => $session->public_id, 'time_out' => $timeOutUtc, 'reason' => trim($validated['reason'])],
            );
        });

        return back()->with('status', "Missing time-out recorded for {$employee->name}.");
    }
}
