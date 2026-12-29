<?php

namespace App\Http\Controllers;

use App\Support\CurrentCompany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CompanySwitchController extends Controller
{
    public function __invoke(Request $request, CurrentCompany $current): RedirectResponse
    {
        $data = $request->validate(['company_id' => ['nullable', 'integer']]);

        abort_unless($current->select(isset($data['company_id']) ? (int) $data['company_id'] : null), 404);

        return redirect()->route('dashboard');
    }
}
