<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class InformationController extends Controller
{
    public function show(string $page): View
    {
        abort_unless(in_array($page, ['tentang-kami', 'faq', 'syarat-ketentuan', 'kebijakan-privasi', 'kontak'], true), 404);

        return view('information', compact('page'));
    }
}
