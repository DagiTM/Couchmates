<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Title extends Model
{
    protected $table = 'title_basics';
    protected $primaryKey = 'title_id';
    public $timestamps = false;

    public function rating(): HasOne
    {
        return $this->hasOne(TitleRating::class, 'title_id', 'title_id');
    }

    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class, 'title_genres', 'title_id', 'genre_id');
    }

    // Full poster URL built from the TMDB image path stored in poster_url
    public function getPosterSrcAttribute(): ?string
    {
        return $this->poster_url
            ? config('services.tmdb.image_base').'w342'.$this->poster_url
            : null;
    }
}
