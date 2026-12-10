<?php

namespace App\Http\Controllers;

use App\Content\ProjectRepository;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(ProjectRepository $projects): View
    {
        return view('home', ['projects' => $projects->featured()]);
    }
}
