/**
 * Logika Frontend & Interaksi Pengguna
 * Software Quality Metrics Analyzer
 */

document.addEventListener('DOMContentLoaded', () => {
    // Elemen Editor Kode & Nomor Baris
    const codeTextarea = document.getElementById('code_content');
    const lineNumbersContainer = document.getElementById('line_numbers');
    const languageSelect = document.getElementById('language'); // Fixed: was 'programming_language'
    
    // === localStorage: Pulihkan kode yang tersimpan saat halaman dimuat ===
    if (codeTextarea) {
        // Hanya pulihkan jika textarea sedang kosong (tidak ada nilai dari POST)
        if (codeTextarea.value.trim() === '') {
            const savedCode = localStorage.getItem('sqa_saved_code');
            const savedLang = localStorage.getItem('sqa_saved_lang');
            if (savedCode) {
                codeTextarea.value = savedCode;
            }
            if (savedLang && languageSelect) {
                languageSelect.value = savedLang;
            }
        } else {
            // Ada nilai dari POST (hasil analisis), simpan ke localStorage
            localStorage.setItem('sqa_saved_code', codeTextarea.value);
            if (languageSelect) {
                localStorage.setItem('sqa_saved_lang', languageSelect.value);
            }
        }
    }

    if (codeTextarea && lineNumbersContainer) {
        // Sinkronisasi nomor baris saat dimuat pertama kali
        updateLineNumbers();

        // Event listener saat mengetik
        codeTextarea.addEventListener('input', () => {
            updateLineNumbers();
            // Simpan isi kode ke localStorage setiap kali mengetik
            localStorage.setItem('sqa_saved_code', codeTextarea.value);
        });

        // Simpan pilihan bahasa ke localStorage saat berubah
        if (languageSelect) {
            languageSelect.addEventListener('change', () => {
                localStorage.setItem('sqa_saved_lang', languageSelect.value);
            });
        }

        // Event listener untuk sinkronisasi scroll
        codeTextarea.addEventListener('scroll', () => {
            lineNumbersContainer.scrollTop = codeTextarea.scrollTop;
        });
    }

    // Fungsi untuk memperbarui nomor baris
    function updateLineNumbers() {
        const lines = codeTextarea.value.split('\n');
        const lineCount = lines.length;
        
        let numbersHTML = '';
        for (let i = 1; i <= lineCount; i++) {
            numbersHTML += `<div>${i}</div>`;
        }
        
        lineNumbersContainer.innerHTML = numbersHTML;
    }

    // Elemen Drag & Drop File Upload
    const uploadZone = document.getElementById('upload_zone');
    const fileInput = document.getElementById('file_input');
    const fileNameDisplay = document.getElementById('file_name_display');
    const hiddenFileNameInput = document.getElementById('filename');

    if (uploadZone && fileInput) {
        // Klik pada upload zone memicu input file tersembunyi
        uploadZone.addEventListener('click', () => {
            fileInput.click();
        });

        // Event listener saat file dipilih via file dialog
        fileInput.addEventListener('change', (e) => {
            handleFiles(e.target.files);
        });

        // Mencegah default behaviour drag & drop browser
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            uploadZone.addEventListener(eventName, preventDefaults, false);
        });

        // Mengatur status hover drag & drop
        ['dragenter', 'dragover'].forEach(eventName => {
            uploadZone.addEventListener(eventName, () => {
                uploadZone.classList.add('dragover');
            }, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            uploadZone.addEventListener(eventName, () => {
                uploadZone.classList.remove('dragover');
            }, false);
        });

        // Event saat file di-drop
        uploadZone.addEventListener('drop', (e) => {
            const dt = e.dataTransfer;
            const files = dt.files;
            handleFiles(files);
        });
    }

    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    // Memproses file yang diupload/di-drop
    function handleFiles(files) {
        if (files.length === 0) return;
        
        const file = files[0];
        const fileName = file.name;
        const extension = fileName.substring(fileName.lastIndexOf('.')).toLowerCase();

        // Validasi ekstensi berkas
        const validExtensions = {
            '.php': 'php',
            '.js': 'javascript',
            '.java': 'java',
            '.py': 'python'
        };

        if (!(extension in validExtensions)) {
            alert('Format file tidak didukung. Silakan upload file dengan ekstensi .php, .js, .java, atau .py');
            return;
        }

        // Tampilkan nama file yang berhasil dimuat
        if (fileNameDisplay) {
            fileNameDisplay.innerHTML = `
                <div class="d-flex align-items-center justify-content-center text-cyan mt-2">
                    <i class="bi bi-file-earmark-code-fill me-2 fs-5"></i>
                    <span class="fw-semibold">${fileName}</span>
                </div>
            `;
        }

        // Simpan nama file ke input tersembunyi
        if (hiddenFileNameInput) {
            hiddenFileNameInput.value = fileName;
        }

        // Pilih otomatis bahasa pemrograman dropdown berdasarkan ekstensi
        if (languageSelect) {
            languageSelect.value = validExtensions[extension];
            localStorage.setItem('sqa_saved_lang', validExtensions[extension]);
        }

        // Baca isi file menggunakan FileReader API
        const reader = new FileReader();
        reader.onload = (e) => {
            if (codeTextarea) {
                codeTextarea.value = e.target.result;
                updateLineNumbers();
                // Simpan isi file ke localStorage
                localStorage.setItem('sqa_saved_code', e.target.result);
                // Animasi focus ke textarea setelah memuat file
                codeTextarea.focus();
            }
        };
        reader.readAsText(file);
    }
});
