<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinanceIncident extends Model
{
    use HasFactory;

    protected $fillable = [
        'quotation_id',
        'invoice_number',
        'purpose',
        'type',
        'amount',
        'status',
        'received_at',
        'created_by'
    ];

    public function quotation()
    {
        return $this->belongsTo(ClientQuotation::class, 'quotation_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

