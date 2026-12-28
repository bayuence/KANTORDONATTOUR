<?php

namespace App\Http\Controllers\Admin\SubBisnis\AyamGorengBawangPutih;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class AyamGorengBawangPutihController extends Controller
{
    public function index(): View
    {
        return view('admin.sub-bisnis.ayam-goreng-bawang-putih.index');
    }
}
