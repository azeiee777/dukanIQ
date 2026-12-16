<?php

namespace App\Http\Controllers;

use App\Models\UdhariEntry;
use App\Services\SpreadsheetReportService;
use App\Services\UdhariService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class UdhariController extends Controller
{
    protected $service;
    protected $reports;

    public function __construct(UdhariService $service, SpreadsheetReportService $reports)
    {
        $this->service = $service;
        $this->reports = $reports;
    }

    public function index()
    {
        return view('udhari.index', [
            'parties' => $this->service->listParties(),
            'totals' => $this->service->totals(),
        ]);
    }

    public function export()
    {
        $spreadsheet = new Spreadsheet();
        $this->reports->writeUdhariSheet($spreadsheet, $this->service->listParties(), $this->service->totals(), asNewSheet: false);

        $writer = new Xlsx($spreadsheet);
        $filename = 'dukaniq-udhari-' . now()->format('Y-m-d-His') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
        ]);
    }

    public function showParty($id)
    {
        $party = $this->service->findParty((int) $id);

        return view('udhari.show', [
            'party' => $party,
            'ledger' => $this->service->ledgerFor($party),
            'balance' => $party->balance(),
        ]);
    }

    public function storeParty(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:30',
            'notes' => 'nullable|string|max:255',
        ]);

        $this->service->createParty($validated);

        return redirect()->route('udhari.index')->with('success', 'Party added successfully');
    }

    public function updateParty(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:30',
            'notes' => 'nullable|string|max:255',
        ]);

        $this->service->updateParty((int) $id, $validated);

        return redirect()->back()->with('success', 'Party updated successfully');
    }

    public function destroyParty($id)
    {
        $this->service->deleteParty((int) $id);

        return redirect()->route('udhari.index')->with('success', 'Party deleted successfully');
    }

    public function storeEntry(Request $request, $id)
    {
        $validated = $request->validate([
            'type' => 'required|in:given,received,taken,paid',
            'amount' => 'required|numeric|min:0.01|max:9999999999',
            'date' => 'required|date|after:1999-12-31|before:2100-01-01',
            'note' => 'nullable|string|max:255',
        ]);

        $this->service->addEntry(
            (int) $id,
            $validated['type'],
            (float) $validated['amount'],
            $validated['date'],
            $validated['note'] ?? null
        );

        return redirect()->route('udhari.parties.show', $id)->with('success', 'Entry recorded successfully');
    }

    public function destroyEntry($id)
    {
        $entry = UdhariEntry::where('id', $id)->where('user_id', auth()->id())->firstOrFail();
        $partyId = $entry->party_id;

        $this->service->deleteEntry((int) $id);

        return redirect()->route('udhari.parties.show', $partyId)->with('success', 'Entry removed successfully');
    }
}
