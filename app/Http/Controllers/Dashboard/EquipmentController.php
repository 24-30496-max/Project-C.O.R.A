<?php

namespace App\Http\Controllers\Dashboard;

use App\Exceptions\CommandRejected;
use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Equipment;
use App\Models\EquipmentCommand;
use App\Models\EquipmentEvent;
use App\Services\DashboardData;
use App\Services\EquipmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EquipmentController extends Controller
{
    public function __construct(private EquipmentService $service, private DashboardData $data)
    {
    }

    public function index(): View
    {
        return view('dashboard.equipment', [
            'snapshot' => $this->data->snapshot(),
            'events' => EquipmentEvent::with(['equipment:id,label,key', 'user:id,name'])->latest('created_at')->limit(15)->get(),
            'commands' => EquipmentCommand::with(['equipment:id,label', 'requester:id,name'])->latest()->limit(10)->get(),
            'locked' => (bool) Device::current()?->emergency_locked,
        ]);
    }

    public function toggle(Request $request, Equipment $equipment): RedirectResponse
    {
        $request->validate(['on' => ['required', 'boolean']]);

        try {
            $this->service->request($request->user(), $equipment, $request->boolean('on'));
        } catch (CommandRejected $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Command sent. It reaches the controller on its next check-in, usually within seconds.');
    }

    public function emergencyStop(Request $request): RedirectResponse
    {
        try {
            $this->service->emergencyStop($request->user());
        } catch (CommandRejected $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Emergency stop sent. Pump, fans, humidifier and lights stop and the mesh cover closes.');
    }

    public function emergencyRelease(Request $request): RedirectResponse
    {
        try {
            $this->service->emergencyRelease($request->user());
        } catch (CommandRejected $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Unlock sent. Normal operation resumes once the controller confirms.');
    }
}
