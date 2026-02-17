<?php

namespace App\Models;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price',
        'style',
        'color',
        'rating',
        'sales_count',
        'stock',
        'is_active'
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
