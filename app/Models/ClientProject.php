<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClientProject extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'product_name',
        'status',
        'approved_at',
        'rejected_at',
        'signed_at',
        'created_by'
    ];

    // 🔗 Belongs to a client
    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    // 🔗 Belongs to the user who created it
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // 🔗 Has many quotations (uploaded files)
    public function quotations()
    {
        return $this->hasMany(ClientQuotation::class, 'project_id');
    }
}
