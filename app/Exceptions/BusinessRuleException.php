<?php

namespace App\Exceptions;

use Illuminate\Http\Request;
use RuntimeException;

/** Pelanggaran aturan bisnis (stok minus, hari ditutup, dll.) yang pesannya aman ditampilkan ke pengguna. */
class BusinessRuleException extends RuntimeException
{
    public function render(Request $request)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()], 422);
        }

        return back()->withInput()->with('error', $this->getMessage());
    }
}
