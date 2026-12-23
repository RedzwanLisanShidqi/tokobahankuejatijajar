<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashClosing extends Model
{
    protected $table = 'cash_closings';
    
    protected $fillable = [
        'closing_date', 
        'created_by', 
        'notes', 
        'status', 
        'reviewed_by', 
        'reviewed_at'
    ];

    protected $casts = [
        'closing_date' => 'date',
        'reviewed_at' => 'datetime',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function details()
    {
        return $this->hasMany(CashClosingDetail::class);
    }
}