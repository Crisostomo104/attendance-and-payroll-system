<?php

namespace App\Enums;

enum EmployeeStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case OnLeave = 'on_leave';
    case Resigned = 'resigned';
    case Terminated = 'terminated';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending finance activation',
            self::Active => 'Active',
            self::OnLeave => 'On leave',
            self::Resigned => 'Resigned',
            self::Terminated => 'Terminated',
        };
    }
}
