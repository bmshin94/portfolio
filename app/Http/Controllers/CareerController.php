<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class CareerController extends Controller
{
    public function __invoke(): View
    {
        return view('career');
    }
}
