<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClientQuotation extends Model
{
    use HasFactory;
    protected $table = 'client_quotations';


    protected $fillable = [
        'project_id',
        'client_id',
        'file_name',
        'file_path',
        'uploaded_by',
        'expected_budget',
    ];

    public function approvers()
    {
        return $this->hasMany(ClientQuotationApprover::class, 'quotation_id')
                    ->where('type', 'approver');
    }

    public function notifiers()
    {
        return $this->hasMany(ClientQuotationApprover::class, 'quotation_id')
                    ->where('type', 'notifier');
    }

    public function uploadedBy()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    // 🔗 Belongs to a project
    public function project()
    {
        return $this->belongsTo(ClientProject::class, 'project_id');
    }

    // 🔗 Uploaded by which user
    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    // app/Models/ClientQuotation.php
    public function progressScopes()
    {
        return $this->hasMany(ProgressScope::class, 'id_client_quotation');
    }

}
