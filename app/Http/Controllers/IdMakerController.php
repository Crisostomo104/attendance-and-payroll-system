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
                'e.department_name',
                'e.position_name',
            )
            ->get();

        $companyUsers = User::query()
            ->with(['employee', 'roles'])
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

        $user->load(['employee', 'roles']);

        $activeToken = $user->employee && $user->employee->qr_status === 'active' && filled($user->employee->qr_token_hash)
            ? (object) [
                'token_hash' => $user->employee->qr_token_hash,
                'issued_at' => $user->employee->qr_issued_at,
                'status' => $user->employee->qr_status,
            ]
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
                $user->employee->forceFill([
                    'qr_token_hash' => $tokenHash,
                    'qr_status' => 'active',
                    'qr_issued_at' => now('UTC'),
                    'qr_revoked_at' => null,
                    'qr_revoked_by' => null,
                    'qr_reason' => null,
                ])->save();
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
