<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\User;
use App\Services\AuditLogWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class IdMakerController extends Controller
{
    public function index(Request $request): View
    {
        $actor = $request->user();
        abort_unless($actor->hasRole('hr_officer') || $actor->can('create', Employee::class), 403);

        $pendingRequests = DB::table('id_card_requests as r')
            ->join('users as u', 'u.id', '=', 'r.user_id')
            ->leftJoin('employees as e', 'e.id', '=', 'r.employee_id')
            ->leftJoin('departments as d', 'd.id', '=', 'e.department_id')
            ->leftJoin('positions as p', 'p.id', '=', 'e.position_id')
            ->where('r.company_id', $actor->company_id)
            ->where('r.status', 'pending')
            ->orderByDesc('r.created_at')
            ->select(
                'r.public_id as request_public_id',
                'r.request_type',
                'r.reason',
                'r.created_at',
                'u.public_id as user_public_id',
                'u.name',
                'u.email',
                'u.id_photo_path',
                'e.employee_no',
                'd.name as department_name',
                'p.name as position_name',
            )
            ->get();

        $companyUsers = User::query()
            ->with(['employee.department', 'employee.position', 'roles'])
            ->where('company_id', $actor->company_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('id-maker.index', compact('pendingRequests', 'companyUsers'));
    }

    public function show(Request $request, User $user): View
    {
        $actor = $request->user();
        abort_unless($actor->hasRole('hr_officer') || $actor->can('create', Employee::class), 403);
        abort_unless((string) $user->company_id === (string) $actor->company_id, 403);

        $user->load(['employee.department', 'employee.position', 'roles']);

        $activeToken = $user->employee
            ? DB::table('qr_tokens')
                ->where('employee_id', $user->employee->getKey())
                ->where('status', 'active')
                ->orderByDesc('issued_at')
                ->first()
            : null;

        return view('id-maker.show', [
            'targetUser' => $user,
            'employee' => $user->employee,
            'activeToken' => $activeToken,
            'issuedPlainToken' => session('issued_id_qr_token'),
        ]);
    }

    public function issue(Request $request, User $user, AuditLogWriter $auditLogWriter): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->hasRole('hr_officer') || $actor->can('create', Employee::class), 403);
        abort_unless((string) $user->company_id === (string) $actor->company_id, 403);

        if (! $user->hasIdPhoto()) {
            return redirect()
                ->route('id-maker.show', $user)
                ->withErrors(['id_photo' => 'This user must upload an ID photo in My Profile before an ID card can be generated.']);
        }

        $user->load('employee');
        $plainToken = Str::random(40);
        $tokenHash = hash('sha256', $plainToken);

        DB::transaction(function () use ($user, $actor, $tokenHash, $auditLogWriter): void {
            if ($user->employee) {
                DB::table('qr_tokens')
                    ->where('employee_id', $user->employee->getKey())
                    ->where('status', 'active')
                    ->update([
                        'status' => 'revoked',
                        'revoked_at' => now('UTC'),
                        'revoked_by' => $actor->getKey(),
                        'reason' => 'Issued via ID Maker',
                        'updated_at' => now('UTC'),
                    ]);

                DB::table('qr_tokens')->insert([
                    'public_id' => (string) Str::ulid(),
                    'company_id' => $actor->company_id,
                    'employee_id' => $user->employee->getKey(),
                    'token_hash' => $tokenHash,
                    'status' => 'active',
                    'issued_at' => now('UTC'),
                    'created_at' => now('UTC'),
                    'updated_at' => now('UTC'),
                ]);
            }

            DB::table('id_card_requests')
                ->where('user_id', $user->getKey())
                ->where('status', 'pending')
                ->update([
                    'status' => 'issued',
                    'processed_by' => $actor->getKey(),
                    'processed_at' => now('UTC'),
                    'updated_at' => now('UTC'),
                ]);

            $auditLogWriter->record(
                $actor,
                'id_card.issued',
                $user,
                null,
                ['target_email' => $user->email, 'employee_no' => $user->employee?->employee_no],
            );
        });

        return redirect()
            ->route('id-maker.show', $user)
            ->with('issued_id_qr_token', $plainToken)
            ->with('status', "Company ID generated for {$user->name}. Print the front and back card below.");
    }
}
