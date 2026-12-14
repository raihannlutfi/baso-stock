<?php

namespace App\Http\Controllers;

use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BranchSwitchController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate(['branch' => ['required', 'string']]);

        BranchContext::select($request->user(), $validated['branch']);

        return back();
    }
}
