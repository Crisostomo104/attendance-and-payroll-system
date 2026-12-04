<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\AuditLogWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KioskController extends Controller
{
    private const COOLDOWN_SECONDS = 60;

    private const MAX_SESSION_HOURS = 16;

    public function show(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->hasRole('hr_officer') || $user->can('create', Employee::class), 403);

        $recentScans = DB::table('attendance_logs as l')
            ->join('employees as e', 'e.id', '=', 'l.employee_id')
            ->where('l.company_id', $user->company_id)
            ->where('l.source', 'scanner')
            ->orderByDesc('l.server_time')
            ->limit(8)
            ->select('e.name', 'e.employee_no', 'l.type', 'l.server_time')
            ->get()
            ->map(fn ($row) => [
                'name' => $row->name,
                'employee_no' => $row->employee_no,
                'type' => $row->type,
                'time_local' => Carbon::parse($row->server_time, 'UTC')->timezone('Asia/Manila')->format('g:i A'),
            ]);

        return view('kiosk.show', compact('recentScans'));
    }

    public function scan(Request $request, AuditLogWriter $auditLogWriter): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor->hasRole('hr_officer') || $actor->can('create', Employee::class), 403);

        $validated = $request->validate([
            'token' => ['required', 'string', 'min:16', 'max:128'],
        ]);

        $tokenHash = hash('sha256', trim($validated['token']));
        $nowUtc = now('UTC');
        $nowManila = $nowUtc->copy()->timezone('Asia/Manila');

        $qr = DB::table('qr_tokens')
            ->where('token_hash', $tokenHash)
            ->where('company_id', $actor->company_id)
            ->where('status', 'active')
            ->first();

        if ($qr === null) {
            return response()->json([
                'result' => 'DENIED',
                'message' => 'This QR code is invalid or has been revoked. Ask HR for a new card.',
                'time_local' => $nowManila->format('g:i:s A'),
            ], 422);
        }

        $employee = Employee::query()->find($qr->employee_id);

        if (! $employee || $employee->status->value !== 'active') {
            return response()->json([
                'result' => 'DENIED',
                'employee_name' => $employee?->name,
                'message' => 'Employee profile is not active. Ask Finance or HR to activate this profile first.',
                'time_local' => $nowManila->format('g:i:s A'),
            ], 422);
        }

        $outcome = DB::transaction(function () use ($employee, $actor, $nowUtc, $nowManila, $auditLogWriter): array {
            Employee::query()->whereKey($employee->getKey())->lockForUpdate()->first();

            $lastLog = DB::table('attendance_logs')
                ->where('employee_id', $employee->getKey())
                ->orderByDesc('server_time')
                ->first();

            if ($lastLog !== null) {
                $lastTime = Carbon::parse($lastLog->server_time, 'UTC');
                if ($nowUtc->diffInSeconds($lastTime, true) < self::COOLDOWN_SECONDS) {
                    return [
                        'result' => 'DUPLICATE',
                        'employee_name' => $employee->name,
                        'employee_no' => $employee->employee_no,
                        'time_local' => $nowManila->format('g:i:s A'),
                        'message' => 'Already scanned a moment ago.',
                    ];
                }
            }

            $openSession = DB::table('attendance_sessions')
                ->where('employee_id', $employee->getKey())
                ->where('status', 'OPEN')
                ->first();

            if ($openSession !== null && $openSession->time_in_log_id !== null) {
                $timeInLog = DB::table('attendance_logs')->where('id', $openSession->time_in_log_id)->first();
                $timeInCarbon = $timeInLog ? Carbon::parse($timeInLog->server_time, 'UTC') : $nowUtc;

                if ($timeInCarbon->diffInHours($nowUtc) >= self::MAX_SESSION_HOURS) {
                    DB::table('attendance_sessions')
                        ->where('id', $openSession->id)
                        ->update([
                            'status' => 'STALE',
                            'updated_at' => $nowUtc,
                        ]);
                    $openSession = null;
                }
            }

            if ($openSession === null) {
                $workDate = $nowManila->toDateString();
                $sessionId = DB::table('attendance_sessions')->insertGetId([
                    'public_id' => (string) Str::ulid(),
                    'company_id' => $employee->company_id,
                    'employee_id' => $employee->getKey(),
                    'status' => 'OPEN',
                    'work_date' => $workDate,
                    'created_at' => $nowUtc,
                    'updated_at' => $nowUtc,
                ]);

                $logId = DB::table('attendance_logs')->insertGetId([
                    'public_id' => (string) Str::ulid(),
                    'company_id' => $employee->company_id,
                    'session_id' => $sessionId,
                    'employee_id' => $employee->getKey(),
                    'type' => 'IN',
                    'server_time' => $nowUtc->format('Y-m-d H:i:s'),
                    'kiosk_time' => $nowUtc->format('Y-m-d H:i:s'),
                    'source' => 'scanner',
                    'created_at' => $nowUtc,
                ]);

                DB::table('attendance_sessions')
                    ->where('id', $sessionId)
                    ->update(['time_in_log_id' => $logId]);

                $auditLogWriter->record(
                    $actor,
                    'attendance.scanned_in',
                    $employee,
                    null,
                    ['work_date' => $workDate, 'time_in' => $nowUtc->format('Y-m-d H:i:s')],
                );

                return [
                    'result' => 'IN',
                    'employee_name' => $employee->name,
                    'employee_no' => $employee->employee_no,
                    'time_local' => $nowManila->format('g:i A'),
                    'message' => 'Timed in at '.$nowManila->format('g:i A').'. Good morning!',
                ];
            }

            $outLogId = DB::table('attendance_logs')->insertGetId([
                'public_id' => (string) Str::ulid(),
                'company_id' => $employee->company_id,
                'session_id' => $openSession->id,
                'employee_id' => $employee->getKey(),
                'type' => 'OUT',
                'server_time' => $nowUtc->format('Y-m-d H:i:s'),
                'kiosk_time' => $nowUtc->format('Y-m-d H:i:s'),
                'source' => 'scanner',
                'created_at' => $nowUtc,
            ]);

            DB::table('attendance_sessions')
                ->where('id', $openSession->id)
                ->update([
                    'time_out_log_id' => $outLogId,
                    'status' => 'CLOSED',
                    'updated_at' => $nowUtc,
                ]);

            $auditLogWriter->record(
                $actor,
                'attendance.scanned_out',
                $employee,
                null,
                ['work_date' => $openSession->work_date, 'time_out' => $nowUtc->format('Y-m-d H:i:s')],
            );

            return [
                'result' => 'OUT',
                'employee_name' => $employee->name,
                'employee_no' => $employee->employee_no,
                'time_local' => $nowManila->format('g:i A'),
                'message' => 'Timed out at '.$nowManila->format('g:i A').'. See you tomorrow!',
            ];
        });

        return response()->json($outcome);
    }
}
