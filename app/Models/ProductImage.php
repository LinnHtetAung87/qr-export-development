<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductImage extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'product_images';

    protected $fillable = [
        'product_id',
        'image',
        'image_data',
        'image_mime',
    ];

    /**
     * Never serialise the (potentially multi-MB) base64 payload into
     * JSON/array output, e.g. MCP responses.
     */
    protected $hidden = [
        'image_data',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class,'product_id');
    }

    /**
     * True when the image bytes live in the database. image_mime is
     * only set together with image_data, and checking it (instead of
     * image_data) lets list/edit queries skip selecting the large
     * image_data column while still building the right URL.
     */
    public function hasStoredData(): bool
    {
        return ! empty($this->image_mime) || ! empty($this->image_data);
    }

    /**
     * URL for use in views: the DB-backed serving route for new
     * uploads, the old public storage path for pre-migration rows.
     */
    public function getUrlAttribute(): string
    {
        if ($this->hasStoredData()) {
            return route('admin.product-image.show', $this->id);
        }

        return asset('storage/' . $this->image);
    }

}
