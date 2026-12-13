<?php

namespace Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Model;

class StockItem extends Model
{
    protected $fillable = ['sku', 'quantity'];
}
