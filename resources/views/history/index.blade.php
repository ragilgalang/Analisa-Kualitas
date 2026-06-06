@extends('layouts.app')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="glass-card p-4">
            <h4 class="fw-bold text-white mb-4 d-flex align-items-center">
                <i class="bi bi-clock-history text-cyan me-2"></i> Riwayat Analisis Kode
            </h4>

            @if (session('success'))
                <div class="alert alert-success d-flex align-items-center mb-4">
                    <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                    <div>{{ session('success') }}</div>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger-custom d-flex align-items-center mb-4">
                    <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            @if ($historyList->isEmpty())
                <div class="text-center p-5 border border-secondary border-opacity-25 rounded-3 mb-4">
                    <i class="bi bi-inbox text-muted-custom" style="font-size: 3rem;"></i>
                    <p class="mt-3 text-light-custom">Belum ada riwayat analisis. Silakan lakukan analisis kode terlebih dahulu.</p>
                    <a href="{{ route('home') }}" class="btn btn-outline-info btn-sm mt-2">Mulai Analisis</a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-custom table-hover align-middle">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Waktu Analisis</th>
                                <th>Nama Berkas</th>
                                <th>Bahasa</th>
                                <th>LOC</th>
                                <th>Kompleksitas</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($historyList as $row)
                                @php
                                    $metric = $row->metricResult;
                                    $loc = $metric ? $metric->loc : '-';
                                    $complexity = $metric ? $metric->complexity : '-';
                                @endphp
                                <tr>
                                    <td>#{{ $row->id }}</td>
                                    <td>{{ \Carbon\Carbon::parse($row->analyzed_at)->format('d M Y, H:i') }}</td>
                                    <td class="fw-medium text-white">{{ $row->filename }}</td>
                                    <td><span class="badge bg-secondary">{{ strtoupper($row->language) }}</span></td>
                                    <td>{{ $loc }}</td>
                                    <td>
                                        @if ($complexity !== '-' && $complexity <= 10)
                                            <span class="text-green fw-bold">{{ $complexity }}</span>
                                        @elseif ($complexity !== '-' && $complexity <= 20)
                                            <span class="text-yellow fw-bold">{{ $complexity }}</span>
                                        @else
                                            <span class="text-red fw-bold">{{ $complexity }}</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <form action="{{ route('history.destroy', $row->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus riwayat ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i> Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

        </div>
    </div>
</div>
@endsection
