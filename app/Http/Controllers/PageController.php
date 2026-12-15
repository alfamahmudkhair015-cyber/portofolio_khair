<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class PageController extends Controller
{
    public function home()
    {
        $connection = DB::connection();
        $connection->getPdo();

        return view('welcome', [
            'databaseName' => $connection->getDatabaseName(),
        ]);
    }

    public function about()
    {
        return view('pages.about');
    }

    public function contact()
    {
        return view('pages.contact');
    }
}
