<?php

namespace App\Http\Controllers;

use App\Services\LegacyImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ImportController extends Controller
{
    /** /admin/impor. */
    public function index(): View
    {
        return view('admin.import.index', [
            'report' => session('import_report'),
        ]);
    }

    /** FR-U5. */
    public function store(Request $request, LegacyImporter $importer): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        $path = $request->file('file')->getRealPath();
        $rows = $importer->readCsv($path);
        $result = $importer->import($rows);

        // Save report.
        Storage::disk('local')->put('import-report.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return back()->with('success', 'Impor selesai.')->with('import_report', $result);
    }
}
