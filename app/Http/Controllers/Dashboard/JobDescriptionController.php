<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\JobDescription;
use Illuminate\Http\Request;

class JobDescriptionController extends Controller
{
    public function index(Request $req)
    {
        $bizId = $this->currentBusinessId();

        $q = JobDescription::forCurrentUser($bizId);

        if ($req->search) {
            $q->where('title', 'like', "%{$req->search}%")
              ->orWhere('department', 'like', "%{$req->search}%");
        }
        if ($req->department) {
            $q->where('department', $req->department);
        }
        if ($req->status) {
            $q->where('status', $req->status);
        }
        if ($req->employment_type) {
            $q->where('employment_type', $req->employment_type);
        }

        return response()->json($q->latest()->paginate($req->per_page ?? 15));
    }

    public function store(Request $req)
    {
        $bizId = $this->currentBusinessId();

        $data = $req->validate([
            'title'           => 'required|string|max:191',
            'department'      => 'nullable|string|max:191',
            'summary'         => 'nullable|string',
            'responsibilities'=> 'nullable|string',
            'qualifications'  => 'nullable|string',
            'skills'          => 'nullable|string',
            'employment_type' => 'required|in:full_time,part_time,contract,internship',
            'min_salary'      => 'nullable|numeric|min:0',
            'max_salary'      => 'nullable|numeric|min:0|gte:min_salary',
            'status'          => 'nullable|in:active,inactive',
        ]);

        $data['created_by'] = $bizId;

        $job = JobDescription::create($data);

        return response()->json(['success' => true, 'job' => $job], 201);
    }

    public function show(JobDescription $jobDescription)
    {
        $this->ensureOwns($jobDescription);
        return response()->json($jobDescription);
    }

    public function update(Request $req, JobDescription $jobDescription)
    {
        $this->ensureOwns($jobDescription);

        $data = $req->validate([
            'title'           => 'sometimes|string|max:191',
            'department'      => 'nullable|string|max:191',
            'summary'         => 'nullable|string',
            'responsibilities'=> 'nullable|string',
            'qualifications'  => 'nullable|string',
            'skills'          => 'nullable|string',
            'employment_type' => 'sometimes|in:full_time,part_time,contract,internship',
            'min_salary'      => 'nullable|numeric|min:0',
            'max_salary'      => 'nullable|numeric|min:0|gte:min_salary',
            'status'          => 'nullable|in:active,inactive',
        ]);

        $jobDescription->update($data);

        return response()->json(['success' => true, 'job' => $jobDescription]);
    }

    public function destroy(JobDescription $jobDescription)
    {
        $this->ensureOwns($jobDescription);
        $jobDescription->delete();
        return response()->json(['success' => true]);
    }
}
