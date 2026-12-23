<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $table = 'stock_ins' ? 'stock_movements' : 'stock_movements'; // pastikan tabel
    public $timestamps = false;
    
    protected $fillable = [
        'product_id', 
        'type', 
        'quantity', 
        'stock_before', 
        'stock_after', 
        'reference_type', 
        'reference_id', 
        'created_by', 
        'created_at'
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}