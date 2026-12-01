<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function __construct(private readonly AuditService $auditService) {}

    public function index(): View
    {
        $carriers = Carrier::query()->withCount('shipments')->orderBy('name')->get();

        return view('carriers.index', compact('carriers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:20', 'unique:carriers,code'],
            'mode' => ['required', 'in:SEA,AIR,LAND,MULTIMODAL'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
        ]);

        $carrier = Carrier::create($validated);
        $this->auditService->log('CARRIER_CREATED', 'Carrier', $carrier->id, newValues: $carrier->toArray());

        return redirect()->route('carriers.index')->with('success', "Carrier {$carrier->name} added.");
    }
}
