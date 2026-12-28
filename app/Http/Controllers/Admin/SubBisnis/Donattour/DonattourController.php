<?php

namespace App\Http\Controllers\Admin\SubBisnis\Donattour;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DonattourController extends Controller
{
    public function index(): View
    {
        return view('admin.sub-bisnis.donattour.index');
    }
}
