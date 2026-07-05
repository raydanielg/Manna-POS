<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\EmployeeKpi;
use App\Models\User;
use App\Models\BusinessLocation;
use Illuminate\Http\Request;

class EmployeeKpiController extends Controller
{
    public function index(Request $req)
    {
        $bizId = $this->currentBusinessId();

        $q = EmployeeKpi::with(['user:id,name,role', 'location:id,name'])
            ->forCurrentUser($bizId);

        if ($req->search) {
            $q->where('metric_name', 'like', "%{$req->search}%");
        }
        if ($req->user_id) {
            $q->where('user_id', $req->user_id);
        }
        if ($req->location_id) {
            $q->where('business_location_id', $req->location_id);
        }
        if ($req->status) {
            $q->where('status', $req->status);
        }
        if ($req->period_type) {
            $q->where('period_type', $req->period_type);
        }

        return response()->json($q->latest()->paginate($req->per_page ?? 15));
    }

    public function store(Request $req)
    {
        $bizId = $this->currentBusinessId();

        $data = $req->validate([
            'user_id'              => 'required|exists:users,id',
            'business_location_id' => 'nullable|exists:business_locations,id',
            'metric_name'          => 'required|string|max:191',
            'target_value'         => 'required|numeric|min:0.01',
            'actual_value'         => 'nullable|numeric|min:0',
            'period_type'          => 'required|in:daily,weekly,monthly,quarterly,yearly',
            'period_start'         => 'required|date',
            'period_end'           => 'required|date|after_or_equal:period_start',
            'notes'                => 'nullable|string',
        ]);

        $data['created_by'] = $bizId;
        $data['status']     = $this->calcStatus($data['actual_value'] ?? 0, $data['target_value']);

        $kpi = EmployeeKpi::create($data);

        return response()->json([
            'success' => true,
            'kpi'     => $kpi->load(['user:id,name,role', 'location:id,name']),
        ], 201);
    }

    public function show(EmployeeKpi $employeeKpi)
    {
        $this->ensureOwns($employeeKpi);
        return response()->json($employeeKpi->load(['user', 'location']));
    }

    public function update(Request $req, EmployeeKpi $employeeKpi)
    {
        $this->ensureOwns($employeeKpi);

        $data = $req->validate([
            'user_id'              => 'sometimes|exists:users,id',
            'business_location_id' => 'nullable|exists:business_locations,id',
            'metric_name'          => 'sometimes|string|max:191',
            'target_value'         => 'sometimes|numeric|min:0.01',
            'actual_value'         => 'nullable|numeric|min:0',
            'period_type'          => 'sometimes|in:daily,weekly,monthly,quarterly,yearly',
            'period_start'         => 'sometimes|date',
            'period_end'           => 'sometimes|date|after_or_equal:period_start',
            'notes'                => 'nullable|string',
        ]);

        if (isset($data['actual_value']) || isset($data['target_value'])) {
            $actual = $data['actual_value'] ?? $employeeKpi->actual_value;
            $target = $data['target_value'] ?? $employeeKpi->target_value;
            $data['status'] = $this->calcStatus($actual, $target);
        }

        $employeeKpi->update($data);

        return response()->json([
            'success' => true,
            'kpi'     => $employeeKpi->load(['user:id,name,role', 'location:id,name']),
        ]);
    }

    public function destroy(EmployeeKpi $employeeKpi)
    {
        $this->ensureOwns($employeeKpi);
        $employeeKpi->delete();
        return response()->json(['success' => true]);
    }

    public function summary(Request $req)
    {
        $bizId = $this->currentBusinessId();

        $kpis = EmployeeKpi::forCurrentUser($bizId)->get();

        $summary = [
            'total'     => $kpis->count(),
            'achieved'  => $kpis->where('status', 'achieved')->count(),
            'on_track'  => $kpis->where('status', 'on_track')->count(),
            'at_risk'   => $kpis->where('status', 'at_risk')->count(),
            'missed'    => $kpis->where('status', 'missed')->count(),
            'pending'   => $kpis->where('status', 'pending')->count(),
        ];

        // Per-employee breakdown
        $byEmployee = $kpis->groupBy('user_id')->map(function ($items, $userId) {
            $user = $items->first()->user;
            return [
                'user_id'    => $userId,
                'name'       => $user?->name,
                'role'       => $user?->role,
                'total'      => $items->count(),
                'achieved'   => $items->where('status', 'achieved')->count(),
                'on_track'   => $items->where('status', 'on_track')->count(),
                'at_risk'    => $items->where('status', 'at_risk')->count(),
                'missed'     => $items->where('status', 'missed')->count(),
                'avg_progress' => $items->map(function ($i) {
                    $target = floatval($i->target_value);
                    if ($target <= 0) return 0;
                    return min(100, round(floatval($i->actual_value) / $target * 100));
                })->avg(),
            ];
        })->values();

        // Per-branch breakdown
        $byBranch = $kpis->whereNotNull('business_location_id')->groupBy('business_location_id')->map(function ($items, $locId) {
            $loc = $items->first()->location;
            return [
                'location_id' => $locId,
                'name'        => $loc?->name,
                'total'       => $items->count(),
                'achieved'    => $items->where('status', 'achieved')->count(),
                'on_track'    => $items->where('status', 'on_track')->count(),
                'at_risk'     => $items->where('status', 'at_risk')->count(),
                'missed'      => $items->where('status', 'missed')->count(),
            ];
        })->values();

        return response()->json(compact('summary', 'byEmployee', 'byBranch'));
    }

    private function calcStatus(float $actual, float $target): string
    {
        if ($target <= 0) return 'pending';
        $pct = $actual / $target;
        if ($pct >= 1.0) return 'achieved';
        if ($pct >= 0.75) return 'on_track';
        if ($pct >= 0.5) return 'at_risk';
        if ($actual > 0) return 'at_risk';
        return 'pending';
    }
}
