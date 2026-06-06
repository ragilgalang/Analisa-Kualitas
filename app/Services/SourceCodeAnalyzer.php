<?php
/**
 * Engine Utama Analisis Metrik Perangkat Lunak
 * Software Quality Metrics Analyzer
 */

namespace App\Services;

class SourceCodeAnalyzer {
    private $code;
    private $language;
    private $stripped_code;
    
    private $loc = 0;
    private $kloc = 0;
    private $blank_lines = 0;
    private $comment_lines = 0;
    private $logical_lines = 0;
    
    private $operators = [];
    private $operands = [];
    private $halstead_results = [];
    
    private $complexity = 1;
    private $complexity_category = 'Baik';

    public function __construct($code, $language) {
        $this->code = str_replace(["\r\n", "\r"], "\n", $code);
        $this->language = strtolower($language);
    }

    public function analyze() {
        $this->calculateLOC();
        $this->stripCommentsAndStrings();
        $this->calculateHalstead();
        $this->calculateCyclomaticComplexity();
        return $this->getResults();
    }

    private function calculateLOC() {
        $lines = explode("\n", $this->code);
        $this->loc = count($lines);
        $this->kloc = round($this->loc / 1000, 4);
        $in_multiline_comment = false;
        
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') { $this->blank_lines++; continue; }

            if ($this->language === 'python') {
                if (preg_match('/^(\'\'\'|""")/', $trimmed) || preg_match('/(\'\'\'|""")$/', $trimmed)) {
                    $this->comment_lines++;
                    if (substr_count($trimmed, "'''") >= 2 || substr_count($trimmed, '"""') >= 2) continue;
                    $in_multiline_comment = !$in_multiline_comment;
                    continue;
                }
                if ($in_multiline_comment) { $this->comment_lines++; continue; }
                if (strpos($trimmed, '#') === 0) { $this->comment_lines++; continue; }
            } else {
                if ($in_multiline_comment) {
                    $this->comment_lines++;
                    if (strpos($trimmed, '*/') !== false) $in_multiline_comment = false;
                    continue;
                }
                if (strpos($trimmed, '/*') === 0) {
                    $this->comment_lines++;
                    if (strpos($trimmed, '*/') === false) $in_multiline_comment = true;
                    continue;
                }
                if (strpos($trimmed, '//') === 0 || ($this->language === 'php' && strpos($trimmed, '#') === 0)) {
                    $this->comment_lines++; continue;
                }
            }
        }
        $this->logical_lines = max(0, $this->loc - $this->blank_lines - $this->comment_lines);
    }

    private function stripCommentsAndStrings() {
        $temp_code = $this->code;
        if ($this->language === 'python') {
            $temp_code = preg_replace('/(\'\'\'[\s\S]*?\'\'\'|"""[\s\S]*?""")/', '', $temp_code);
            $temp_code = preg_replace('/#[^\n]*/', '', $temp_code);
        } elseif ($this->language === 'html') {
            // Hapus komentar HTML <!-- ... -->
            $temp_code = preg_replace('/<!--[\s\S]*?-->/', '', $temp_code);
            // Hapus komentar JS di dalam script tag
            $temp_code = preg_replace('/\/\*[\s\S]*?\*\//', '', $temp_code);
            $temp_code = preg_replace('/\/\/[^\n]*/', '', $temp_code);
        } else {
            $temp_code = preg_replace('/\/\*[\s\S]*?\*\//', '', $temp_code);
            $temp_code = preg_replace('/\/\/[^\n]*/', '', $temp_code);
            if ($this->language === 'php') {
                $temp_code = preg_replace('/#[^\n]*/', '', $temp_code);
            }
        }
        $strings = [];
        $temp_code = preg_replace_callback('/("([^"\\\\]|\\\\.)*"|\'([^\'\\\\]|\\\\.)*\')/', function($matches) use (&$strings) {
            $strings[] = $matches[0];
            return ' __STR_LITERAL__ ';
        }, $temp_code);
        $this->operands = array_merge($this->operands, $strings);
        $this->stripped_code = $temp_code;
    }

    private function calculateHalstead() {
        $operators_list = [];
        $operands_list = $this->operands;

        $stripped_no_numbers = preg_replace_callback('/\b\d+(\.\d+)?\b/', function($matches) use (&$operands_list) {
            $operands_list[] = $matches[0];
            return ' __NUM_LITERAL__ ';
        }, $this->stripped_code);

        $operator_regexes = [
            '===' => '/===/', '!==' => '/!==/', '<<=' => '/<<=/', '>>=' => '/>>=/',
            '**=' => '/\*\*=/', '<=>' => '/<=>/', '++' => '/\+\+/', '--' => '/--/',
            '**' => '/\*\*/', '+=' => '/\+=/', '-=' => '/-=/', '*=' => '/\*=/',
            '/=' => '/\/=/', '%=' => '/%=/', '&=' => '/&=/', '|=' => '/\|=/',
            '^=' => '/\^=/', '==' => '/==/', '!=' => '/!=/', '<=' => '/<=/',
            '>=' => '/>=/', '&&' => '/&&/', '||' => '/\|\|/', '->' => '/->/',
            '::' => '/::/', '<<' => '/<</', '>>' => '/>>/',
            '+' => '/\+/', '-' => '/-/', '*' => '/\*/', '/' => '/\//', '%' => '/%/',
            '=' => '/=/', '<' => '/</', '>' => '/>/', '!' => '/!/', '&' => '/&/',
            '|' => '/\|/', '^' => '/\^/', '~' => '/~/', '?' => '/\?/', ':' => '/:/',
            '(' => '/\(/', ')' => '/\)/', '[' => '/\[/', ']' => '/\]/',
            '{' => '/\{/', '}' => '/\}/', ';' => '/;/', ',' => '/,/'
        ];

        $working_code = $stripped_no_numbers;
        foreach ($operator_regexes as $op => $pattern) {
            $count = preg_match_all($pattern, $working_code);
            if ($count > 0) {
                for ($i = 0; $i < $count; $i++) $operators_list[] = $op;
                $working_code = preg_replace($pattern, ' ', $working_code);
            }
        }

        $keywords = [];
        switch ($this->language) {
            case 'php': $keywords = ['if','else','elseif','for','foreach','while','do','switch','case','break','continue','return','try','catch','finally','function','class','public','private','protected','extends','implements','use','namespace','new','require','include','echo']; break;
            case 'javascript': $keywords = ['if','else','for','while','do','switch','case','break','continue','return','try','catch','finally','function','class','let','const','var','new','import','export','typeof','instanceof']; break;
            case 'java': $keywords = ['if','else','for','while','do','switch','case','break','continue','return','try','catch','finally','class','public','private','protected','extends','implements','new','import','package','void','int','double','float','char','boolean']; break;
            case 'python': $keywords = ['if','else','elif','for','while','break','continue','return','try','except','finally','def','class','import','from','in','is','lambda','pass','and','or','not','print']; break;
            case 'html': $keywords = ['if','else','for','while','function','var','let','const','return','class','import','export']; break;
        }

        foreach ($keywords as $kw) {
            $count = preg_match_all('/\b' . $kw . '\b/', $working_code);
            if ($count > 0) {
                for ($i = 0; $i < $count; $i++) $operators_list[] = $kw;
                $working_code = preg_replace('/\b' . $kw . '\b/', ' ', $working_code);
            }
        }

        $working_code = str_replace(['__STR_LITERAL__', '__NUM_LITERAL__'], ' ', $working_code);
        $id_pattern = ($this->language === 'php') ? '/\b\$?[a-zA-Z_]\w*\b/' : '/\b[a-zA-Z_]\w*\b/';
        if (preg_match_all($id_pattern, $working_code, $matches)) {
            foreach ($matches[0] as $match) $operands_list[] = $match;
        }

        $operands_list = array_values(array_filter(array_map('trim', $operands_list)));
        $operators_list = array_values(array_filter(array_map('trim', $operators_list)));
        $this->operators = $operators_list;
        $this->operands = $operands_list;

        $n1 = count(array_unique($this->operators));
        $n2 = count(array_unique($this->operands));
        $N1 = count($this->operators);
        $N2 = count($this->operands);
        $vocabulary = $n1 + $n2;
        $length = $N1 + $N2;
        $volume = $vocabulary > 0 ? $length * log($vocabulary, 2) : 0;
        $difficulty = $n2 > 0 ? ($n1 / 2) * ($N2 / $n2) : 0;
        $effort = $difficulty * $volume;

        $this->halstead_results = [
            'n1' => $n1, 'n2' => $n2, 'N1' => $N1, 'N2' => $N2,
            'vocabulary' => $vocabulary, 'length' => $length,
            'volume' => round($volume, 2), 'difficulty' => round($difficulty, 2),
            'effort' => round($effort, 2), 'time' => round($effort / 18, 2),
            'bugs' => round($volume / 3000, 3)
        ];
    }

    private function calculateCyclomaticComplexity() {
        $decision_points = 0;
        $keywords = ($this->language === 'python')
            ? ['if', 'elif', 'for', 'while', 'except', 'and', 'or']
            : ['if', 'elseif', 'else if', 'for', 'foreach', 'while', 'catch', 'case'];

        foreach ($keywords as $kw) {
            $pattern = '/\b' . str_replace(' ', '\s+', $kw) . '\b/';
            $decision_points += preg_match_all($pattern, $this->stripped_code);
        }
        if ($this->language !== 'python') {
            $decision_points += substr_count($this->stripped_code, '&&');
            $decision_points += substr_count($this->stripped_code, '||');
            $decision_points += substr_count($this->stripped_code, '?');
        }
        $this->complexity = $decision_points + 1;
        if ($this->complexity <= 10) $this->complexity_category = 'Baik';
        elseif ($this->complexity <= 20) $this->complexity_category = 'Sedang';
        else $this->complexity_category = 'Rendah';
    }

    private function generateSuggestions() {
        $suggestions = [];
        if ($this->complexity > 20) {
            $suggestions[] = "Cyclomatic Complexity terlalu tinggi ({$this->complexity}). Pecah fungsi besar menjadi fungsi-fungsi kecil (modularisasi).";
            $suggestions[] = "Kurangi nested loops/conditions untuk meningkatkan keterbacaan.";
        } elseif ($this->complexity > 10) {
            $suggestions[] = "Cyclomatic Complexity sedang ({$this->complexity}). Pertimbangkan penyederhanaan logika percabangan.";
        }
        if ($this->halstead_results['difficulty'] > 30) {
            $suggestions[] = "Halstead Difficulty tinggi ({$this->halstead_results['difficulty']}). Refaktor nama variabel agar lebih deskriptif.";
        }
        if ($this->loc > 150) {
            $suggestions[] = "File cukup besar ({$this->loc} baris). Pisahkan logika bisnis dan rendering ke file terpisah (SRP).";
        }
        $comment_ratio = $this->loc > 0 ? ($this->comment_lines / $this->loc) * 100 : 0;
        if ($comment_ratio < 10) {
            $suggestions[] = "Dokumentasi/komentar sangat rendah (" . round($comment_ratio, 1) . "%). Tambahkan PHPDoc/JSDoc pada fungsi dan kelas penting.";
        }
        if (empty($suggestions)) {
            $suggestions[] = "Kualitas kode sangat baik secara metrik. Pertahankan standar penulisan yang bersih dan terdokumentasi.";
        }
        return $suggestions;
    }

    private function generateMermaidFlowchart() {
        $safeCode = $this->stripped_code;

        // Hapus Blade @php...@endphp blocks
        $safeCode = preg_replace('/@php[\s\S]*?@endphp/i', '', $safeCode);
        // Hapus Blade/Twig directives
        $safeCode = preg_replace('/@[a-zA-Z]+(\s*\(.*?\))?/', ' ', $safeCode);
        // Hapus Blade raw echo {!! ... !!}
        $safeCode = preg_replace('/\{!![\s\S]*?!!\}/', ' ', $safeCode);
        // Hapus Blade echo {{ ... }}
        $safeCode = preg_replace('/\{\{[\s\S]*?\}\}/', ' ', $safeCode);
        // Hapus semua HTML/XML tags
        $safeCode = preg_replace('/<[^>]+>/', ' ', $safeCode);
        // Hapus HTML entities
        $safeCode = preg_replace('/&[a-zA-Z]+;|&#\d+;/', ' ', $safeCode);
        // Hapus karakter non-ASCII (Arab, CJK, dsb)
        $safeCode = preg_replace('/[^\x00-\x7F]+/', ' ', $safeCode);
        // Hapus sisa tanda kurung kurawal liar yang bisa merusak Mermaid
        $safeCode = preg_replace('/\{[^}]{0,50}\}/', ' ', $safeCode);

        $lines = explode("\n", $safeCode);

        $keywords = ($this->language === 'python')
            ? ['if', 'elif', 'for', 'while', 'except']
            : ['if', 'elseif', 'for', 'foreach', 'while', 'catch', 'case', 'switch'];

        // Kumpulkan decision nodes terlebih dahulu
        $decisions = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;
            // Batasi jumlah maksimal agar grafik tidak terlalu panjang ke bawah
            if (count($decisions) >= 8) break;

            $kwFound = '';
            $conditionText = '';
            foreach ($keywords as $kw) {
                // Ambil kondisi setelah keyword hingga tanda kurung atau kurawal
                if (preg_match('/\b' . preg_quote($kw, '/') . '\b\s*(\(?[^\{;:]*\)?)/i', $line, $matches)) {
                    $kwFound = strtoupper($kw);
                    $cond = trim($matches[1]);
                    if (!empty($cond)) {
                        // Batasi panjang teks kondisi agar node tidak raksasa
                        $cond = substr($cond, 0, 20);
                        $conditionText = $cond . (strlen($matches[1]) > 20 ? '...' : '');
                    }
                    break;
                }
            }
            if (!$kwFound && $this->language !== 'python' && strpos($line, '?') !== false) {
                $kwFound = 'TERNARY';
                $conditionText = '... ? ... : ...';
            }
            if ($kwFound) {
                $decisions[] = [
                    'kw' => $kwFound,
                    'text' => $conditionText ?: '...'
                ];
            }
        }

        // Build graph
        $lines_out = [];
        $lines_out[] = 'graph TD';
        $lines_out[] = '    classDef startEnd fill:#1f1b4a,stroke:#7b68ee,stroke-width:2px,color:#fff';
        $lines_out[] = '    classDef normal fill:#eaffea,stroke:#90ee90,stroke-width:2px,color:#333';
        $lines_out[] = '    classDef decision fill:#f4eaff,stroke:#d8b4e2,stroke-width:2px,color:#333';
        $lines_out[] = '';

        // Node definitions
        $lines_out[] = '    START([START])';
        if (count($decisions) === 0) {
            $lines_out[] = '    N1[Eksekusi Kode Berurutan]';
        }

        $total = count($decisions);
        for ($i = 1; $i <= $total; $i++) {
            $kw = $decisions[$i - 1]['kw'];
            $text = $decisions[$i - 1]['text'];
            // Bersihkan teks untuk Mermaid
            $text = str_replace(['"', "'", '[', ']', '{', '}', '(', ')', '<', '>'], ' ', $text);
            $text = trim(preg_replace('/\s+/', ' ', $text));
            
            // Menggunakan node Belah Ketupat (Rhombus) untuk Decision
            $lines_out[] = "    D{$i}{\"{$kw} {$text}\"}";
            // Node biasa untuk blok eksekusi
            $lines_out[] = "    T{$i}[\"Jalankan Blok\"]";
        }
        $lines_out[] = '    END([END])';
        $lines_out[] = '';

        // Edge definitions
        if ($total === 0) {
            $lines_out[] = '    START --> N1 --> END';
        } else {
            $lines_out[] = '    START --> D1';
            for ($i = 1; $i <= $total; $i++) {
                $lines_out[] = "    D{$i} -->|True| T{$i}";
                $lines_out[] = "    T{$i} --> " . ($i < $total ? "D".($i+1) : "END");
                $lines_out[] = "    D{$i} -->|False| " . ($i < $total ? "D".($i+1) : "END");
            }
        }
        $lines_out[] = '';

        // Class assignments
        $lines_out[] = '    class START,END startEnd';
        if ($total === 0) {
            $lines_out[] = '    class N1 normal';
        } else {
            $tList = implode(',', array_map(fn($i) => "T{$i}", range(1, $total)));
            $dList = implode(',', array_map(fn($i) => "D{$i}", range(1, $total)));
            $lines_out[] = "    class {$tList} normal";
            $lines_out[] = "    class {$dList} decision";
        }

        return implode("\n", $lines_out);
    }

    public function getResults() {
        $comment_ratio = $this->loc > 0 ? round(($this->comment_lines / $this->loc) * 100, 1) : 0;
        return [
            'language' => ucfirst($this->language),
            'loc' => $this->loc, 'kloc' => $this->kloc,
            'blank_lines' => $this->blank_lines, 'comment_lines' => $this->comment_lines,
            'comment_ratio' => $comment_ratio, 'logical_lines' => $this->logical_lines,
            'halstead' => $this->halstead_results,
            'complexity' => $this->complexity, 'complexity_category' => $this->complexity_category,
            'suggestions' => $this->generateSuggestions(),
            'mermaid_graph' => $this->generateMermaidFlowchart(),
            'analyzed_at' => date('Y-m-d H:i:s')
        ];
    }
}