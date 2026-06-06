<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Software Quality Analyzer</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <!-- Google Fonts: Outfit & JetBrains Mono -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
</head>
<body>

<!-- Header Navigasi -->
<header class="app-header py-3 mb-4">
    <div class="container">
        <div class="d-flex flex-wrap align-items-center justify-content-between">
            <!-- Brand Logo -->
            <a href="{{ route('home') }}" class="d-flex align-items-center mb-2 mb-lg-0 text-white text-decoration-none">
                <i class="bi bi-cpu text-cyan fs-3 me-2"></i>
                <span class="fs-5 fw-bold tracking-tight">Software Quality <span class="text-cyan">Analyzer</span></span>
            </a>

            <!-- Navigasi Utama -->
            <ul class="nav col-12 col-lg-auto me-lg-auto mb-2 justify-content-center mb-md-0 ms-lg-4">
                <li>
                    <a href="{{ route('home') }}" class="nav-link-custom me-2 d-flex align-items-center {{ request()->routeIs('home', 'analyze') ? 'active' : '' }}">
                        <i class="bi bi-code-slash me-1.5"></i> Analisis Kode
                    </a>
                </li>
                <li>
                    <a href="{{ route('history.index') }}" class="nav-link-custom d-flex align-items-center {{ request()->routeIs('history.*') ? 'active' : '' }}">
                        <i class="bi bi-clock-history me-1.5"></i> Riwayat Analisis
                    </a>
                </li>
            </ul>
        </div>
    </div>
</header>

<main class="container pb-5">
    @yield('content')
</main>

<!-- Footer -->
<footer class="container text-center py-4 border-top border-secondary border-opacity-10 mt-5">
    <p class="text-muted-custom small mb-0">
        &copy; {{ date('Y') }} Software Quality Analyzer. Dibuat untuk Mata Kuliah Kualitas Perangkat Lunak.
    </p>
</footer>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<!-- Bootstrap 5 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Logic Kustom -->
<script src="{{ asset('assets/js/app.js') }}?v=2"></script>
<script src="{{ asset('assets/js/chart-config.js') }}?v=2"></script>

<!-- Mermaid.js untuk rendering Control Flow Graph -->
<script src="https://cdn.jsdelivr.net/npm/mermaid@10/dist/mermaid.min.js"></script>
<script>
    mermaid.initialize({
        startOnLoad: false,
        theme: 'default',
        securityLevel: 'loose',
        flowchart: { curve: 'basis', useMaxWidth: true, htmlLabels: false }
    });

    function renderCFG() {
        var src = document.getElementById('mermaid-source');
        var container = document.getElementById('cfg-render-container');
        if (!src || !container) return;
        if (container.dataset.rendered === '1') return;

        var graphDefinition = src.value;
        var id = 'mermaid-cfg-' + Date.now();

        mermaid.render(id, graphDefinition).then(function(result) {
            container.innerHTML = result.svg;
            container.dataset.rendered = '1';
            // Tampilkan tombol download setelah berhasil render
            var btn = document.getElementById('cfg-download-btn');
            if (btn) btn.style.display = 'block';
        }).catch(function(err) {
            container.innerHTML = '<div class="alert alert-danger text-start">Gagal merender CFG.<br><small>' + err.message + '</small></div>';
            console.error('Mermaid error:', err);
        });
    }

    function downloadCFG() {
        var svgEl = document.querySelector('#cfg-render-container svg');
        if (!svgEl) { alert('CFG belum dirender!'); return; }

        try {
            var bbox = svgEl.getBoundingClientRect();
            
            // Klona SVG dan tambahkan background putih
            var clone = svgEl.cloneNode(true);
            clone.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
            clone.setAttribute('width', bbox.width);
            clone.setAttribute('height', bbox.height);
            
            var rect = document.createElementNS('http://www.w3.org/2000/svg', 'rect');
            rect.setAttribute('width', '100%');
            rect.setAttribute('height', '100%');
            rect.setAttribute('fill', 'white');
            clone.insertBefore(rect, clone.firstChild);

            var svgData = new XMLSerializer().serializeToString(clone);
            // Gunakan base64 data URI untuk kompatibilitas yang lebih baik pada elemen Image Canvas
            var base64 = btoa(unescape(encodeURIComponent(svgData)));
            var url = 'data:image/svg+xml;base64,' + base64;

            var img = new Image();
            img.onload = function() {
                var scale = 2; // Resolusi 2x agar gambar tajam
                canvas.width  = bbox.width  * scale;
                canvas.height = bbox.height * scale;

                var ctx = canvas.getContext('2d');
                ctx.fillStyle = 'white';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.scale(scale, scale);
                ctx.drawImage(img, 0, 0);

                var link = document.createElement('a');
                link.download = 'control-flow-graph.png';
                link.href = canvas.toDataURL('image/png');
                link.click();
            };
            img.onerror = function() {
                alert('Gagal memproses gambar SVG ke Canvas. Kemungkinan ada sintaks HTML tidak valid di dalam grafik.');
            };
            img.src = url;
        } catch (error) {
            console.error(error);
            alert('Error: ' + error.message);
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        // Render saat tab CFG diklik
        var cfgTabBtn = document.getElementById('cfg-tab');
        if (cfgTabBtn) {
            cfgTabBtn.addEventListener('shown.bs.tab', renderCFG);
        }
    });
</script>
@stack('scripts')
</body>
</html>
