<?php

namespace App\Http\Controllers\Dashboard;

use App\Events\TargetsUpdated;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Alert;
use App\Models\Device;
use App\Models\SensorReading;
use App\Models\SmsLog;
use App\Models\TargetRange;
use App\Models\TelemetryReading;
use App\Services\DashboardData;
use App\Support\SensorConverter;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    private const RANGES = ['1h' => [1, 15], '6h' => [6, 60], '24h' => [24, 300], '7d' => [168, 1800]]; // hours, seconds per chart point

    public function __construct(private DashboardData $data)
    {
    }

    public function index(Request $request): View
    {
        return view('dashboard.index', [
            'snapshot' => $this->data->snapshot(),
            'unit' => $request->user()->pref('temp_unit', 'c'),
        ]);
    }

    /** Dashboard API: latest readings, equipment and alerts. */
    public function latest(): JsonResponse
    {
        return response()->json($this->data->snapshot());
    }

    public function history(Request $request): View
    {
        $metrics = TargetRange::orderBy('id')->get(['metric', 'label', 'unit'])->map(function ($m) {
            if ($m->metric === 'soil_raw' || $m->metric === 'soil_moisture') {
                $m->metric = 'soil_moisture';
                $m->label = 'Soil moisture';
                $m->unit = '%';
            }

            return $m;
        });

        return view('dashboard.history', [
            'metrics' => $metrics,
            'defaultRange' => $request->user()->pref('chart_range', '24h'),
            'unit' => $request->user()->pref('temp_unit', 'c'),
        ]);
    }

    /** Dashboard API: history for one metric, averaged into at most a few hundred points. */
    public function historyData(Request $request): JsonResponse
    {
        $data = $request->validate([
            'metric' => ['required', Rule::in(array_merge(SensorReading::METRICS, ['soil_raw']))],
            'range' => ['required', Rule::in(array_keys(self::RANGES))],
        ]);

        [$hours, $bucket] = self::RANGES[$data['range']];
        $metric = $data['metric'] === 'soil_raw' ? 'soil_moisture' : $data['metric'];
        $device = Device::current();

        if (! $device) {
            return response()->json(['points' => [], 'stats' => null, 'target' => null]);
        }

        $bucketExpr = DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%s', recorded_at) AS INTEGER) / {$bucket}"
            : "FLOOR(UNIX_TIMESTAMP(recorded_at) / {$bucket})";

        $points = collect();
        $hasSoilMoistureCol = $metric !== 'soil_moisture' || Schema::hasColumn('sensor_readings', 'soil_moisture');

        if ($hasSoilMoistureCol) {
            $rows = SensorReading::query()
                ->where('device_id', $device->id)
                ->where('recorded_at', '>=', now()->subHours($hours))
                ->whereNotNull($metric)
                ->selectRaw("MIN(recorded_at) as t, AVG({$metric}) as v")
                ->groupByRaw($bucketExpr)
                ->orderBy('t')
                ->get();

            $points = $rows->map(fn ($r) => [
                't' => Carbon::parse($r->t, config('app.timezone'))->toIso8601String(),
                'v' => round((float) SensorConverter::convert($metric, (float) $r->v), 2),
            ])->values();
        }

        if ($metric === 'soil_moisture' && $points->isEmpty()) {
            $fallbackRows = SensorReading::query()
                ->where('device_id', $device->id)
                ->where('recorded_at', '>=', now()->subHours($hours))
                ->whereNotNull('soil_raw')
                ->selectRaw("MIN(recorded_at) as t, AVG(soil_raw) as v")
                ->groupByRaw($bucketExpr)
                ->orderBy('t')
                ->get();

            $points = $fallbackRows->map(fn ($r) => [
                't' => Carbon::parse($r->t, config('app.timezone'))->toIso8601String(),
                'v' => round((float) SensorConverter::soilPct((float) $r->v), 2),
            ])->values();
        }

        $values = $points->pluck('v');
        $target = $metric === 'soil_moisture'
            ? (TargetRange::where('metric', 'soil_moisture')->first(['min_value', 'max_value'])
                ?? TargetRange::where('metric', 'soil_raw')->first(['min_value', 'max_value']))
            : TargetRange::where('metric', $metric)->first(['min_value', 'max_value']);

        return response()->json([
            'points' => $points,
            'stats' => $values->isEmpty() ? null : ['min' => $values->min(), 'max' => $values->max(), 'avg' => round($values->avg(), 2), 'count' => $values->count()],
            'target' => $target ? ['min' => $target->min_value, 'max' => $target->max_value] : null,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $data = $request->validate(['days' => ['required', Rule::in(['1', '7'])]]);
        $device = Device::current();
        $since = now()->subDays((int) $data['days']);

        ActivityLog::record('report.export', "Exported sensor readings (last {$data['days']} day(s)) as CSV");

        return response()->streamDownload(function () use ($device, $since) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['recorded_at_utc', 'temperature_c', 'humidity_pct', 'soil_moisture_pct', 'soil_raw', 'light_lux', 'water_distance_cm', 'gas_raw', 'dht_ok', 'emergency_stop']);

            if ($device) {
                SensorReading::where('device_id', $device->id)->where('recorded_at', '>=', $since)
                    ->lazyById(1000)
                    ->each(fn (SensorReading $r) => fputcsv($out, [
                        $r->recorded_at->toDateTimeString(), $r->temperature_c, $r->humidity_pct,
                        $r->soil_moisture ?? SensorConverter::soilPct($r->soil_raw), $r->soil_raw,
                        $r->light_lux, $r->water_distance_cm, $r->gas_raw, (int) $r->dht_ok, (int) $r->emergency_stop,
                    ]));
            }

            fclose($out);
        }, 'greenhouse-readings-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function alerts(Request $request): View
    {
        return view('dashboard.alerts', [
            'open' => Alert::open()->with('acknowledger:id,name')->orderByRaw("CASE severity WHEN 'critical' THEN 0 ELSE 1 END")->orderByDesc('opened_at')->get(),
            'history' => Alert::resolved()->with('acknowledger:id,name')->where('resolved_at', '>=', now()->subDays(30))->orderByDesc('resolved_at')->simplePaginate(15, ['*'], 'resolved_page'),
            'archived' => Alert::archived()->with('acknowledger:id,name')->orderByDesc('archived_at')->simplePaginate(15, ['*'], 'archived_page'),
            'smsLogs' => SmsLog::with('user:id,name')->latest('created_at')->simplePaginate(15, ['*'], 'sms_page'),
        ]);
    }

    public function acknowledge(Request $request, Alert $alert): RedirectResponse
    {
        if ($alert->acknowledged_at === null) {
            $alert->forceFill(['acknowledged_at' => now(), 'acknowledged_by' => $request->user()->id])->save();
            ActivityLog::record('alert.acknowledge', "Acknowledged alert: {$alert->message}", ['alert' => $alert->code]);
        }

        return back()->with('status', 'Alert acknowledged. It closes by itself once the reading is back in range.');
    }

    public function targets(): View
    {
        $device = Device::current();
        $latestReading = $device
            ? SensorReading::where('device_id', $device->id)->orderByDesc('recorded_at')->first()
            : null;

        return view('dashboard.targets', [
            'ranges' => TargetRange::orderBy('id')->get(),
            'latestReading' => $latestReading,
        ]);
    }

    public function updateTargets(Request $request): RedirectResponse
    {
        $request->validate([
            'ranges' => ['required', 'array'],
            'ranges.*.min' => ['nullable', 'numeric', 'between:-100000,1000000'],
            'ranges.*.max' => ['nullable', 'numeric', 'between:-100000,1000000'],
            'ranges.*.calibrated' => ['nullable', 'boolean'],
            'ranges.*.time_on_seconds' => ['nullable', 'integer', 'between:0,3600'],
            'ranges.*.max_alert_repeats' => ['nullable', 'integer', 'between:0,20'],
        ], [
            'ranges.*.time_on_seconds.integer' => 'Time of ON must be a whole number of seconds.',
            'ranges.*.time_on_seconds.between' => 'Time of ON must be between 0 and 3600 seconds.',
            'ranges.*.max_alert_repeats.integer' => 'Maximum SMS alerts must be a whole number.',
            'ranges.*.max_alert_repeats.between' => 'Maximum SMS alerts must be between 0 and 20.',
        ]);

        $ranges = TargetRange::all()->keyBy('metric');
        $errors = [];

        foreach ((array) $request->input('ranges') as $metric => $row) {
            $min = ($row['min'] ?? '') === '' ? null : (float) $row['min'];
            $max = ($row['max'] ?? '') === '' ? null : (float) $row['max'];

            if ($min !== null && $max !== null && $max < $min) {
                $errors["ranges.{$metric}.max"] = 'The maximum must be greater than or equal to the minimum.';
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        foreach ((array) $request->input('ranges') as $metric => $row) {
            $range = $ranges->get($metric);
            if (! $range) {
                continue;
            }

            $new = [
                'min_value' => ($row['min'] ?? '') === '' ? null : (float) $row['min'],
                'max_value' => ($row['max'] ?? '') === '' ? null : (float) $row['max'],
                'is_calibrated' => (bool) ($row['calibrated'] ?? false),
                'time_on_seconds' => ($row['time_on_seconds'] ?? '') === '' ? (int) $range->time_on_seconds : (int) $row['time_on_seconds'],
                'max_alert_repeats' => ($row['max_alert_repeats'] ?? '') === '' ? (int) ($range->max_alert_repeats ?? 5) : (int) $row['max_alert_repeats'],
            ];

            if ($range->min_value !== $new['min_value'] || $range->max_value !== $new['max_value'] || $range->is_calibrated !== $new['is_calibrated']
                || (int) $range->time_on_seconds !== $new['time_on_seconds'] || (int) $range->max_alert_repeats !== $new['max_alert_repeats']) {
                $range->fill($new);
                $range->updated_by = $request->user()->id;
                $range->save();
                ActivityLog::record('targets.update', "Changed target range: {$range->label}", ['metric' => $metric, 'range' => $new]);
            }
        }

        $deviceId = TelemetryReading::query()->latest('id')->value('device_id') ?? 'esp32-01';
        broadcast(new TargetsUpdated($deviceId, TargetRange::toThresholds()));

        return back()->with('status', 'New target ranges have been saved and applied.');
    }
}
