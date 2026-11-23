<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamRun extends Model
{
    protected $fillable = ['tenant_id', 'title', 'batch', 'fingerprint', 'report'];
    protected $casts = ['report' => 'array'];
}
