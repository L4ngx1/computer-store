<?php

namespace App\Models;

use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Model;

class ProductImage extends Model
{
    protected $fillable = ['product_id', 'image_path'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Lấy URL đầy đủ cho ảnh chi tiết.
     *
     * @param  string|null  $value
     * @return string|null
     */
    public function getImagePathAttribute($value)
    {
        return MediaUrl::resolve($value);
    }
}
