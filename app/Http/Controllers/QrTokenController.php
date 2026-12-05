<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\AuditLogWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class QrTokenController extends Controller
{
    public function show(Request $request, Employee $employee): View
    {
        $this->authorize('update', $employee);

        $activeToken = $employee->qr_status === 'active' && filled($employee->qr_token_hash)
            ? (object) [
                'token_hash' => $employee->qr_token_hash,
                'issued_at' => $employee->qr_issued_at,
                'status' => $employee->qr_status,
            ]
            : null;

        return view('employees.qr', [
            'employee' => $employee,
            'activeToken' => $activeToken,
            'issuedPlainToken' => session('issued_qr_token'),
        ]);
    }

    public function issue(Request $request, Employee $employee, AuditLogWriter $auditLogWriter): RedirectResponse
    {
        $this->authorize('update', $employee);

        $actor = $request->user();
        $plainToken = Str::random(40);
        $tokenHash = hash('sha256', $plainToken);

        DB::transaction(function () use ($employee, $actor, $tokenHash, $auditLogWriter): void {
            $employee->forceFill([
                'qr_token_hash' => $tokenHash,
                'qr_status' => 'active',
                'qr_issued_at' => now('UTC'),
                'qr_revoked_at' => null,
                'qr_revoked_by' => null,
                'qr_reason' => null,
            ])->save();

            $auditLogWriter->record(
                $actor,
                'qr_token.issued',
                $employee,
                null,
                ['employee_no' => $employee->employee_no, 'status' => 'active'],
            );
        });

        return redirect()
            ->route('employees.qr.show', $employee)
            ->with('issued_qr_token', $plainToken)
            ->with('status', "New QR code issued for {$employee->name}. Print or save it now — for security, the raw token is only shown once.");
    }
}
