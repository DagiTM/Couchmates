<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TitleRating extends Model
{
    protected $table = 'title_ratings';
    protected $primaryKey = 'title_id';
    public $timestamps = false;
}
