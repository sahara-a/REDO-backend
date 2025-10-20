<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClientQuotationApprover extends Model
{
    use HasFactory;

    protected $fillable = [
        'quotation_id',
        'user_id',
        'type',
        'status',
        'remarks',
        'actioned_at'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function quotation()
    {
        return $this->belongsTo(ClientQuotation::class);
    }
}

