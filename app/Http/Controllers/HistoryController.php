<?php

namespace App\Http\Controllers;

use App\Models\AnalysisHistory;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    public function index()
    {
        $historyList = AnalysisHistory::with('metricResult')
            ->orderBy('analyzed_at', 'desc')
            ->get();

        return view('history.index', compact('historyList'));
    }

    public function destroy($id)
    {
        try {
            $history = AnalysisHistory::findOrFail($id);
            $history->delete(); // Automatically cascades to metric_results if FK is configured
            return redirect()->route('history.index')->with('success', 'Riwayat berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->route('history.index')->with('error', 'Gagal menghapus riwayat: ' . $e->getMessage());
        }
    }
}
