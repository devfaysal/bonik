<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    protected function composeRows(Request $request): RedirectResponse
    {
        $data = $request->validate(['lines' => 'required|array|list|min:1|max:50', 'lines.*' => 'array', 'compose' => 'required|string|max:12']);
        $lines = $data['lines'];
        if ($data['compose'] === 'add' && count($lines) < 50) {
            $lines[] = ['quantity' => 1];
        } elseif (ctype_digit($data['compose']) && count($lines) > 1) {
            unset($lines[(int) $data['compose']]);
        }

        return back()->withInput(array_merge($request->except('compose'), ['lines' => array_values($lines)]));
    }
}
