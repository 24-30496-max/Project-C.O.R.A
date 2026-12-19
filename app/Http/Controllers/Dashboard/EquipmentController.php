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

    public function toggle(Request $request, Equipment $equipment)
    {
        $request->validate(['on' => ['required', 'boolean']]);

        try {
            $this->service->request($request->user(), $equipment, $request->boolean('on'));
        } catch (CommandRejected $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json([
            'ok' => true,
            'snapshot' => $this->data->snapshot(),
        ]);
    }

    public function emergencyStop(Request $request)
    {
        try {
            $this->service->emergencyStop($request->user());
        } catch (CommandRejected $e) {
            if ($request->expectsJson()) {
                return response()->json(['error' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Emergency stop sent. All actuators are being halted.',
            ]);
        }

        return redirect()->route('dashboard.equipment')
            ->with('status', 'Emergency stop sent. All actuators are being halted.');
    }

    public function emergencyRelease(Request $request)
    {
        try {
            $this->service->emergencyRelease($request->user());
        } catch (CommandRejected $e) {
            if ($request->expectsJson()) {
                return response()->json(['error' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Unlock sent. Normal operation resumes once the controller confirms.',
            ]);
        }

        return redirect()->route('dashboard.equipment')
            ->with('status', 'Unlock sent. Normal operation resumes once the controller confirms.');
    }
}
