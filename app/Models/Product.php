<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $table = 'products';
    protected $fillable = [
        'code', 'name', 'category_id', 'unit_id', 'selling_price',
        'cost_price', 'stock', 'min_stock', 'expiry_date', 'is_active'
    ];

    protected $casts = [
        'selling_price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'expiry_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function category() { return $this->belongsTo(Category::class); }
    public function unit() { return $this->belongsTo(Unit::class); }
    public function stockIns() { return $this->hasMany(StockIn::class); }
    public function stockMovements() { return $this->hasMany(StockMovement::class); }
}
