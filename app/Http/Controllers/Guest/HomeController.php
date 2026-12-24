<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use App\Services\RoomCatalog;

class HomeController extends Controller
{
    public function index(RoomCatalog $catalog)
    {
        return view('guest.index', [
            'feat' => $catalog->bySlug('deluxe-king'),
            'maxGuests' => max(array_column($catalog->types(), 'capacity')),
            'in'   => session('search.in', date('Y-m-d')),
            'out'  => session('search.out', date('Y-m-d', strtotime('+2 days'))),
        ]);
    }
}
