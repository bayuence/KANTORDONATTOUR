<?php

namespace App\Http\Controllers\Admin\SubBisnis\SerbaBaking;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class SerbaBakingController extends Controller
{
    public function index(): View
    {
        return view('admin.sub-bisnis.serba-baking.index');
    }
}
