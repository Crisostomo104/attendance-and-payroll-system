<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @deprecated The consolidated PayTrust schema removed the departments table.
 *             Department data is stored as string columns on employees
 *             (department_name, department_public_id, department_parent_id).
 *             This class is retained for backwards compatibility only and
 *             must not be used by application code.
 */
class Department extends Model
{
    protected $table = 'departments';

    protected $guarded = [];
}
