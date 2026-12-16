<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SmartAlert;
use App\Models\SmartAlertRule;
use App\Services\SmartAlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SmartAlertController extends Controller
{
    public function index(Request $request): View
    {
        SmartAlertService::syncFor($request->user());

        return view('smart-alerts.index', [
            'rules' => SmartAlertRule::orderBy('id')->get(),
            'alerts' => SmartAlert::where('user_id', $request->user()->id)->latest()->paginate(15),
        ]);
    }

    public function updateRule(Request $request, SmartAlertRule $rule): RedirectResponse
    {
        $data = $request->validate([
            'is_enabled' => ['nullable', 'boolean'],
            'threshold_amount' => ['nullable', 'numeric', 'min:0'],
        ]);
        $rule->update([
            'is_enabled' => $request->boolean('is_enabled'),
            'threshold_amount' => $data['threshold_amount'] ?? null,
        ]);

        return back()->with('success', 'Smart alert rule updated successfully.');
    }

    public function markRead(Request $request, SmartAlert $alert): RedirectResponse
    {
        abort_unless($alert->user_id === $request->user()->id, 404);
        $alert->update(['read_at' => now()]);

        return redirect()->to($alert->action_url ?: route('smart-alerts.index'));
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        SmartAlert::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success', 'All smart alerts marked as read.');
    }
}
