<?php

namespace App\Http\Controllers\Kader;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosyanduController extends Controller
{
    public function edit(Request $request): View
    {
        $posyandu = $request->user()
            ->posyandu()
            ->firstOrFail();

        return view('kader.posyandu.edit', compact('posyandu'));
    }
}