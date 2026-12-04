<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\AuditLogWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

        $sessions = DB::table('attendance_sessions as s')
            ->join('employees as e', 'e.id', '=', 's.employee_id')
            ->leftJoin('departments as d', 'd.id', '=', 'e.department_id')
            ->leftJoin('attendance_logs as tin', 'tin.id', '=', 's.time_in_log_id')
            ->leftJoin('attendance_logs as tout', 'tout.id', '=', 's.time_out_log_id')
            ->where('s.company_id', $user->company_id)
            ->when(! $missingOnly, fn ($query) => $query->where('s.work_date', $date))
            ->when($missingOnly, fn ($query) => $query->whereNull('s.time_out_log_id'))
            ->orderByDesc('s.work_date')
            ->orderByDesc('tin.server_time')
            ->limit(100)
            ->select(
                's.public_id',
                's.work_date',
                's.status',
                's.time_out_log_id',
                'e.employee_no',
                'e.name as employee_name',
                'd.name as department_name',
                'tin.server_time as time_in',
                'tin.source as time_in_source',
                'tout.server_time as time_out',
                'tout.source as time_out_source',
            )
            ->get();

        $missingCount = DB::table('attendance_sessions')
            ->where('company_id', $user->company_id)
            ->whereNull('time_out_log_id')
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

        $session = DB::table('attendance_sessions')
            ->where('public_id', $sessionPublicId)
            ->where('company_id', $user->company_id)
            ->first();

        abort_if($session === null, 404);

        if ($session->time_out_log_id !== null) {
            return back()->withErrors([
                'time_out' => 'This session already has a recorded time-out. Scanner times cannot be edited.',
            ]);
        }

        $timeInLog = $session->time_in_log_id
            ? DB::table('attendance_logs')->where('id', $session->time_in_log_id)->first()
            : null;

        $timeOutManila = Carbon::createFromFormat(
            'Y-m-d H:i',
            $session->work_date.' '.$validated['time_out'],
            'Asia/Manila'
        );

        if ($timeInLog !== null) {
            $timeInManila = Carbon::parse($timeInLog->server_time, 'UTC')->timezone('Asia/Manila');
            if ($timeOutManila->lessThanOrEqualTo($timeInManila)) {
                return back()->withErrors([
                    'time_out' => 'Time-out must be later than the recorded time-in ('.$timeInManila->format('g:i A').').',
                ]);
            }
        }

        $timeOutUtc = $timeOutManila->copy()->utc()->format('Y-m-d H:i:s');
        $employee = Employee::query()->findOrFail($session->employee_id);

        DB::transaction(function () use ($session, $user, $timeOutUtc, $validated, $employee, $auditLogWriter): void {
            $outLogId = DB::table('attendance_logs')->insertGetId([
                'public_id' => (string) Str::ulid(),
                'company_id' => $user->company_id,
                'session_id' => $session->id,
                'employee_id' => $session->employee_id,
                'type' => 'OUT',
                'server_time' => $timeOutUtc,
                'source' => 'hr_missing_timeout',
                'created_at' => now('UTC'),
            ]);

            DB::table('attendance_corrections')->insert([
                'public_id' => (string) Str::ulid(),
                'company_id' => $user->company_id,
                'session_id' => $session->id,
                'employee_id' => $session->employee_id,
                'work_date' => $session->work_date,
                'field' => 'time_out',
                'original_value' => null,
                'new_value' => $timeOutUtc,
                'reason_code' => 'missing_timeout',
                'reason' => trim($validated['reason']),
                'status' => 'applied',
                'applied_at' => now('UTC'),
                'created_at' => now('UTC'),
                'updated_at' => now('UTC'),
            ]);

            DB::table('attendance_sessions')
                ->where('id', $session->id)
                ->update([
                    'time_out_log_id' => $outLogId,
                    'status' => 'CLOSED',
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
