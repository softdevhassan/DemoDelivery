<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\PaymentMethod;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentMethodController extends Controller
{
    /**
     * Display list of payment methods.
     */
    public function index(): View
    {
        $methods = PaymentMethod::with('account')->orderBy('id')->get();
        // Asset accounts available for receiving / paying funds
        $accounts = Account::where('is_active', true)
            ->where('type', 'asset')
            ->orderBy('code')
            ->get();

        return view('payment-methods.index', compact('methods', 'accounts'));
    }

    /**
     * Store a new payment method.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
        ]);

        PaymentMethod::create([
            'name' => trim($validated['name']),
            'account_id' => (int) $validated['account_id'],
            'is_active' => true,
        ]);

        return redirect()->route('payment-methods.index')->with('success', 'Payment method added successfully.');
    }

    /**
     * Update payment method.
     */
    public function update(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
        ]);

        $paymentMethod->update([
            'name' => trim($validated['name']),
            'account_id' => (int) $validated['account_id'],
        ]);

        return redirect()->route('payment-methods.index')->with('success', 'Payment method updated successfully.');
    }

    /**
     * Toggle status.
     */
    public function toggleStatus(PaymentMethod $paymentMethod): RedirectResponse
    {
        $paymentMethod->is_active = ! $paymentMethod->is_active;
        $paymentMethod->save();

        $statusText = $paymentMethod->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Payment method has been {$statusText}.");
    }
}

