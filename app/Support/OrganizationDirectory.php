<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

/**
 * Departments and positions no longer have their own tables in the
 * consolidated PayTrust schema. Their distinct values are derived from the
 * employees table; values that have not been assigned to an employee yet are
 * kept in the user's session so the existing management screens still work.
 */
final class OrganizationDirectory
{
    private const SESSION_KEY = 'paytrust.organization';

    public static function departments(?string $companyId): Collection
    {
        $positions = self::positions($companyId);

        $rows = self::employeeDepartments($companyId)
            ->concat(self::registry($companyId)['departments']);

        $departments = $rows
            ->groupBy(fn (object $row): string => Str::lower((string) $row->name))
            ->map(function (Collection $group) use ($positions) {
                $first = $group->first();

                return (object) [
                    'name' => $first->name,
                    'public_id' => $group->pluck('public_id')->filter()->first() ?: (string) Str::ulid(),
                    'parent_id' => $first->parent_id ?? null,
                    'employees_count' => (int) $group->sum('employees_count'),
                    'positions' => $positions
                        ->filter(fn (object $position): bool => Str::lower((string) $position->department_name) === Str::lower((string) $first->name))
                        ->values(),
                ];
            })
            ->sortBy('name')
            ->values();

        return $departments;
    }

    public static function positions(?string $companyId): Collection
    {
        return self::employeePositions($companyId)
            ->concat(self::registry($companyId)['positions'])
            ->groupBy(fn (object $row): string => Str::lower((string) $row->department_name).'|'.Str::lower((string) $row->name))
            ->map(fn (Collection $group) => (object) [
                'name' => $group->first()->name,
                'public_id' => $group->pluck('public_id')->filter()->first() ?: (string) Str::ulid(),
                'department_name' => $group->first()->department_name,
                'employees_count' => (int) $group->sum('employees_count'),
            ])
            ->sortBy('name')
            ->values();
    }

    public static function findDepartment(?string $companyId, string $publicId): ?object
    {
        return self::departments($companyId)->first(
            fn (object $department): bool => (string) $department->public_id === $publicId
        );
    }

    public static function findPosition(?string $companyId, string $publicId): ?object
    {
        return self::positions($companyId)->first(
            fn (object $position): bool => (string) $position->public_id === $publicId
        );
    }

    public static function addDepartment(?string $companyId, string $name): object
    {
        $registry = self::registry($companyId);

        $entry = [
            'public_id' => (string) Str::ulid(),
            'name' => $name,
            'parent_id' => null,
            'employees_count' => 0,
        ];

        $registry['departments'][] = $entry;
        self::saveRegistry($companyId, $registry);

        return (object) $entry;
    }

    public static function addPosition(?string $companyId, string $departmentName, string $name): object
    {
        $registry = self::registry($companyId);

        $entry = [
            'public_id' => (string) Str::ulid(),
            'name' => $name,
            'department_name' => $departmentName,
            'employees_count' => 0,
        ];

        $registry['positions'][] = $entry;
        self::saveRegistry($companyId, $registry);

        return (object) $entry;
    }

    public static function removeDepartment(?string $companyId, string $publicId): void
    {
        $registry = self::registry($companyId);
        $department = collect($registry['departments'])->first(
            fn (array $entry): bool => (string) $entry['public_id'] === $publicId
        );

        $registry['departments'] = collect($registry['departments'])
            ->reject(fn (array $entry): bool => (string) $entry['public_id'] === $publicId)
            ->values()
            ->all();

        if ($department !== null) {
            $registry['positions'] = collect($registry['positions'])
                ->reject(fn (array $entry): bool => Str::lower((string) $entry['department_name']) === Str::lower((string) $department['name']))
                ->values()
                ->all();
        }

        self::saveRegistry($companyId, $registry);
    }

    public static function removePosition(?string $companyId, string $publicId): void
    {
        $registry = self::registry($companyId);
        $registry['positions'] = collect($registry['positions'])
            ->reject(fn (array $entry): bool => (string) $entry['public_id'] === $publicId)
            ->values()
            ->all();

        self::saveRegistry($companyId, $registry);
    }

    public static function hasDepartment(?string $companyId, string $name): bool
    {
        return self::departments($companyId)->contains(
            fn (object $department): bool => Str::lower((string) $department->name) === Str::lower($name)
        );
    }

    public static function hasPosition(?string $companyId, string $departmentName, string $name): bool
    {
        return self::positions($companyId)->contains(
            fn (object $position): bool => Str::lower((string) $position->department_name) === Str::lower($departmentName)
                && Str::lower((string) $position->name) === Str::lower($name)
        );
    }

    private static function employeeDepartments(?string $companyId): Collection
    {
        return DB::table('employees')
            ->when(
                $companyId !== null,
                fn ($query) => $query->where('company_id', $companyId),
                fn ($query) => $query->whereNull('company_id'),
            )
            ->whereNotNull('department_name')
            ->selectRaw('department_name as name, MAX(department_public_id) as public_id, MAX(department_parent_id) as parent_id, COUNT(*) as employees_count')
            ->groupBy('department_name')
            ->orderBy('department_name')
            ->get();
    }

    private static function employeePositions(?string $companyId): Collection
    {
        return DB::table('employees')
            ->when(
                $companyId !== null,
                fn ($query) => $query->where('company_id', $companyId),
                fn ($query) => $query->whereNull('company_id'),
            )
            ->whereNotNull('position_name')
            ->selectRaw('department_name, position_name as name, MAX(position_public_id) as public_id, COUNT(*) as employees_count')
            ->groupBy('department_name', 'position_name')
            ->orderBy('position_name')
            ->get();
    }

    private static function registry(?string $companyId): array
    {
        $all = Session::get(self::SESSION_KEY, []);
        $key = self::scopeKey($companyId);

        return [
            'departments' => $all[$key]['departments'] ?? [],
            'positions' => $all[$key]['positions'] ?? [],
        ];
    }

    private static function saveRegistry(?string $companyId, array $registry): void
    {
        $all = Session::get(self::SESSION_KEY, []);
        $all[self::scopeKey($companyId)] = $registry;
        Session::put(self::SESSION_KEY, $all);
    }

    private static function scopeKey(?string $companyId): string
    {
        return $companyId ?? '__unassigned_company__';
    }
}
