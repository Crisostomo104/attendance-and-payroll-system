<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Position extends Model
{
    protected $fillable = [
        'company_id',
        'department_id',
        'name',
    ];

    protected static function booted(): void
    {
        static::creating(function (Position $position): void {
            $position->public_id ??= (string) Str::ulid();
            $position->name = trim($position->name);
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
