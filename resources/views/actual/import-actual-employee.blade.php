<x-app-layout :title="$title" :desc="$desc">
    <div class="ml-64 mt-4 mr-4 mb-8 p-4 bg-white border border-gray-200 shadow-md shadow-black/10 rounded-md">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-gray-200">
            <div>
                <h1 class="font-bold text-2xl text-gray-800">Import Realisasi KPI Individu (Excel & Evidence)</h1>
                <p class="text-sm text-gray-600 mt-0.5">
                    <span class="font-semibold">{{ $employee->nik }}</span> - {{ $employee->name }}
                    ({{ $employee->occupation ?? '-' }}) |
                    Semester {{ $semester }} Tahun {{ $year }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @php
                    $templateMonths = $semester == 1
                        ? ['1' => 'Januari', '2' => 'Februari', '3' => 'Maret', '4' => 'April', '5' => 'Mei', '6' => 'Juni']
                        : ['7' => 'Juli', '8' => 'Agustus', '9' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'];
                @endphp
                <form id="importPageDownloadForm" action="{{ route('actual.individual.template') }}" method="GET" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="employee" value="{{ $employee->id }}">
                    <input type="hidden" name="year" value="{{ $year }}">
                    <input type="hidden" name="semester" value="{{ $semester }}">
                    <select name="input_filter" id="importPageDownloadFilter"
                            class="rounded-md border border-gray-300 bg-white py-1.5 pl-3 pr-7 text-xs text-gray-700 focus:border-emerald-500 focus:outline-none">
                        <option value="">-- Pilih Kategori KPI --</option>
                        <option value="unfilled">KPI yang Belum Diinput</option>
                        <option value="filled">KPI yang Sudah Diinput</option>
                        <option value="both">Kombinasi Keduanya</option>
                    </select>
                    <select name="month" class="rounded-md border border-gray-300 bg-white py-1.5 pl-3 pr-7 text-xs text-gray-700 focus:border-blue-500 focus:outline-none">
                        <option value="">Semua Bulan (Sem {{ $semester }})</option>
                        @foreach ($templateMonths as $mNum => $mLabel)
                            <option value="{{ $mNum }}">{{ $mLabel }}</option>
                        @endforeach
                    </select>
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-3 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-md shadow-sm transition">
                        <i class="ri-file-excel-2-line text-base"></i>
                        <span>Download Template Excel</span>
                    </button>
                </form>
                <a href="{{ route('actual.show', ['employee' => $employee->id, 'year' => $year, 'semester' => $semester]) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 bg-gray-600 hover:bg-gray-700 text-white text-xs font-semibold rounded-md shadow-sm transition">
                    <i class="ri-arrow-left-line text-base"></i>
                    <span>Kembali</span>
                </a>
            </div>
        </div>

        @if (session('error'))
            <div class="mt-3 rounded-md bg-red-50 border border-red-300 p-3 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mt-3 rounded-md bg-red-50 border border-red-300 p-3 text-sm text-red-700">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Upload Form --}}
        <div class="mt-4 bg-blue-50/60 border border-blue-200 rounded-lg p-4">
            <h2 class="font-semibold text-base text-blue-900 mb-2">
                <i class="ri-upload-cloud-2-line mr-1"></i>
                Langkah 1: Upload Template Excel yang Sudah Diisi
            </h2>
            <div class="text-xs text-blue-900/90 bg-white border border-blue-100 rounded p-3 mb-4 space-y-1">
                <p class="font-semibold">Cara melampirkan Evidence (Foto atau PDF):</p>
                <ul class="list-disc list-inside space-y-0.5">
                    <li><strong>Cara A (Foto langsung di Excel):</strong> Sisipkan foto ke sel kolom <em>Evidence</em> di Excel (<code>Insert &rarr; Pictures &rarr; Place over Cells</code>).</li>
                    <li><strong>Cara B (Upload File Terpisah / ZIP):</strong> Tulis nama file (contoh: <code>laporan_jan.pdf</code> atau <code>foto1.jpg</code>) di kolom <em>Evidence</em> Excel, lalu pilih file-file tersebut (bisa pilih banyak sekaligus atau dalam 1 file <code>.zip</code>) pada form di bawah.</li>
                    <li><strong>Cara C (Lampirkan di Preview):</strong> Upload file Excel saja terlebih dahulu, lalu pilih file PDF/Foto langsung per baris pada tabel preview di bawah sebelum menyimpan.</li>
                </ul>
            </div>

            <form id="previewImportForm" action="{{ route('actual.individual.import.preview') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="employee_id" value="{{ $employee->id }}">
                <input type="hidden" name="year" value="{{ $year }}">
                <input type="hidden" name="semester" value="{{ $semester }}">

                @php
                    $selectedImportFilter = old('input_filter', $previewData['input_filter'] ?? '');
                @endphp
                <div class="mb-4 bg-white p-3 rounded border border-blue-200">
                    <div class="text-xs font-semibold text-gray-800 mb-2">
                        Pilih Kategori KPI yang Akan Diimport <span class="text-red-500">*</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <label class="flex items-start gap-2.5 p-2.5 rounded-md border border-gray-200 cursor-pointer hover:bg-blue-50/50 transition">
                            <input type="radio" name="input_filter" value="unfilled" {{ $selectedImportFilter === 'unfilled' ? 'checked' : '' }} class="mt-0.5 text-blue-600 focus:ring-blue-500">
                            <div>
                                <div class="text-xs font-semibold text-gray-800">KPI yang Belum Diinput</div>
                                <div class="text-[11px] text-gray-500">Hanya mengimport KPI/bulan yang belum pernah diisi sebelumnya.</div>
                            </div>
                        </label>
                        <label class="flex items-start gap-2.5 p-2.5 rounded-md border border-gray-200 cursor-pointer hover:bg-blue-50/50 transition">
                            <input type="radio" name="input_filter" value="filled" {{ $selectedImportFilter === 'filled' ? 'checked' : '' }} class="mt-0.5 text-blue-600 focus:ring-blue-500">
                            <div>
                                <div class="text-xs font-semibold text-gray-800">KPI yang Sudah Diinput</div>
                                <div class="text-[11px] text-gray-500">Hanya memperbarui KPI/bulan yang sudah pernah diinput sebelumnya.</div>
                            </div>
                        </label>
                        <label class="flex items-start gap-2.5 p-2.5 rounded-md border border-gray-200 cursor-pointer hover:bg-blue-50/50 transition">
                            <input type="radio" name="input_filter" value="both" {{ $selectedImportFilter === 'both' ? 'checked' : '' }} class="mt-0.5 text-blue-600 focus:ring-blue-500">
                            <div>
                                <div class="text-xs font-semibold text-gray-800">Kombinasi Keduanya</div>
                                <div class="text-[11px] text-gray-500">Mengimport KPI baru sekaligus memperbarui KPI yang sudah diinput.</div>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-white p-3 rounded border border-gray-200">
                        <label for="excel_file" class="block text-xs font-semibold text-gray-700 mb-1">
                            1. File Template Excel (.xlsx) <span class="text-red-500">*</span>
                        </label>
                        <input type="file" name="excel_file" id="excel_file" accept=".xlsx" required
                               class="block w-full text-xs text-gray-700 file:mr-3 file:py-1.5 file:px-3 file:rounded file:border-0 file:text-xs file:font-semibold file:bg-blue-600 file:text-white hover:file:bg-blue-700">
                        <p class="text-[11px] text-gray-500 mt-1">Gunakan template yang didownload dari aplikasi.</p>
                    </div>

                    <div class="bg-white p-3 rounded border border-gray-200">
                        <label for="evidence_files" class="block text-xs font-semibold text-gray-700 mb-1">
                            2. File Evidence Foto / PDF (Opsional, Multi-file)
                        </label>
                        <input type="file" name="evidence_files[]" id="evidence_files" accept=".pdf,.jpg,.jpeg,.png" multiple
                               class="block w-full text-xs text-gray-700 file:mr-3 file:py-1.5 file:px-3 file:rounded file:border-0 file:text-xs file:font-semibold file:bg-emerald-600 file:text-white hover:file:bg-emerald-700">
                        <p class="text-[11px] text-gray-500 mt-1">Format: .pdf, .jpg, .jpeg, .png (maks 10MB/file).</p>
                    </div>

                    <div class="bg-white p-3 rounded border border-gray-200">
                        <label for="evidence_zip" class="block text-xs font-semibold text-gray-700 mb-1">
                            3. Atau Arsip ZIP Evidence (Opsional)
                        </label>
                        <input type="file" name="evidence_zip" id="evidence_zip" accept=".zip"
                               class="block w-full text-xs text-gray-700 file:mr-3 file:py-1.5 file:px-3 file:rounded file:border-0 file:text-xs file:font-semibold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700">
                        <p class="text-[11px] text-gray-500 mt-1">Kumpulan foto/PDF dalam 1 file .zip (maks 50MB).</p>
                    </div>
                </div>

                <div class="mt-4 flex justify-end">
                    <button type="submit" id="btnPreviewImport"
                            class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-md shadow-sm transition">
                        <i class="ri-search-eye-line"></i>
                        <span>Proses & Preview Data</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Preview & Confirmation Table --}}
        @if ($previewData !== null)
            @php
                $rows = $previewData['rows'] ?? [];
                $readyCount = collect($rows)->where('can_save', true)->count();
                $errorCount = collect($rows)->where('can_save', false)->count();
                $missingEvidenceCount = collect($rows)->filter(function ($r) {
                    return $r['can_save'] && $r['evidence_source'] === 'none';
                })->count();
            @endphp

            <div class="mt-6">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                    <h2 class="font-semibold text-base text-gray-800">
                        <i class="ri-table-line mr-1"></i>
                        Langkah 2: Preview & Konfirmasi Data Sebelum Disimpan
                    </h2>
                    <div class="flex flex-wrap gap-2 text-xs">
                        @php
                            $filterDisplayLabel = \App\Services\IndividualActualExcelService::FILTER_LABELS[$previewData['input_filter'] ?? 'both'] ?? 'Kombinasi Keduanya';
                        @endphp
                        <span class="px-2.5 py-1 rounded bg-blue-100 text-blue-800 font-semibold">
                            Kategori: {{ $filterDisplayLabel }}
                        </span>
                        <span class="px-2.5 py-1 rounded bg-gray-100 text-gray-700 font-medium">
                            Total Baris Terisi: {{ count($rows) }}
                        </span>
                        <span class="px-2.5 py-1 rounded bg-emerald-100 text-emerald-800 font-medium">
                            Valid: {{ $readyCount }}
                        </span>
                        @if ($missingEvidenceCount > 0)
                            <span class="px-2.5 py-1 rounded bg-amber-100 text-amber-800 font-medium">
                                Belum Ada Evidence: {{ $missingEvidenceCount }}
                            </span>
                        @endif
                        @if ($errorCount > 0)
                            <span class="px-2.5 py-1 rounded bg-red-100 text-red-800 font-medium">
                                Terkunci / Error: {{ $errorCount }}
                            </span>
                        @endif
                    </div>
                </div>

                @if (count($rows) === 0)
                    <div class="rounded-md bg-amber-50 border border-amber-300 p-4 text-sm text-amber-800 text-center">
                        Tidak ditemukan baris yang memiliki nilai <strong>Aktual</strong> pada file Excel yang diupload.
                        Pastikan Anda mengisi kolom <strong>Aktual (Isi)</strong> di sheet <em>Input KPI Aktual</em>.
                    </div>
                @else
                    <form id="commitImportForm" action="{{ route('actual.individual.import.commit') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="employee_id" value="{{ $employee->id }}">
                        <input type="hidden" name="year" value="{{ $year }}">
                        <input type="hidden" name="semester" value="{{ $semester }}">
                        <input type="hidden" name="input_filter" value="{{ $previewData['input_filter'] ?? 'both' }}">
                        <input type="hidden" name="preview_token" value="{{ $previewData['preview_token'] }}">

                        <div class="overflow-x-auto border border-gray-300 rounded-md">
                            <table class="w-full text-xs text-left border-collapse">
                                <thead>
                                    <tr class="bg-blue-700 text-white">
                                        <th class="border border-gray-400 px-2 py-2 text-center w-8">
                                            <input type="checkbox" id="toggleAllRows" checked class="rounded">
                                        </th>
                                        <th class="border border-gray-400 px-2 py-2">Kode KPI</th>
                                        <th class="border border-gray-400 px-2 py-2">Item KPI</th>
                                        <th class="border border-gray-400 px-2 py-2 text-center">Bulan</th>
                                        <th class="border border-gray-400 px-2 py-2 text-right">Target</th>
                                        <th class="border border-gray-400 px-2 py-2 text-right">Aktual</th>
                                        <th class="border border-gray-400 px-2 py-2 text-center">% Capai</th>
                                        <th class="border border-gray-400 px-2 py-2">Komentar</th>
                                        <th class="border border-gray-400 px-2 py-2">Evidence (Foto / PDF)</th>
                                        <th class="border border-gray-400 px-2 py-2">Keterangan / Validasi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rows as $idx => $row)
                                        <tr class="{{ !$row['can_save'] ? 'bg-red-50' : ($idx % 2 === 0 ? 'bg-white' : 'bg-blue-50/40') }}">
                                            <td class="border border-gray-300 px-2 py-2 text-center">
                                                @if ($row['can_save'])
                                                    <input type="checkbox"
                                                           name="selected_rows[]"
                                                           value="{{ $idx }}"
                                                           checked
                                                           data-kpi-label="{{ $row['kpi_code'] }} ({{ $row['month_name'] }})"
                                                           data-has-evidence="{{ in_array($row['evidence_source'], ['excel_image', 'matched_file', 'existing_db'], true) ? '1' : '0' }}"
                                                           class="row-checkbox rounded">
                                                @else
                                                    <input type="checkbox" disabled class="rounded opacity-40">
                                                @endif

                                                <input type="hidden" name="rows[{{ $idx }}][target_id]" value="{{ $row['target_id'] }}">
                                                <input type="hidden" name="rows[{{ $idx }}][month]" value="{{ $row['month'] }}">
                                                <input type="hidden" name="rows[{{ $idx }}][actual]" value="{{ $row['actual'] }}">
                                                <input type="hidden" name="rows[{{ $idx }}][comment]" value="{{ $row['comment'] }}">
                                                @foreach ($row['temp_evidence_files'] as $tempPath)
                                                    <input type="hidden" name="rows[{{ $idx }}][temp_evidence_files][]" value="{{ $tempPath }}">
                                                @endforeach
                                            </td>
                                            <td class="border border-gray-300 px-2 py-2 font-semibold whitespace-nowrap">{{ $row['kpi_code'] }}</td>
                                            <td class="border border-gray-300 px-2 py-2 max-w-xs">{{ $row['kpi_item'] }}</td>
                                            <td class="border border-gray-300 px-2 py-2 text-center whitespace-nowrap">{{ $row['month_name'] }}</td>
                                            <td class="border border-gray-300 px-2 py-2 text-right whitespace-nowrap">
                                                {{ $row['kpi_unit'] === '%' ? ($row['target'] . '%') : $row['target'] }}
                                            </td>
                                            <td class="border border-gray-300 px-2 py-2 text-right font-semibold whitespace-nowrap">
                                                @if ($row['actual'] !== null)
                                                    {{ $row['kpi_unit'] === '%' ? ($row['actual'] . '%') : $row['actual'] }}
                                                @else
                                                    <span class="text-red-500">-</span>
                                                @endif
                                            </td>
                                            <td class="border border-gray-300 px-2 py-2 text-center font-bold text-blue-700 whitespace-nowrap">
                                                {{ $row['kpi_percentage'] }}
                                            </td>
                                            <td class="border border-gray-300 px-2 py-2 max-w-[180px] break-words">
                                                {{ $row['comment'] ?: '-' }}
                                            </td>
                                            <td class="border border-gray-300 px-2 py-2 min-w-[210px]">
                                                @if ($row['evidence_source'] === 'excel_image' || $row['evidence_source'] === 'matched_file')
                                                    <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium mb-1">
                                                        <i class="ri-checkbox-circle-fill"></i>
                                                        <span>{{ $row['evidence_label'] }}</span>
                                                    </div>
                                                    @if (!empty($row['preview_image_urls']))
                                                        <div class="flex flex-wrap gap-1 mb-1">
                                                            @foreach ($row['preview_image_urls'] as $imgUrl)
                                                                <a href="{{ $imgUrl }}" target="_blank">
                                                                    <img src="{{ $imgUrl }}" alt="Evidence" class="h-10 w-10 object-cover rounded border border-gray-300">
                                                                </a>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                @elseif ($row['evidence_source'] === 'existing_db')
                                                    <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-blue-100 text-blue-800 font-medium mb-1">
                                                        <i class="ri-file-check-line"></i>
                                                        <span>{{ $row['evidence_label'] }}</span>
                                                    </div>
                                                @else
                                                    <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-medium mb-1" id="evidence-badge-{{ $idx }}">
                                                        <i class="ri-error-warning-line"></i>
                                                        <span>Wajib lampirkan Foto/PDF</span>
                                                    </div>
                                                @endif

                                                @if ($row['can_save'])
                                                    <input type="file"
                                                           name="row_files[{{ $idx }}]"
                                                           accept=".pdf,.jpg,.jpeg,.png"
                                                           data-idx="{{ $idx }}"
                                                           class="row-evidence-input block w-full text-[11px] text-gray-600 file:mr-2 file:py-1 file:px-2 file:rounded file:border-0 file:text-[11px] file:bg-gray-200 file:text-gray-800 hover:file:bg-gray-300">
                                                @endif
                                            </td>
                                            <td class="border border-gray-300 px-2 py-2">
                                                @if (!empty($row['errors']))
                                                    <ul class="text-red-700 list-disc list-inside space-y-0.5">
                                                        @foreach ($row['errors'] as $err)
                                                            <li>{{ $err }}</li>
                                                        @endforeach
                                                    </ul>
                                                @elseif (!empty($row['warnings']))
                                                    <ul class="text-amber-700 list-disc list-inside space-y-0.5">
                                                        @foreach ($row['warnings'] as $warn)
                                                            <li>{{ $warn }}</li>
                                                        @endforeach
                                                    </ul>
                                                @else
                                                    <span class="text-emerald-700 font-medium">Siap disimpan</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4 flex items-center justify-between">
                            <p class="text-xs text-gray-600">
                                * Foto (.jpg/.jpeg/.png) akan otomatis dikonversi ke PDF dan disimpan sebagai rekaman pendukung KPI.
                            </p>
                            @if ($readyCount > 0)
                                <button type="submit" id="btnCommitImport"
                                        class="inline-flex items-center gap-1.5 px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-md shadow-sm transition">
                                    <i class="ri-save-3-line"></i>
                                    <span>Simpan & Export ke Aplikasi</span>
                                </button>
                            @endif
                        </div>
                    </form>
                @endif
            </div>
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const importPageDownloadForm = document.getElementById('importPageDownloadForm');
            const importPageDownloadFilter = document.getElementById('importPageDownloadFilter');
            if (importPageDownloadForm && importPageDownloadFilter) {
                importPageDownloadForm.addEventListener('submit', function (event) {
                    if (!importPageDownloadFilter.value) {
                        event.preventDefault();
                        window.showImportPopup({
                            type: 'error',
                            title: 'Pilih Kategori KPI',
                            message: 'Sebelum mendownload template Excel, Anda harus memilih KPI yang belum diinput, KPI yang sudah diinput, atau kombinasi keduanya.',
                            details: []
                        });
                    }
                });
            }

            const previewForm = document.getElementById('previewImportForm');
            const btnPreview = document.getElementById('btnPreviewImport');
            if (previewForm && btnPreview) {
                previewForm.addEventListener('submit', function (event) {
                    const checkedFilter = previewForm.querySelector('input[name="input_filter"]:checked');
                    if (!checkedFilter) {
                        event.preventDefault();
                        window.showImportPopup({
                            type: 'error',
                            title: 'Pilih Kategori KPI',
                            message: 'Sebelum memproses import template, Anda harus memilih kategori KPI (Belum Diinput, Sudah Diinput, atau Kombinasi Keduanya).',
                            details: []
                        });
                        return;
                    }
                    btnPreview.disabled = true;
                    btnPreview.innerHTML = '<span>Memproses Excel...</span>';
                });
            }

            const toggleAll = document.getElementById('toggleAllRows');
            if (toggleAll) {
                toggleAll.addEventListener('change', function () {
                    document.querySelectorAll('.row-checkbox').forEach(cb => {
                        cb.checked = toggleAll.checked;
                    });
                });
            }

            document.querySelectorAll('.row-evidence-input').forEach(input => {
                input.addEventListener('change', function () {
                    const idx = this.getAttribute('data-idx');
                    const badge = document.getElementById('evidence-badge-' + idx);
                    if (badge && this.files && this.files.length > 0) {
                        badge.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium mb-1';
                        badge.innerHTML = '<i class="ri-checkbox-circle-fill"></i><span>File dipilih: ' + this.files[0].name + '</span>';
                    }
                });
            });

            const commitForm = document.getElementById('commitImportForm');
            const btnCommit = document.getElementById('btnCommitImport');
            if (commitForm && btnCommit) {
                commitForm.addEventListener('submit', function (event) {
                    const checkedBoxes = Array.from(document.querySelectorAll('.row-checkbox:checked'));
                    if (checkedBoxes.length === 0) {
                        event.preventDefault();
                        window.showImportPopup({
                            type: 'error',
                            title: 'Tidak Ada Baris Dipilih',
                            message: 'Silakan centang minimal satu baris KPI untuk disimpan ke aplikasi.',
                            details: []
                        });
                        return;
                    }

                    const missingEvidence = [];
                    checkedBoxes.forEach(cb => {
                        const idx = cb.value;
                        const hasExistingOrMatched = cb.getAttribute('data-has-evidence') === '1';
                        const rowInput = document.querySelector('input[name="row_files[' + idx + ']"]');
                        const hasNewFile = rowInput && rowInput.files && rowInput.files.length > 0;
                        if (!hasExistingOrMatched && !hasNewFile) {
                            missingEvidence.push(cb.getAttribute('data-kpi-label') + ': Evidence (Foto/PDF) wajib dilampirkan.');
                        }
                    });

                    if (missingEvidence.length > 0) {
                        event.preventDefault();
                        window.showImportPopup({
                            type: 'error',
                            title: 'Evidence Belum Lengkap',
                            message: 'Beberapa baris KPI yang dipilih belum memiliki file evidence (Foto/PDF). Silakan lampirkan file pada baris terkait atau hapus centang jika belum siap.',
                            details: missingEvidence
                        });
                        return;
                    }

                    btnCommit.disabled = true;
                    btnCommit.innerHTML = '<span>Menyimpan Data & Evidence...</span>';
                });
            }
        });
    </script>
    <x-import-popup-modal />
</x-app-layout>
