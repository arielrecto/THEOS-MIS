<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Leave extends Model
{
    use HasFactory;


    protected $fillable = [
        'employee_profile_id',
        'leave_type',
        'start_date',
        'end_date',
        'days',
        'status',
        'reason',
        'approved_by',
    ];


    public function employee()
    {
        return $this->belongsTo(EmployeeProfile::class, 'employee_profile_id');
    }

    /**
     * HR leave filters, shared by the Leaves page and the Leave Report so both list the same requests.
     * Keys: search (employee name), employee_id, status, start_date, end_date (bounds on the leave's start date).
     */
    public function scopeFilter($query, array $filters)
    {
        return $query
            ->when($filters['search'] ?? null, fn($q, $search) => $q->whereHas('employee', fn($employee) =>
                $employee->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
            ))
            ->when($filters['employee_id'] ?? null, fn($q, $id) => $q->where('employee_profile_id', $id))
            ->when($filters['status'] ?? null, fn($q, $status) => $q->where('status', $status))
            ->when($filters['start_date'] ?? null, fn($q, $date) => $q->whereDate('start_date', '>=', $date))
            ->when($filters['end_date'] ?? null, fn($q, $date) => $q->whereDate('start_date', '<=', $date));
    }
}
