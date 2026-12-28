<?php

namespace App\Http\Controllers\Admin\SubBisnis\AyamGorengBawangPutih;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class AyamGorengBawangPutihController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('admin.ayam.laporan');
    }
}
