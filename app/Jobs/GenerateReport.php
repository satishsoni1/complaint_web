<?php

namespace App\Jobs;

use App\Models\Complaint;
use App\Models\Report;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class GenerateReport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 300;

    public function __construct(private Report $report) {}

    public function handle(): void
    {
        $this->report->update(['status' => 'processing']);

        try {
            $data = $this->gatherData();
            $filePath = match($this->report->format) {
                'pdf' => $this->generatePdf($data),
                'excel', 'csv' => $this->generateExcel($data),
                default => throw new \InvalidArgumentException("Unsupported format: {$this->report->format}"),
            };

            $fileSize = Storage::disk('public')->size($filePath);
            $this->report->update([
                'status' => 'completed',
                'file_path' => $filePath,
                'file_size' => $fileSize,
                'generated_at' => now(),
            ]);
        } catch (\Exception $e) {
            $this->report->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
            Log::error('Report generation failed: ' . $e->getMessage(), ['report_id' => $this->report->id]);
        }
    }

    private function gatherData(): array
    {
        $filters = $this->report->filters ?? [];
        $query = Complaint::with(['division', 'category', 'user']);

        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }
        if (!empty($filters['division_id'])) {
            $query->where('division_id', $filters['division_id']);
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderBy('created_at', 'desc')->get()->toArray();
    }

    private function generatePdf(array $data): string
    {
        $pdf = Pdf::loadView('reports.complaints', [
            'complaints' => $data,
            'report' => $this->report,
            'generated_at' => now()->format('d M Y H:i'),
        ])->setPaper('a4', 'landscape');

        $path = 'reports/' . date('Y/m') . '/report_' . $this->report->id . '.pdf';
        Storage::disk('public')->put($path, $pdf->output());
        return $path;
    }

    private function generateExcel(array $data): string
    {
        // Simple CSV generation
        $path = 'reports/' . date('Y/m') . '/report_' . $this->report->id . '.' . $this->report->format;
        $rows = [['Complaint No', 'Division', 'Category', 'Status', 'Priority', 'Location', 'Ward', 'Created At', 'Resolved At']];

        foreach ($data as $c) {
            $rows[] = [
                $c['complaint_no'],
                $c['division']['name'] ?? '',
                $c['category']['name'] ?? '',
                $c['status'],
                $c['priority'],
                $c['location'],
                $c['ward_no'],
                $c['created_at'],
                $c['resolved_at'] ?? '',
            ];
        }

        $csv = implode("\n", array_map(fn($row) => implode(',', array_map(fn($cell) => '"' . str_replace('"', '""', $cell ?? '') . '"', $row)), $rows));
        Storage::disk('public')->put($path, $csv);
        return $path;
    }
}
