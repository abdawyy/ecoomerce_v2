<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\Apptraits;
use Illuminate\Support\Facades\Schema;


class productItems extends Model
{
    use Apptraits;

    use HasFactory;
    protected $fillable = [
        'size',
        'quantity',
        'products_id',
        'is_visible',
     ];
     protected $table = 'product_items';

     protected $casts = [
         'quantity' => 'integer',
         'is_visible' => 'boolean',
     ];

     public function products(){
        return $this->belongsTo(products::class);

     }
     public function order(){
        return $this->hasMany(orderItems::class,'size_id');
     }

     public function scopeVisible(Builder $query): Builder
     {
         if (Schema::hasColumn($this->getTable(), 'is_visible')) {
             $query->where($this->getTable().'.is_visible', 1);
         }

         return $query;
     }

     public function isVisible(): bool
     {
         if (! array_key_exists('is_visible', $this->attributes)) {
             return true;
         }

         return (int) $this->attributes['is_visible'] === 1;
     }

}
