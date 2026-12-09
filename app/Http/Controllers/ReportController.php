<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard) {}

    /** /admin/laporan. */
    public function index(Request $request): View
    {
        $from = $this->safeDate($request->query('from'), Carbon::today()->subDays(30));
        $to = $this->safeDate($request->query('to'), Carbon::today());

        return view('admin.reports.index', [
            'rows' => $this->dashboard->facilityUsageReport($from, $to),
            'summary' => $this->dashboard->summaryFor(auth()->user()),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ]);
    }

    /** FR-D5: export facility usage to CSV. */
    public function exportCsv(Request $request): StreamedResponse
    {
        $from = $this->safeDate($request->query('from'), Carbon::today()->subDays(30));
        $to = $this->safeDate($request->query('to'), Carbon::today());
        $rows = $this->dashboard->facilityUsageReport($from, $to);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['facility_id', 'facility', 'category', 'used', 'pending', 'cancelled', 'total']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['facility_id'], $row['facility'], $row['category'],
                    $row['used'], $row['pending'], $row['cancelled'], $row['total'],
                ]);
            }
            fclose($out);
        }, 'laporan-penggunaan-fasilitas.csv', ['Content-Type' => 'text/csv']);
    }

    private function safeDate(?string $value, Carbon $default): Carbon
    {
        try {
            return $value ? Carbon::parse($value)->startOfDay() : $default;
        } catch (\Throwable) {
            return $default;
        }
    }
}
