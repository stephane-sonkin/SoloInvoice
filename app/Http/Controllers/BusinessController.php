<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\BusinessRequest;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class BusinessController extends Controller
{
    public function edit(#[CurrentUser] User $user): View
    {
        return view('business.edit', [
            'user' => $user,
        ]);
    }

    public function update(BusinessRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        // The form uses dollars, the database stores cents. round() avoids 19.99 * 100 = 1998.99999.
        $rateInCents = $request->filled('default_hourly_rate')
            ? (int) round($request->float('default_hourly_rate') * 100)
            : null;

        $user->update([
            'business_name' => $request->business_name,
            'address' => $request->address,
            'phone' => $request->phone,
            'tax_number' => $request->tax_number,
            'default_hourly_rate' => $rateInCents,
            'default_payment_days' => $request->default_payment_days,
        ]);

        return redirect()->route('business.edit')->with('success', 'Your business profile has been updated.');
    }
}
