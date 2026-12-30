<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'branch_id', 'employee_code', 'full_name', 'email', 'phone',
        'position', 'department', 'hire_date', 'salary', 'shift_type',
        'address', 'emergency_contact', 'is_active',
    ];

    protected $casts = [
        'hire_date' => 'date',
        'salary' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function shifts(): HasMany { return $this->hasMany(StaffShift::class); }
    public function attendances(): HasMany { return $this->hasMany(Attendance::class); }
}
