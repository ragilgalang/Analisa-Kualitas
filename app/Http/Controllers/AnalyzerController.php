<?php

namespace App\Http\Controllers;

use App\Models\AnalysisHistory;
use App\Models\MetricResult;
use App\Services\SourceCodeAnalyzer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyzerController extends Controller
{
    public function index(Request $request)
    {
        // Ambil hasil dari session jika ada (setelah redirect PRG)
        $results      = session('analysis_results');
        $pasted_code  = session('pasted_code');
        $selected_lang = session('selected_lang', 'php');
        $filename     = session('filename');

        return view('analyzer.index', compact('results', 'pasted_code', 'selected_lang', 'filename'));
    }

    public function analyze(Request $request)
    {
        $request->validate([
            'code_content' => 'required|string',
            'language'     => 'required|string',
            'filename'     => 'nullable|string',
        ]);

        $pasted_code   = $request->input('code_content');
        $selected_lang = $request->input('language');
        $filename      = $request->input('filename');

        if (empty($filename)) {
            $extensions = [
                'php'        => 'code.php',
                'javascript' => 'code.js',
                'java'       => 'Code.java',
                'python'     => 'code.py',
                'html'       => 'index.html'
            ];
            $filename = $extensions[$selected_lang] ?? 'source_code.txt';
        }

        try {
            $analyzer = new SourceCodeAnalyzer($pasted_code, $selected_lang);
            $results  = $analyzer->analyze();

            DB::beginTransaction();

            $history = AnalysisHistory::create([
                'filename' => $filename,
                'language' => $results['language'],
            ]);

            MetricResult::create([
                'analysis_id'   => $history->id,
                'loc'           => $results['loc'],
                'kloc'          => $results['kloc'],
                'vocabulary'    => $results['halstead']['vocabulary'],
                'length_metric' => $results['halstead']['length'],
                'volume'        => $results['halstead']['volume'],
                'difficulty'    => $results['halstead']['difficulty'],
                'effort'        => $results['halstead']['effort'],
                'complexity'    => $results['complexity'],
                'source_code'   => $pasted_code,
            ]);

            DB::commit();

            // PRG Pattern: simpan ke session lalu redirect ke GET
            return redirect()->route('home')->with([
                'analysis_results' => $results,
                'pasted_code'      => $pasted_code,
                'selected_lang'    => $selected_lang,
                'filename'         => $filename,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyimpan hasil analisis: ' . $e->getMessage())
                         ->withInput();
        }
    }
}
