<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\User;
use App\Services\AuditLogWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $employee = Employee::query()
            ->with(['department', 'position'])
            ->where('company_id', $user->company_id)
            ->where('user_id', $user->getKey())
            ->first();

        $latestIdRequest = DB::table('id_card_requests')
            ->where('user_id', $user->getKey())
            ->orderByDesc('created_at')
            ->first();

        return view('employees.self-profile', [
            'user' => $user,
            'employee' => $employee,
            'latestIdRequest' => $latestIdRequest,
        ]);
    }

    public function update(Request $request, AuditLogWriter $auditLogWriter): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:40'],
            'birthdate' => ['required', 'date', 'before_or_equal:today'],
            'address' => ['nullable', 'string', 'max:1000'],
            'id_photo' => [
                $user->hasIdPhoto() ? 'nullable' : 'required',
                'file',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ]);

        if ($request->hasFile('id_photo')) {
            if ($user->id_photo_path && Storage::disk('local')->exists($user->id_photo_path)) {
                Storage::disk('local')->delete($user->id_photo_path);
            }
            $path = $request->file('id_photo')->store('id-photos', 'local');
            $user->id_photo_path = $path;
        }

        $user->phone = trim($validated['phone']);
        $user->birthdate = $validated['birthdate'];
        $user->address = filled($validated['address'] ?? null) ? trim((string) $validated['address']) : null;
        $user->profile_completed_at = now('UTC');
        $user->save();

        $auditLogWriter->record(
            $user,
            'user.profile_updated',
            $user,
            null,
            ['has_id_photo' => $user->hasIdPhoto(), 'profile_completed' => true],
        );

        return redirect()
            ->route('employees.self-profile')
            ->with('status', 'Your profile and ID photo have been saved.');
    }

    public function photo(Request $request, User $user): Response
    {
        $actor = $request->user();
        $isOwner = (string) $actor->getKey() === (string) $user->getKey();
        $isHrSameCompany = ($actor->hasRole('hr_officer') || $actor->can('create', Employee::class))
            && (string) $actor->company_id === (string) $user->company_id;

        abort_unless($isOwner || $isHrSameCompany, 403);
        abort_unless($user->id_photo_path && Storage::disk('local')->exists($user->id_photo_path), 404);

        return Storage::disk('local')->response($user->id_photo_path);
    }

    public function destroyPhoto(Request $request, AuditLogWriter $auditLogWriter): RedirectResponse
    {
        $user = $request->user();

        if ($user->id_photo_path && Storage::disk('local')->exists($user->id_photo_path)) {
            Storage::disk('local')->delete($user->id_photo_path);
        }

        $user->id_photo_path = null;
        $user->profile_completed_at = null;
        $user->save();

        $auditLogWriter->record(
            $user,
            'user.id_photo_removed',
            $user,
            null,
            ['has_id_photo' => false],
        );

        return redirect()
            ->route('employees.self-profile')
            ->with('status', 'ID photo removed. Please upload a new photo to verify your profile.');
    }

    public function requestId(Request $request, AuditLogWriter $auditLogWriter): RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasCompleteProfile()) {
            return redirect()
                ->route('employees.self-profile')
                ->withErrors(['id_request' => 'Please complete your profile and upload an ID photo before requesting a Company ID.']);
        }

        $hasPending = DB::table('id_card_requests')
            ->where('user_id', $user->getKey())
            ->where('status', 'pending')
            ->exists();

        if ($hasPending) {
            return redirect()
                ->route('employees.self-profile')
                ->withErrors(['id_request' => 'You already have a pending Company ID request.']);
        }

        $validated = $request->validate([
            'request_type' => ['nullable', 'in:new,replacement'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $employee = Employee::query()
            ->where('company_id', $user->company_id)
            ->where('user_id', $user->getKey())
            ->where('status', 'active')
            ->first();

        DB::table('id_card_requests')->insert([
            'public_id' => (string) Str::ulid(),
            'company_id' => $user->company_id,
            'user_id' => $user->getKey(),
            'employee_id' => $employee?->getKey(),
            'request_type' => $validated['request_type'] ?? 'new',
            'status' => 'pending',
            'reason' => filled($validated['reason'] ?? null) ? trim((string) $validated['reason']) : null,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        $auditLogWriter->record(
            $user,
            'id_card.requested',
            $user,
            null,
            ['request_type' => $validated['request_type'] ?? 'new'],
        );

        return redirect()
            ->route('employees.self-profile')
            ->with('status', 'Company ID request submitted to HR.');
    }
}
