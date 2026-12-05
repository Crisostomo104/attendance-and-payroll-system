<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProfileAndIdMakerTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_four_roles_can_open_and_complete_my_profile_with_private_photo(): void
    {
        Storage::fake('local');
        $this->seed(RolePermissionSeeder::class);
        $companyId = (string) Str::ulid();

        foreach (['employee', 'hr_officer', 'finance_approver', 'system_admin'] as $role) {
            $user = $this->createUserWithRole($role, $companyId);

            $this->actingAs($user)
                ->get(route('employees.self-profile'))
                ->assertOk()
                ->assertSee('Profile setup required')
                ->assertSee('SETUP');

            $pngContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

            $this->actingAs($user)
                ->put(route('profile.update'), [
                    'phone' => '0917-123-4567',
                    'birthdate' => '1996-05-15',
                    'address' => 'Manila',
                    'id_photo' => UploadedFile::fake()->createWithContent('id.png', $pngContent),
                ])
                ->assertRedirect(route('employees.self-profile'));

            $user->refresh();
            $this->assertTrue($user->hasCompleteProfile());
            $this->assertSame('0917-123-4567', $user->phone);
            Storage::disk('local')->assertExists($user->id_photo_path);
        }
    }

    public function test_profile_phone_requires_eleven_ascii_digits_in_the_display_format(): void
    {
        Storage::fake('local');
        $this->seed(RolePermissionSeeder::class);
        $user = $this->createUserWithRole('employee', (string) Str::ulid());
        $pngContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgWJ9awAAAABJRU5ErkJggg==');

        foreach (['09171234567', '09AB-123-4567', '0917-12-4567', '０９１７-123-4567', '0812-345-6789'] as $phone) {
            $this->actingAs($user)
                ->put(route('profile.update'), [
                    'phone' => $phone,
                    'birthdate' => '1996-05-15',
                    'id_photo' => UploadedFile::fake()->createWithContent('id.png', $pngContent),
                ])
                ->assertSessionHasErrors('phone');
        }
    }

    public function test_user_must_have_id_photo_to_request_and_receive_id_card_from_hr(): void
    {
        Storage::fake('local');
        $this->seed(RolePermissionSeeder::class);
        $companyId = (string) Str::ulid();

        $hr = $this->createUserWithRole('hr_officer', $companyId);
        $finance = $this->createUserWithRole('finance_approver', $companyId);
        $employeeUser = $this->createUserWithRole('employee', $companyId);
        $otherEmployee = $this->createUserWithRole('employee', $companyId);

        $employee = Employee::query()->create([
            'company_id' => $companyId,
            'employee_no' => 'PT-4001',
            'user_id' => $employeeUser->getKey(),
            'name' => 'CRUZ, JUAN M.',
            'birthdate' => '1995-01-10',
            'contact' => '09178889999',
            'address' => 'Pasig',
            'employment_type' => 'regular',
            'hire_date' => '2025-01-01',
            'status' => 'active',
            'created_by' => $hr->getKey(),
            'activated_by' => $finance->getKey(),
        ]);

        DB::table('employees')->where('id', $employee->getKey())->update([
            'department_name' => 'OPERATIONS',
            'position_name' => 'SPECIALIST',
        ]);

        // Blocked before uploading photo
        $this->actingAs($employeeUser)
            ->post(route('profile.id-request'))
            ->assertSessionHasErrors('id_request');

        $this->actingAs($hr)
            ->post(route('id-maker.issue', $employeeUser))
            ->assertSessionHasErrors('id_photo');

        $pngContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        // Upload photo & complete profile
        $this->actingAs($employeeUser)
            ->put(route('profile.update'), [
                'phone' => '0917-888-9999',
                'birthdate' => '1995-01-10',
                'id_photo' => UploadedFile::fake()->createWithContent('juan.png', $pngContent),
            ])
            ->assertRedirect(route('employees.self-profile'));

        // Private photo authorization check
        $this->actingAs($employeeUser)->get(route('profile.photo', $employeeUser))->assertOk();
        $this->actingAs($hr)->get(route('profile.photo', $employeeUser))->assertOk();
        $this->actingAs($otherEmployee)->get(route('profile.photo', $employeeUser))->assertForbidden();

        // Request Company ID
        $this->actingAs($employeeUser)
            ->post(route('profile.id-request'), ['request_type' => 'new'])
            ->assertRedirect(route('employees.self-profile'));

        $this->assertDatabaseHas('id_card_requests', [
            'user_id' => $employeeUser->getKey(),
            'status' => 'pending',
        ]);

        // HR generates & issues ID card
        $this->actingAs($hr)
            ->post(route('id-maker.issue', $employeeUser))
            ->assertRedirect(route('id-maker.show', $employeeUser))
            ->assertSessionHas('issued_id_qr_token');

        $issuedToken = session('issued_id_qr_token');

        $this->assertDatabaseHas('id_card_requests', [
            'user_id' => $employeeUser->getKey(),
            'status' => 'issued',
        ]);
        $this->assertDatabaseHas('employees', [
            'id' => $employee->getKey(),
            'qr_token_hash' => hash('sha256', $issuedToken),
            'qr_status' => 'active',
        ]);
    }

    public function test_authenticated_workspace_has_inactivity_modal_and_session_ping(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->post(route('session.ping'))->assertRedirect(route('login'));

        $user = $this->createUserWithRole('employee', (string) Str::ulid());

        $this->actingAs($user)
            ->post(route('session.ping'))
            ->assertNoContent();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-session-timeout-dialog', false)
            ->assertSee('Keep Logged In');
    }

    private function createUserWithRole(string $role, string $companyId): User
    {
        $user = User::factory()->create(['company_id' => $companyId]);
        $user->assignRole($role);

        return $user;
    }
}
