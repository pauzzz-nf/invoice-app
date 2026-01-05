<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use Illuminate\Database\Eloquent\Model;

final class Product extends Model
{
    protected $guarded = [];

    protected $casts = [
        'price' => MoneyCast::class,
    ];
}
