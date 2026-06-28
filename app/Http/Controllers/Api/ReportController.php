<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateReport;
use App\Models\Report;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $reports = Report::where('generated_by', $request->user()->id)
            ->latest()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $reports->map(fn($r) => $this->reportResponse($r)),
            'meta' => [
                'current_page' => $reports->currentPage(),
                'last_page' => $reports->lastPage(),
                'total' => $reports->total(),
            ],
        ]);
    }

    public function generate(Request $request): JsonResponse
    {
        $request->validate([
            'type' => 'required|in:daily,weekly,monthly,custom,complaints',
            'format' => 'required|in:pdf,excel,csv',
            'date_from' => 'sometimes|date',
            'date_to' => 'sometimes|date',
            'division_id' => 'sometimes|exists:divisions,id',
            'status' => 'sometimes|string',
        ]);

        $report = Report::create([
            'title' => $this->buildTitle($request->type, $request->date_from, $request->date_to),
            'type' => $request->type,
            'format' => $request->format,
            'filters' => $request->only(['date_from', 'date_to', 'division_id', 'status', 'ward_no']),
            'generated_by' => $request->user()->id,
            'status' => 'pending',
            'expires_at' => now()->addDays(7),
        ]);

        GenerateReport::dispatch($report)->onQueue('reports');

        return response()->json([
            'success' => true,
            'message' => 'Report generation started',
            'data' => $this->reportResponse($report),
        ], 202);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $report = Report::where('id', $id)->where('generated_by', $request->user()->id)->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => $this->reportResponse($report),
        ]);
    }

    public function download(int $id)
    {
        $report = Report::findOrFail($id);

        if ($report->status !== 'completed' || !$report->file_path) {
            return response()->json(['success' => false, 'message' => 'Report not ready'], 404);
        }

        if ($report->isExpired()) {
            return response()->json(['success' => false, 'message' => 'Report has expired'], 410);
        }

        return Storage::disk('public')->download($report->file_path, $this->getFileName($report));
    }

    private function reportResponse(Report $r): array
    {
        return [
            'id' => $r->id,
            'title' => $r->title,
            'type' => $r->type,
            'format' => $r->format,
            'status' => $r->status,
            'filters' => $r->filters,
            'file_size' => $r->file_size,
            'download_url' => $r->download_url,
            'error_message' => $r->error_message,
            'generated_at' => $r->generated_at,
            'expires_at' => $r->expires_at,
            'created_at' => $r->created_at,
        ];
    }

    private function buildTitle(string $type, ?string $from, ?string $to): string
    {
        return match($type) {
            'daily' => 'Daily Report - ' . now()->format('d M Y'),
            'weekly' => 'Weekly Report - Week ' . now()->weekOfYear,
            'monthly' => 'Monthly Report - ' . now()->format('F Y'),
            'complaints' => 'Complaints Report' . ($from ? " ($from to $to)" : ''),
            default => 'Custom Report - ' . now()->format('d M Y'),
        };
    }

    private function getFileName(Report $report): string
    {
        return str_replace(' ', '_', strtolower($report->title)) . '.' . $report->format;
    }
}
