<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class CategoryFilm extends Pivot
{
    protected $table = 'category_films';

    public $timestamps = false;

    public $incrementing = true;

    protected $fillable = ['category_id', 'film_id'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function film(): BelongsTo
    {
        return $this->belongsTo(Film::class);
    }
}
