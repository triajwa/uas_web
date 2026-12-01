<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Shipment;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuditService;
use App\Services\EtaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly EtaService $etaService,
    ) {}

    public function users(): View
    {
        $users = User::query()->orderBy('role')->orderBy('name')->get();

        return view('admin.users', compact('users'));
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:admin,operator,customer'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'company_name' => $validated['company_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'is_active' => true,
        ]);

        $this->auditService->log('USER_CREATED', 'User', $user->id, newValues: $user->only(['name', 'email', 'role']));

        return redirect()->route('admin.users')->with('success', "User {$user->name} created.");
    }

    public function toggleUser(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['user' => 'You cannot deactivate your own account.']);
        }

        $old = $user->is_active;
        $user->update(['is_active' => ! $old]);
        $this->auditService->log('USER_STATUS_TOGGLED', 'User', $user->id, ['is_active' => $old], ['is_active' => $user->is_active]);

        return back()->with('success', "User {$user->name} status updated.");
    }

    public function auditLogs(): View
    {
        $logs = AuditLog::query()->with('user:id,name,role')->latest()->paginate(25);

        return view('admin.audit-logs', compact('logs'));
    }

    public function settings(): View
    {
        $delayThreshold = $this->etaService->getDelayThresholdHours();
        $scenarioName = SystemSetting::getValue('group_scenario_name', 'Southeast Asia -> Europe Maritime & Air Corridor');

        return view('admin.settings', compact('delayThreshold', 'scenarioName'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'delay_threshold_hours' => ['required', 'numeric', 'min:0', 'max:168'],
            'group_scenario_name' => ['required', 'string', 'max:255'],
        ]);

        $oldThreshold = $this->etaService->getDelayThresholdHours();

        SystemSetting::setValue('delay_threshold_hours', (string) $validated['delay_threshold_hours']);
        SystemSetting::setValue('group_scenario_name', $validated['group_scenario_name']);

        // Re-evaluate all active shipments against the new threshold
        Shipment::query()->chunkById(50, function ($shipments) {
            foreach ($shipments as $shipment) {
                $this->etaService->syncShipmentDelay($shipment);
            }
        });

        $this->auditService->log(
            'SETTINGS_UPDATED',
            'SystemSetting',
            null,
            ['delay_threshold_hours' => $oldThreshold],
            ['delay_threshold_hours' => $validated['delay_threshold_hours'], 'group_scenario_name' => $validated['group_scenario_name']]
        );

        return redirect()->route('admin.settings')->with('success', 'System configuration updated and shipments re-evaluated.');
    }
}
