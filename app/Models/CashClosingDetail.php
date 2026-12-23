<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashClosingDetail extends Model
{
    protected $table = 'cash_closing_details';
    public $timestamps = false;
    
    protected $fillable = [
        'cash_closing_id', 
        'payment_method', 
        'system_amount', 
        'actual_amount', 
        'difference'
    ];

    protected $casts = [
        'system_amount' => 'decimal:2',
        'actual_amount' => 'decimal:2',
        'difference' => 'decimal:2',
    ];

    public function cashClosing()
    {
        return $this->belongsTo(CashClosing::class);
    }
}