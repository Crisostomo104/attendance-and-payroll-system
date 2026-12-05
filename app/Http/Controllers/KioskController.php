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

        $recentScans = DB::table('attendance as a')
            ->join('employees as e', 'e.id', '=', 'a.employee_id')
            ->where('a.company_id', $user->company_id)
            ->where(function ($query): void {
                $query->where('a.time_in_source', 'scanner')
                    ->orWhere('a.time_out_source', 'scanner');
            })
            ->orderByDesc(DB::raw('COALESCE(a.scan_server_time, a.time_out_at, a.time_in_at)'))
            ->limit(8)
            ->select(
                'e.name',
                'e.employee_no',
                'a.time_in_at',
                'a.time_out_at',
                'a.time_in_source',
                'a.time_out_source',
            )
            ->get()
            ->map(function ($row): array {
                $isOut = $row->time_out_source === 'scanner' && $row->time_out_at !== null;
                $serverTime = $isOut ? $row->time_out_at : $row->time_in_at;

                return [
                    'name' => $row->name,
                    'employee_no' => $row->employee_no,
                    'type' => $isOut ? 'OUT' : 'IN',
                    'time_local' => $serverTime !== null
                        ? Carbon::parse($serverTime, 'UTC')->timezone('Asia/Manila')->format('g:i A')
                        : '—',
                ];
            });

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

        $employee = Employee::query()
            ->where('qr_token_hash', $tokenHash)
            ->where('company_id', $actor->company_id)
            ->where('qr_status', 'active')
            ->first();

        if ($employee === null) {
            return response()->json([
                'result' => 'DENIED',
                'message' => 'This QR code is invalid or has been revoked. Ask HR for a new card.',
                'time_local' => $nowManila->format('g:i:s A'),
            ], 422);
        }

        if ($employee->status->value !== 'active') {
            return response()->json([
                'result' => 'DENIED',
                'employee_name' => $employee->name,
                'message' => 'Employee profile is not active. Ask Finance or HR to activate this profile first.',
                'time_local' => $nowManila->format('g:i:s A'),
            ], 422);
        }

        $outcome = DB::transaction(function () use ($employee, $actor, $nowUtc, $nowManila, $tokenHash, $auditLogWriter): array {
            Employee::query()->whereKey($employee->getKey())->lockForUpdate()->first();

            $lastScan = DB::table('attendance')
                ->where('employee_id', $employee->getKey())
                ->whereNotNull('scan_server_time')
                ->orderByDesc('scan_server_time')
                ->first();

            if ($lastScan !== null) {
                $lastTime = Carbon::parse($lastScan->scan_server_time, 'UTC');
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

            $openRecord = DB::table('attendance')
                ->where('employee_id', $employee->getKey())
                ->where('status', 'OPEN')
                ->orderByDesc('work_date')
                ->first();

            if ($openRecord !== null && $openRecord->time_in_at !== null) {
                $timeInCarbon = Carbon::parse($openRecord->time_in_at, 'UTC');

                if ($timeInCarbon->diffInHours($nowUtc) >= self::MAX_SESSION_HOURS) {
                    DB::table('attendance')
                        ->where('id', $openRecord->id)
                        ->update([
                            'status' => 'STALE',
                            'updated_at' => $nowUtc,
                        ]);
                    $openRecord = null;
                }
            }

            $scanTime = $nowUtc->format('Y-m-d H:i:s');

            if ($openRecord === null) {
                $workDate = $nowManila->toDateString();

                DB::table('attendance')->insert([
                    'public_id' => (string) Str::ulid(),
                    'company_id' => $employee->company_id,
                    'employee_id' => $employee->getKey(),
                    'work_date' => $workDate,
                    'shift_id' => $employee->shift_id,
                    'shift_name' => $employee->shift_name,
                    'status' => 'OPEN',
                    'time_in_at' => $scanTime,
                    'time_in_source' => 'scanner',
                    'time_in_kiosk_at' => $scanTime,
                    'scan_token_hash' => $tokenHash,
                    'scan_result' => 'IN',
                    'scan_nonce' => Str::random(24),
                    'scan_server_time' => $scanTime,
                    'created_at' => $nowUtc,
                    'updated_at' => $nowUtc,
                ]);

                $auditLogWriter->record(
                    $actor,
                    'attendance.scanned_in',
                    $employee,
                    null,
                    ['work_date' => $workDate, 'time_in' => $scanTime],
                );

                return [
                    'result' => 'IN',
                    'employee_name' => $employee->name,
                    'employee_no' => $employee->employee_no,
                    'time_local' => $nowManila->format('g:i A'),
                    'message' => 'Timed in at '.$nowManila->format('g:i A').'. Good morning!',
                ];
            }

            DB::table('attendance')
                ->where('id', $openRecord->id)
                ->update([
                    'time_out_at' => $scanTime,
                    'time_out_source' => 'scanner',
                    'time_out_kiosk_at' => $scanTime,
                    'status' => 'CLOSED',
                    'scan_token_hash' => $tokenHash,
                    'scan_result' => 'OUT',
                    'scan_nonce' => Str::random(24),
                    'scan_server_time' => $scanTime,
                    'updated_at' => $nowUtc,
                ]);

            $auditLogWriter->record(
                $actor,
                'attendance.scanned_out',
                $employee,
                null,
                ['work_date' => $openRecord->work_date, 'time_out' => $scanTime],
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
