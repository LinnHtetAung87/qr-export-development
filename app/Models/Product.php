<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $table = 'products';

    protected $fillable = [
        'name',
        'slug',
        'category_id',
        'sub_category_id',
        'collection_id',
        'image',
        'price',
        'uuid',
        'product_pdf',
        'currency',
    ];

    public function productImages()
    {
        return $this->hasMany(ProductImage::class);
    }

    public function category() { return $this->belongsTo(Category::class); }
    public function subCategory() { return $this->belongsTo(SubCategory::class); }
    public function collection() { return $this->belongsTo(Collection::class); }
}
