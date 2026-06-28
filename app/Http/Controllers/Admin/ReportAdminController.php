<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateReport;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReportAdminController extends Controller
{
    public function index()
    {
        $reports = Report::with('generatedBy')->latest()->paginate(20);
        return view('admin.reports.index', compact('reports'));
    }

    public function generate(Request $request)
    {
        $request->validate([
            'type' => 'required|in:daily,weekly,monthly,custom,complaints',
            'format' => 'required|in:pdf,csv',
            'date_from' => 'sometimes|date',
            'date_to' => 'sometimes|date',
        ]);

        $report = Report::create([
            'title' => ucfirst($request->type) . ' Report - ' . now()->format('d M Y'),
            'type' => $request->type,
            'format' => $request->format,
            'filters' => $request->only(['date_from', 'date_to', 'division_id', 'status']),
            'generated_by' => auth()->id(),
            'status' => 'pending',
            'expires_at' => now()->addDays(7),
        ]);

        GenerateReport::dispatch($report)->onQueue('reports');

        return back()->with('success', 'Report generation started. Refresh to check status.');
    }

    public function download(int $id)
    {
        $report = Report::findOrFail($id);
        if ($report->status !== 'completed' || !$report->file_path) {
            return back()->with('error', 'Report is not ready for download');
        }
        return Storage::disk('public')->download($report->file_path);
    }
}
