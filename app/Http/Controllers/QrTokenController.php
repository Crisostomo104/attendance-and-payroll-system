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
        $employee->load(['department', 'position']);

        $activeToken = DB::table('qr_tokens')
            ->where('employee_id', $employee->getKey())
            ->where('status', 'active')
            ->orderByDesc('issued_at')
            ->first();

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
            DB::table('qr_tokens')
                ->where('employee_id', $employee->getKey())
                ->where('status', 'active')
                ->update([
                    'status' => 'revoked',
                    'revoked_at' => now('UTC'),
                    'revoked_by' => $actor->getKey(),
                    'reason' => 'Rotated by HR',
                    'updated_at' => now('UTC'),
                ]);

            DB::table('qr_tokens')->insert([
                'public_id' => (string) Str::ulid(),
                'company_id' => $actor->company_id,
                'employee_id' => $employee->getKey(),
                'token_hash' => $tokenHash,
                'status' => 'active',
                'issued_at' => now('UTC'),
                'created_at' => now('UTC'),
                'updated_at' => now('UTC'),
            ]);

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
