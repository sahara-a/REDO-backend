<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProgressTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'id_scope',
        'task_name',
        'task_description',
        'status',
        'assigned_by',
        'assigned_to',
        'expected_completion_date',
        'actual_completion_date',
        'progress_percentage',
        'remarks',
    ];

    protected $casts = [
        'expected_completion_date' => 'date',
        'actual_completion_date'   => 'date',
        'progress_percentage'      => 'integer',
    ];

    public function scope()
    {
        return $this->belongsTo(ProgressScope::class, 'id_scope');
    }
}
