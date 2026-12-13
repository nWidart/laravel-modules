<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ['sku', 'name', 'price_cents', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
