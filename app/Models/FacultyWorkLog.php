<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FacultyWorkLog extends Model
{
    protected $fillable = [
        'tenant_id', 'branch_id', 'work_date', 'faculty', 'subject', 'entries', 'fingerprint', 'recorded_by',
    ];

    protected function casts(): array
    {
        return ['entries' => 'array'];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
