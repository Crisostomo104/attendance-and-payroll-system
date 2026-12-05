<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @deprecated The consolidated PayTrust schema removed the positions table.
 *             Position data is stored as string columns on employees
 *             (position_name, position_public_id).
 *             This class is retained for backwards compatibility only and
 *             must not be used by application code.
 */
class Position extends Model
{
    protected $table = 'positions';

    protected $guarded = [];
}
