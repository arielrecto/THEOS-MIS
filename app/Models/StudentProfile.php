<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentProfile extends Model
{
    use HasFactory;


    protected $fillable = [
        'lrn',
        'last_name',
        'first_name',
        'middle_name',
        'extension_name',
        'birthdate',
        'birthplace',
        'house_no',
        'street',
        'barangay',
        'city',
        'province',
        'zip_code',
        'perm_house_no',
        'perm_street',
        'perm_barangay',
        'perm_city',
        'perm_province',
        'perm_zip_code',
        'parent_name',
        'relationship',
        'contact_number',
        'occupation',
        'preferred_track',
        'preferred_strand',
        'modality',
        'email',
        'user_id',
        'grades_released',
        'lrn_verified_at',
        'lrn_verified_by',
    ];

    protected $casts = [
        'modality' => 'array',
        'grades_released' => 'boolean',
        'lrn_verified_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // A verification only covers the LRN that was checked: changing the LRN any other way cancels it.
        static::updating(function (self $profile) {
            if ($profile->isDirty('lrn') && !$profile->isDirty('lrn_verified_at')) {
                $profile->lrn_verified_at = null;
                $profile->lrn_verified_by = null;
            }
        });
    }

    public function getIsLrnVerifiedAttribute(): bool
    {
        return filled($this->lrn) && $this->lrn_verified_at !== null;
    }

    public function lrnVerifiedBy()
    {
        return $this->belongsTo(User::class, 'lrn_verified_by');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function academicRecords()
    {
        return $this->hasMany(AcademicRecord::class);
    }

    public function learnerObservedValues()
    {
        return $this->hasMany(LearnerObservedValue::class, 'student_id');
    }
}
