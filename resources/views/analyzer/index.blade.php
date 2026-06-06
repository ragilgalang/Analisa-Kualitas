@extends('layouts.app')

@section('content')
<div class="row align-items-start">

    <!-- ===================== KOLOM KIRI: EDITOR ===================== -->
    <div class="col-lg-6 mb-4" style="max-height:85vh;overflow-y:auto;padding-right:15px;">
        <div class="glass-card p-4">
            <h4 class="fw-bold text-white mb-3 d-flex align-items-center">
                <i class="bi bi-code-square text-cyan me-2"></i> Input Source Code
            </h4>

            @if (session('error'))
                <div class="alert alert-danger-custom d-flex align-items-center mb-3">
                    <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger-custom d-flex align-items-center mb-3">
                    <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                    <div>
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <form action="{{ route('analyze') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <div id="upload_zone" class="upload-zone">
                        <i class="bi bi-cloud-arrow-up text-cyan fs-1 mb-2 d-block"></i>
                        <span class="fw-semibold text-white d-block mb-1">Tarik &amp; Lepas File Di Sini</span>
                        <span class="text-muted-custom small">Mendukung berkas: .php, .js, .java, .py</span>
                        <div id="file_name_display"></div>
                    </div>
                    <input type="file" id="file_input" class="d-none" accept=".php,.js,.java,.py">
                </div>

                <input type="hidden" id="filename" name="filename" value="{{ old('filename', $filename ?? '') }}">

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label for="language" class="form-label text-light-custom small fw-medium">Bahasa Pemrograman</label>
                        <select class="form-select" id="language" name="language">
                            <option value="php"        {{ (old('language', $selected_lang ?? '') === 'php')        ? 'selected' : '' }}>PHP</option>
                            <option value="javascript" {{ (old('language', $selected_lang ?? '') === 'javascript') ? 'selected' : '' }}>JavaScript</option>
                            <option value="java"       {{ (old('language', $selected_lang ?? '') === 'java')       ? 'selected' : '' }}>Java</option>
                            <option value="python"     {{ (old('language', $selected_lang ?? '') === 'python')     ? 'selected' : '' }}>Python</option>
                            <option value="html"       {{ (old('language', $selected_lang ?? '') === 'html')       ? 'selected' : '' }}>HTML</option>
                        </select>
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary-custom w-100 py-2">
                            <i class="bi bi-play-circle me-1"></i> Mulai Analisis
                        </button>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label text-light-custom small fw-medium">Atau Tempel Kode Sumber di Bawah Ini</label>
                    <div class="editor-container">
                        <div class="editor-wrapper">
                            <div id="line_numbers" class="line-numbers"></div>
                            <textarea id="code_content" name="code_content" class="code-textarea"
                                placeholder="// Tempel atau ketik kode sumber Anda di sini..."
                                required>{{ old('code_content', $pasted_code ?? '') }}</textarea>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <!-- /KOLOM KIRI -->

    <!-- ===================== KOLOM KANAN: HASIL ===================== -->
    <div class="col-lg-6 mb-4" style="max-height:85vh;overflow-y:auto;padding-right:15px;">

        @if (isset($results) && $results)

            @php
            $badge_class = 'badge-success-custom';
            $text_color  = 'text-green';
            if ($results['complexity_category'] === 'Sedang') {
                $badge_class = 'badge-warning-custom';
                $text_color  = 'text-yellow';
            } elseif ($results['complexity_category'] === 'Rendah') {
                $badge_class = 'badge-danger-custom';
                $text_color  = 'text-red';
            }
            @endphp

            <div class="glass-card p-4 mb-4">

                <!-- Header Hasil -->
                <div class="d-flex align-items-center justify-content-between mb-4">
                    <h4 class="fw-bold text-white mb-0 d-flex align-items-center">
                        <i class="bi bi-clipboard2-data text-cyan me-2"></i> Hasil Analisis Metrik
                    </h4>
                    <span class="badge-custom {{ $badge_class }}">
                        Kualitas: {{ $results['complexity_category'] }}
                    </span>
                </div>

                <!-- Info Berkas -->
                <div class="p-3 rounded-3 bg-secondary bg-opacity-10 border border-secondary border-opacity-10 mb-4">
                    <div class="row text-center text-md-start">
                        <div class="col-md-6 mb-2 mb-md-0">
                            <small class="text-muted-custom d-block">Nama Berkas:</small>
                            <span class="fw-semibold text-white">{{ $filename }}</span>
                        </div>
                        <div class="col-md-6">
                            <small class="text-muted-custom d-block">Bahasa Pemrograman:</small>
                            <span class="fw-semibold text-white">
                                <i class="bi bi-tag-fill text-cyan me-1"></i>{{ $results['language'] }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Metrik Dasar -->
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-3">
                        <div class="metric-mini-card text-center">
                            <small class="text-muted-custom d-block">LOC</small>
                            <span class="fs-4 fw-bold text-white">{{ number_format($results['loc']) }}</span>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="metric-mini-card text-center">
                            <small class="text-muted-custom d-block">KLOC</small>
                            <span class="fs-4 fw-bold text-cyan">{{ number_format($results['kloc'], 4) }}</span>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="metric-mini-card text-center">
                            <small class="text-muted-custom d-block">Complexity</small>
                            <span class="fs-4 fw-bold {{ $text_color }}">{{ number_format($results['complexity']) }}</span>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="metric-mini-card text-center">
                            <small class="text-muted-custom d-block">Komentar</small>
                            <span class="fs-4 fw-bold text-white">{{ $results['comment_ratio'] }}%</span>
                        </div>
                    </div>
                </div>

                <!-- Tab Nav -->
                <ul class="nav nav-tabs border-secondary border-opacity-10 mb-3" id="resultsTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link text-white active border-0 bg-transparent py-2 px-3 fw-medium"
                            id="halstead-tab" data-bs-toggle="tab" data-bs-target="#halstead-pane"
                            type="button" role="tab">Metrik Halstead</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link text-white border-0 bg-transparent py-2 px-3 fw-medium"
                            id="radar-tab" data-bs-toggle="tab" data-bs-target="#radar-pane"
                            type="button" role="tab">Profil Radar</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link text-white border-0 bg-transparent py-2 px-3 fw-medium"
                            id="cfg-tab" data-bs-toggle="tab" data-bs-target="#cfg-pane"
                            type="button" role="tab">Aliran Diagram CFG</button>
                    </li>
                </ul>

                <!-- Tab Content -->
                <div class="tab-content text-light-custom" id="resultsTabContent">

                    <!-- Tab: Halstead -->
                    <div class="tab-pane fade show active" id="halstead-pane" role="tabpanel" tabindex="0">
                        <style>
                            .pulse-card {
                                background: rgba(30, 41, 59, 0.5);
                                border: 1px solid rgba(255, 255, 255, 0.05);
                                border-radius: 0.75rem;
                                transition: all 0.2s ease;
                            }
                            .pulse-card:hover {
                                background: rgba(30, 41, 59, 0.8);
                                border-color: rgba(255, 255, 255, 0.1);
                                transform: translateY(-2px);
                            }
                            .pulse-label {
                                font-size: 0.75rem;
                                letter-spacing: 0.05em;
                                color: #94a3b8;
                            }
                        </style>
                        <div class="row g-3">
                            <!-- Baris 1: Operator & Operand -->
                            <div class="col-6 col-md-3">
                                <div class="pulse-card p-3 h-100 d-flex flex-column">
                                    <span class="pulse-label text-uppercase fw-semibold mb-2">Operator Unik (n1)</span>
                                    <span class="fs-4 fw-bold text-white mt-auto">{{ number_format($results['halstead']['n1']) }}</span>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="pulse-card p-3 h-100 d-flex flex-column">
                                    <span class="pulse-label text-uppercase fw-semibold mb-2">Operand Unik (n2)</span>
                                    <span class="fs-4 fw-bold text-white mt-auto">{{ number_format($results['halstead']['n2']) }}</span>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="pulse-card p-3 h-100 d-flex flex-column">
                                    <span class="pulse-label text-uppercase fw-semibold mb-2">Total Operator (N1)</span>
                                    <span class="fs-4 fw-bold text-white mt-auto">{{ number_format($results['halstead']['N1']) }}</span>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="pulse-card p-3 h-100 d-flex flex-column">
                                    <span class="pulse-label text-uppercase fw-semibold mb-2">Total Operand (N2)</span>
                                    <span class="fs-4 fw-bold text-white mt-auto">{{ number_format($results['halstead']['N2']) }}</span>
                                </div>
                            </div>

                            <!-- Baris 2: Vocabulary, Length, Volume -->
                            <div class="col-12 col-md-4">
                                <div class="pulse-card p-3 h-100 d-flex flex-column position-relative overflow-hidden">
                                    <div class="position-absolute opacity-10" style="right:-10px; bottom:-10px;">
                                        <i class="bi bi-book fs-1"></i>
                                    </div>
                                    <span class="pulse-label text-uppercase fw-semibold mb-2">Vocabulary (n)</span>
                                    <span class="fs-3 fw-bold text-cyan mt-auto">{{ number_format($results['halstead']['vocabulary']) }}</span>
                                </div>
                            </div>
                            <div class="col-12 col-md-4">
                                <div class="pulse-card p-3 h-100 d-flex flex-column position-relative overflow-hidden">
                                    <div class="position-absolute opacity-10" style="right:-10px; bottom:-10px;">
                                        <i class="bi bi-rulers fs-1"></i>
                                    </div>
                                    <span class="pulse-label text-uppercase fw-semibold mb-2">Length (N)</span>
                                    <span class="fs-3 fw-bold text-cyan mt-auto">{{ number_format($results['halstead']['length']) }}</span>
                                </div>
                            </div>
                            <div class="col-12 col-md-4">
                                <div class="pulse-card p-3 h-100 d-flex flex-column position-relative overflow-hidden">
                                    <div class="position-absolute opacity-10" style="right:-10px; bottom:-10px;">
                                        <i class="bi bi-box fs-1"></i>
                                    </div>
                                    <span class="pulse-label text-uppercase fw-semibold mb-2">Volume (V)</span>
                                    <span class="fs-3 fw-bold text-cyan mt-auto">{{ number_format($results['halstead']['volume'], 2) }}</span>
                                </div>
                            </div>

                            <!-- Baris 3: Difficulty, Effort, Time, Bugs -->
                            <div class="col-6 col-md-3">
                                <div class="pulse-card p-3 h-100 d-flex flex-column">
                                    <span class="pulse-label text-uppercase fw-semibold mb-2">Difficulty (D)</span>
                                    <span class="fs-4 fw-bold text-magenta mt-auto">{{ number_format($results['halstead']['difficulty'], 2) }}</span>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="pulse-card p-3 h-100 d-flex flex-column">
                                    <span class="pulse-label text-uppercase fw-semibold mb-2">Effort (E)</span>
                                    <span class="fs-4 fw-bold text-magenta mt-auto">{{ number_format($results['halstead']['effort'], 2) }}</span>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="pulse-card p-3 h-100 d-flex flex-column">
                                    <span class="pulse-label text-uppercase fw-semibold mb-2">Time (T)</span>
                                    <span class="fs-4 fw-bold text-warning mt-auto">{{ number_format($results['halstead']['time'], 2) }} <span class="fs-6 fw-normal text-muted-custom">dtk</span></span>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="pulse-card p-3 h-100 d-flex flex-column">
                                    <span class="pulse-label text-uppercase fw-semibold mb-2">Delivered Bugs</span>
                                    <span class="fs-4 fw-bold text-danger mt-auto">{{ number_format($results['halstead']['bugs'], 3) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- /Tab Halstead -->

                    <!-- Tab: Radar -->
                    <div class="tab-pane fade" id="radar-pane" role="tabpanel" tabindex="0">
                        <div class="radar-chart-container mt-4 mx-auto" style="max-width:550px; height:400px; position:relative;">
                            <canvas id="radarChartCanvas"></canvas>
                        </div>
                        <div class="text-center mt-3">
                            <span class="badge bg-secondary bg-opacity-25 text-light-custom fw-normal px-3 py-2 rounded-pill">
                                <i class="bi bi-info-circle me-1"></i> Nilai dinormalisasi 0-100% untuk perbandingan visual
                            </span>
                        </div>
                    </div>
                    <!-- /Tab Radar -->

                    <!-- Tab: CFG -->
                    <div class="tab-pane fade" id="cfg-pane" role="tabpanel" tabindex="0">
                        @if (!empty($results['mermaid_graph']))
                            <!-- Simpan raw text Mermaid di textarea, render via JS -->
                            <!-- Simpan raw text Mermaid di textarea, render via JS -->
                            <textarea id="mermaid-source" class="d-none">{{ $results['mermaid_graph'] }}</textarea>
                            
                            <!-- Kontainer SVG dengan Header dan Tombol Download -->
                            <div class="bg-white rounded p-4 mt-3" style="border:1px solid #e0e0e0; min-height:300px;">
                                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 pb-3 border-bottom">
                                    <h6 class="text-dark fw-bold mb-3 mb-md-0">
                                        <i class="bi bi-diagram-2 text-cyan me-2"></i>Peta Aliran Kendali (CFG)
                                    </h6>
                                    <button type="button" onclick="downloadCFG()" id="cfg-download-btn" class="btn btn-sm px-4 py-2 fw-semibold"
                                        style="display:none; background:linear-gradient(135deg,#7b68ee,#00bcd4); color:#fff; border:none; border-radius:8px; box-shadow:0 4px 10px rgba(0,188,212,0.2); transition:all 0.3s ease;">
                                        <i class="bi bi-download me-2"></i>Download CFG (PNG)
                                    </button>
                                </div>
                                <div id="cfg-render-container" class="text-center" style="overflow:auto; max-height:600px;"></div>
                            </div>
                        @else
                            <div class="alert alert-warning mt-3">
                                CFG tidak dapat dibuat dari source code yang dianalisis.
                            </div>
                        @endif
                    </div>
                    <!-- /Tab CFG -->

                </div>
                <!-- /Tab Content -->

            </div>
            <!-- /glass-card hasil -->

            <!-- Saran Refaktorisasi -->
            <div class="glass-card p-4">
                <h5 class="fw-bold text-white mb-4 d-flex align-items-center pb-3 border-bottom border-secondary border-opacity-25">
                    <i class="bi bi-lightbulb-fill text-warning fs-4 me-2"></i> Insight & Rekomendasi
                </h5>
                <div class="d-flex flex-column gap-3">
                    @foreach ($results['suggestions'] as $suggestion)
                        <div class="p-3 rounded-3" style="background: rgba(255, 255, 255, 0.03); border-left: 4px solid #00bcd4;">
                            <div class="d-flex">
                                <i class="bi bi-arrow-right-short text-cyan fs-5 me-2" style="margin-top:-2px;"></i>
                                <span class="text-light-custom" style="line-height: 1.6;">{{ $suggestion }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            @push('scripts')
            <!-- Radar chart init -->
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                var radarData = {
                    loc:        {{ (int)$results['loc'] }},
                    complexity: {{ (int)$results['complexity'] }},
                    difficulty: {{ (float)$results['halstead']['difficulty'] }},
                    volume:     {{ (float)$results['halstead']['volume'] }},
                    effort:     {{ (float)$results['halstead']['effort'] }}
                };
                if (typeof initRadarChart === 'function') {
                    initRadarChart('radarChartCanvas', radarData);
                }
            });
            </script>
            @endpush

        @else

            <div class="glass-card p-5 text-center d-flex flex-column align-items-center justify-content-center"
                 style="min-height:450px;">
                <div class="brand-logo-container mb-4 d-flex align-items-center justify-content-center">
                    <i class="bi bi-code-slash text-cyan fs-2"></i>
                </div>
                <h4 class="fw-bold text-white mb-3">Belum Ada Analisis yang Berjalan</h4>
                <p class="text-muted-custom px-md-4 small mb-4">
                    Gunakan panel editor di sebelah kiri untuk memasukkan kode sumber. Anda dapat menarik &amp;
                    melepas file (.php, .js, .java, .py) atau menempelkan teks kode secara manual, kemudian klik
                    tombol <strong class="text-white">Mulai Analisis</strong>.
                </p>
                <div class="d-flex flex-wrap gap-2 justify-content-center">
                    <span class="badge-custom badge-success-custom"><i class="bi bi-check-circle me-1"></i>LOC &amp; KLOC</span>
                    <span class="badge-custom badge-success-custom"><i class="bi bi-check-circle me-1"></i>Halstead Metrics</span>
                    <span class="badge-custom badge-success-custom"><i class="bi bi-check-circle me-1"></i>Cyclomatic Complexity</span>
                </div>
            </div>

        @endif

    </div>
    <!-- /KOLOM KANAN -->

</div>

@push('scripts')
<script>
(function() {
    var textarea   = document.getElementById('code_content');
    var langSelect = document.getElementById('language');
    if (!textarea) return;

    if (textarea.value.trim() === '') {
        var saved     = localStorage.getItem('sqa_code');
        var savedLang = localStorage.getItem('sqa_lang');
        if (saved) {
            textarea.value = saved;
            var lineNums = document.getElementById('line_numbers');
            if (lineNums) {
                var lines = saved.split('\n'), html = '';
                for (var i = 1; i <= lines.length; i++) html += '<div>' + i + '</div>';
                lineNums.innerHTML = html;
            }
        }
        if (savedLang && langSelect) langSelect.value = savedLang;
    } else {
        localStorage.setItem('sqa_code', textarea.value);
        if (langSelect) localStorage.setItem('sqa_lang', langSelect.value);
    }

    textarea.addEventListener('input', function() {
        localStorage.setItem('sqa_code', textarea.value);
    });
    if (langSelect) {
        langSelect.addEventListener('change', function() {
            localStorage.setItem('sqa_lang', langSelect.value);
        });
    }
})();
</script>
@endpush
@endsection