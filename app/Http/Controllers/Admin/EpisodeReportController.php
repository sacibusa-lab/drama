<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EpisodeReport;
use Illuminate\Http\Request;

class EpisodeReportController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');
        $query = EpisodeReport::with(['user', 'episode', 'series']);
        if (in_array($status, ['pending', 'investigating', 'resolved', 'dismissed'], true)) {
            $query->where('status', $status);
        } else {
            $status = 'all';
        }
        $reports = $query->orderByDesc('created_at')->get();
        return view('admin.settings.episode-reports', compact('reports', 'status'));
    }

    public function update(Request $request, EpisodeReport $report)
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,investigating,resolved,dismissed'],
            'admin_notes' => ['nullable', 'string', 'max:3000'],
        ]);
        $report->update($data);
        log_activity('update', 'Updated episode report #' . $report->id . ' status to ' . $data['status'] . '.', $request->user());
        return back()->with('success', 'Report updated successfully.');
    }
}
