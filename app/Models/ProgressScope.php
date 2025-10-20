<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProgressScope extends Model
{
    use HasFactory;

    protected $fillable = [
    'id_client_quotation',
    'scope_name',
    'scope_description',
    'start_date',
    'end_date',
    'priority',
    'owner_id',
    'created_by',
    ];

    protected $casts = [
        'start_date' => 'date:Y-m-d',
        'end_date'   => 'date:Y-m-d',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function quotation()
    {
        return $this->belongsTo(ClientQuotation::class, 'id_client_quotation');
    }

    public function tasks()
    {
        return $this->hasMany(ProgressTask::class, 'id_scope');
    }
}
