<?php

namespace App\Http\Controllers;

use App\Models\Title;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $titles = Title::query()
            ->select('title_basics.*')
            ->leftJoin('title_ratings', 'title_ratings.title_id', '=', 'title_basics.title_id')
            ->when($request->filled('needle'), function ($query) use ($request) {
                $query->where('primaryTitle', 'like', '%'.$request->needle.'%');
            })
            ->with('rating')
            ->orderByDesc('title_ratings.numVotes') // most-voted titles first
            ->paginate(24)
            ->withQueryString();

        return view('home', compact('titles'));
    }
}
