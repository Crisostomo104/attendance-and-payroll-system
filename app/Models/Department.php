<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Department extends Model
{
    protected $fillable = [
        'company_id',
        'name',
        'parent_id',
    ];

    protected static function booted(): void
    {
        static::creating(function (Department $department): void {
            $department->public_id ??= (string) Str::ulid();
            $department->name = trim($department->name);
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function positions(): HasMany
    {
        return $this->hasMany(Position::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
