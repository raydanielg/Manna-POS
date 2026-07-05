<?php
namespace App\Http\Controllers\Dashboard;
use App\Http\Controllers\Controller;
use App\Models\CrmActivityType;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CrmActivityTypeController extends Controller {
    public function index() {
        return response()->json(
            CrmActivityType::forCurrentUser($this->currentBusinessId())
                ->orderBy('name')->get()
        );
    }

    public function store(Request $req) {
        $data = $req->validate([
            'name' => 'required|string|max:100',
            'color' => 'nullable|string|max:20',
            'icon' => 'nullable|string|max:10',
            'status' => 'in:active,inactive',
        ]);
        $data['key'] = Str::slug($data['name'], '_');
        $data['created_by'] = $this->currentBusinessId();
        $type = CrmActivityType::create($data);
        return response()->json(['success' => true, 'type' => $type], 201);
    }

    public function update(Request $req, CrmActivityType $crmActivityType) {
        $this->ensureOwns($crmActivityType);
        $data = $req->validate([
            'name' => 'required|string|max:100',
            'color' => 'nullable|string|max:20',
            'icon' => 'nullable|string|max:10',
            'status' => 'in:active,inactive',
        ]);
        $data['key'] = Str::slug($data['name'], '_');
        $crmActivityType->update($data);
        return response()->json(['success' => true, 'type' => $crmActivityType]);
    }

    public function destroy(CrmActivityType $crmActivityType) {
        $this->ensureOwns($crmActivityType);
        $crmActivityType->delete();
        return response()->json(['success' => true]);
    }
}
