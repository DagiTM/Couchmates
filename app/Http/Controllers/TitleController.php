<?php

namespace App\Http\Controllers;

use App\Models\Title;
use Illuminate\Support\Facades\DB;

class TitleController extends Controller
{
    public function show(Title $title)
    {
        $title->load(['rating', 'genres']);

        // Cast and crew for this title, in the order TMDB lists them
        $credits = DB::table('title_principals')
            ->join('name_basics', 'name_basics.name_id', '=', 'title_principals.name_id')
            ->join('categories', 'categories.category_id', '=', 'title_principals.category_id')
            ->where('title_principals.title_id', $title->title_id)
            ->orderBy('title_principals.ordering')
            ->get([
                'name_basics.primaryName',
                'name_basics.photo_url',
                'categories.name as category',
                'title_principals.characters',
            ]);

        return view('titles.show', compact('title', 'credits'));
    }
}
