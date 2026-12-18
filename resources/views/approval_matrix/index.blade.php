<x-app-layout :title="$title" :desc="$desc">
    {{-- CSS Select2 untuk PIC --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        /* Penyesuaian UI Select2 Multiple dengan Tailwind */
        .select2-container .select2-selection--multiple {
            min-height: 38px !important;
            border-color: #d1d5db !important;
            border-radius: 0.375rem !important;
            padding-top: 2px;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: #eff6ff !important;
            border-color: #bfdbfe !important;
            color: #1d4ed8 !important;
            font-size: 0.75rem;
            margin-top: 4px;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
            color: #ef4444 !important;
            margin-right: 5px;
        }
    </style>

    <div class="ml-64 mt-4 overflow-x-auto p-4 bg-gray-100 border border-gray-200 shadow-md shadow-black/10 rounded-md">

        <div class="mb-4">
            <h2 class="text-2xl font-bold text-gray-700">Approval Matrix KPI Department</h2>
            <p class="text-gray-500 text-sm">Atur PIC (Employee) yang berhak melakukan Check / Approve untuk
                masing-masing item KPI secara global.</p>
        </div>

        {{-- Notifikasi --}}
        @if (session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4">
                {{ session('error') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Form Tambah Matrix --}}
        <div class="bg-white p-4 rounded-md shadow-sm border border-gray-300 mb-6 relative">
            <h3 class="text-lg font-semibold text-gray-700 mb-3 border-b pb-2">Tambah Hak Akses Approval (Multiple)</h3>
            <form action="{{ route('approval_matrix.store') }}" method="POST" class="flex flex-col gap-4"
                id="matrixForm">
                @csrf
                <div class="flex flex-col md:flex-row gap-4">
                    {{-- Select Multiple Employee (Tetap pakai Select2) --}}
                    <div class="w-full md:w-1/2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Pilih PIC (Bisa pilih
                            banyak)</label>
                        <select name="employee_nik[]" multiple="multiple" required class="select2-emp w-full">
                            @foreach ($employees as $emp)
                                <option value="{{ $emp->nik }}">{{ $emp->nik }} - {{ $emp->name }}
                                    ({{ $emp->occupation }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- CUSTOM DROPDOWN TABLE UNTUK KPI --}}
                    <div class="w-full md:w-1/2 relative">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Pilih KPI (Bisa pilih
                            banyak)</label>

                        <!-- Tombol Pemicu Dropdown -->
                        <button type="button" id="kpiDropdownBtn"
                            class="w-full bg-white border border-gray-300 hover:border-gray-400 text-left rounded-md px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-1 focus:ring-blue-500 shadow-sm flex justify-between items-center h-[38px]">
                            <span id="kpiDropdownText" class="truncate">-- Pilih KPI --</span>
                            <i class="ri-arrow-down-s-line text-gray-400"></i>
                        </button>

                        <!-- Menu Dropdown (Hidden by default) -->
                        <div id="kpiDropdownMenu"
                            class="hidden absolute z-50 mt-1 w-full bg-white border border-gray-300 rounded-md shadow-xl overflow-hidden left-0">

                            <!-- Search & Select All Header -->
                            <div class="p-2 border-b border-gray-200 bg-gray-50 flex flex-col gap-2 sticky top-0 z-10">
                                <input type="text" id="kpiSearchInput" placeholder="Cari Nama KPI atau Dept..."
                                    class="w-full px-3 py-1.5 border border-gray-300 rounded text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                                <label class="flex items-center gap-2 px-1 cursor-pointer w-max">
                                    <input type="checkbox" id="kpiSelectAll"
                                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 cursor-pointer">
                                    <span class="text-sm font-semibold text-gray-700">Pilih Semua (Select All)</span>
                                </label>
                            </div>

                            <!-- List KPI berbentuk Tabel -->
                            <div class="max-h-[250px] overflow-y-auto">
                                <table class="w-full text-sm text-left table-fixed">
                                    <thead
                                        class="bg-gray-100 text-gray-600 text-[11px] uppercase tracking-wider sticky top-0 shadow-sm">
                                        <tr>
                                            <th class="p-2 w-10 text-center">✓</th>
                                            <th class="p-2 w-1/2">Nama KPI (Indicator)</th>
                                            <th class="p-2 w-1/2">Terdapat di Dept</th>
                                        </tr>
                                    </thead>
                                    <tbody id="kpiTableBody">
                                        @foreach ($kpiList as $kpiName => $items)
                                            @php
                                                $deptNames = $items->pluck('dept_name')->unique()->implode(', ');
                                            @endphp
                                            <tr class="border-b border-gray-100 hover:bg-blue-50 cursor-pointer kpi-row"
                                                onclick="toggleCheckbox('kpi_{{ $loop->index }}', event)">
                                                <td class="p-2 text-center align-middle">
                                                    <input type="checkbox" name="kpi_name[]" value="{{ $kpiName }}"
                                                        id="kpi_{{ $loop->index }}"
                                                        class="kpi-checkbox rounded border-gray-300 text-blue-600 focus:ring-blue-500 pointer-events-none">
                                                </td>
                                                <td
                                                    class="p-2 align-middle text-gray-800 font-medium truncate kpi-text">
                                                    {{ $kpiName }}</td>
                                                <td
                                                    class="p-2 align-middle text-gray-500 text-[11px] dept-text leading-tight">
                                                    {{ $deptNames }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <!-- Footer Dropdown -->
                            <div class="p-2 border-t border-gray-200 bg-gray-50 flex justify-end">
                                <button type="button" id="closeKpiDropdownBtn"
                                    class="bg-blue-600 hover:bg-blue-700 text-white text-xs px-3 py-1.5 rounded font-medium">Selesai</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex items-end gap-4 mt-2">
                    <div class="w-full md:w-1/3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tipe Approval</label>
                        <select name="approval_type" required
                            class="w-full rounded-md border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500 h-[38px]">
                            <option value="Check 1">Check 1</option>
                            <option value="Check 2">Check 2</option>
                            <option value="Mng Approve">Manager Approve</option>
                            <option value="Approver">Final Check (HRD Spv)</option>
                        </select>
                    </div>

                    <div>
                        <button type="submit" id="submitBtn"
                            class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-6 rounded-md transition duration-150 text-sm h-[38px] shadow-sm">
                            <i class="ri-save-line mr-1"></i> Simpan Akses
                        </button>
                    </div>
                </div>
            </form>
        </div>

        {{-- Tabel Daftar Matrix (Tampilan Matrix Asli) --}}
        <div class="bg-white rounded-md shadow-sm border border-gray-300 overflow-hidden mt-4">
            <div class="p-3 bg-gray-50 border-b border-gray-200">
                <span class="font-semibold text-gray-600">Daftar Matrix Approval Aktif</span>
            </div>
            <table class="w-full table-auto border-collapse">
                <thead class="bg-blue-700 text-white text-[13px] tracking-wide text-center">
                    <tr>
                        <th class="py-2 px-2 font-medium border border-gray-400 w-12">No</th>
                        <th class="py-2 px-4 font-medium border border-gray-400 w-1/4">Nama KPI (Indicator)</th>
                        <th class="py-2 px-2 font-medium border border-gray-400 w-1/6">Check 1</th>
                        <th class="py-2 px-2 font-medium border border-gray-400 w-1/6">Check 2</th>
                        <th class="py-2 px-2 font-medium border border-gray-400 w-1/6">Manager Approve</th>
                        <th class="py-2 px-2 font-medium border border-gray-400 w-1/6">Final Check</th>
                    </tr>
                </thead>
                <tbody class="text-[12px] text-gray-700">
                    @forelse ($kpis as $index => $kpi)
                        @php
                            $kpiMatrices = $matrices->get($kpi->kpi_name) ?? collect();

                            $check1List = $kpiMatrices->where('approval_type', 'Check 1');
                            $check2List = $kpiMatrices->where('approval_type', 'Check 2');
                            $mngList = $kpiMatrices->where('approval_type', 'Mng Approve');
                            $finalList = $kpiMatrices->where('approval_type', 'Approver');
                        @endphp

                        <tr
                            class="{{ $loop->even ? 'bg-blue-50' : 'bg-white' }} hover:bg-blue-100 transition duration-150">
                            <td class="py-2 px-2 border border-gray-400 text-center align-middle">
                                {{ $kpis->firstItem() + $index }}</td>
                            <td class="py-2 px-4 border border-gray-400 font-semibold text-gray-800 align-middle">
                                {{ $kpi->kpi_name }}</td>

                            {{-- Kolom CHECK 1 --}}
                            <td class="py-2 px-2 border border-gray-400 align-top">
                                <div class="flex flex-wrap gap-1 justify-center">
                                    @foreach ($check1List as $item)
                                        <span
                                            class="inline-flex items-center bg-orange-100 text-orange-700 px-2 py-1 rounded text-[11px] font-bold border border-orange-300">
                                            {{ explode(' ', trim($item->employee->name ?? $item->employee_nik))[0] }}
                                            <form action="{{ route('approval_matrix.destroy', $item->id) }}"
                                                method="POST" onsubmit="return confirm('Hapus PIC ini?');"
                                                class="ml-1 pl-1 border-l border-orange-300">
                                                @csrf @method('DELETE')
                                                <button type="submit"
                                                    class="text-orange-500 hover:text-red-700 font-bold focus:outline-none">&times;</button>
                                            </form>
                                        </span>
                                    @endforeach
                                </div>
                            </td>

                            {{-- Kolom CHECK 2 --}}
                            <td class="py-2 px-2 border border-gray-400 align-top">
                                <div class="flex flex-wrap gap-1 justify-center">
                                    @foreach ($check2List as $item)
                                        <span
                                            class="inline-flex items-center bg-indigo-100 text-indigo-700 px-2 py-1 rounded text-[11px] font-bold border border-indigo-300">
                                            {{ explode(' ', trim($item->employee->name ?? $item->employee_nik))[0] }}
                                            <form action="{{ route('approval_matrix.destroy', $item->id) }}"
                                                method="POST" onsubmit="return confirm('Hapus PIC ini?');"
                                                class="ml-1 pl-1 border-l border-indigo-300">
                                                @csrf @method('DELETE')
                                                <button type="submit"
                                                    class="text-indigo-500 hover:text-red-700 font-bold focus:outline-none">&times;</button>
                                            </form>
                                        </span>
                                    @endforeach
                                </div>
                            </td>

                            {{-- Kolom MNG APPROVE --}}
                            <td class="py-2 px-2 border border-gray-400 align-top">
                                <div class="flex flex-wrap gap-1 justify-center">
                                    @foreach ($mngList as $item)
                                        <span
                                            class="inline-flex items-center bg-blue-100 text-blue-700 px-2 py-1 rounded text-[11px] font-bold border border-blue-300">
                                            {{ explode(' ', trim($item->employee->name ?? $item->employee_nik))[0] }}
                                            <form action="{{ route('approval_matrix.destroy', $item->id) }}"
                                                method="POST" onsubmit="return confirm('Hapus PIC ini?');"
                                                class="ml-1 pl-1 border-l border-blue-300">
                                                @csrf @method('DELETE')
                                                <button type="submit"
                                                    class="text-blue-500 hover:text-red-700 font-bold focus:outline-none">&times;</button>
                                            </form>
                                        </span>
                                    @endforeach
                                </div>
                            </td>

                            {{-- Kolom FINAL CHECK --}}
                            <td class="py-2 px-2 border border-gray-400 align-top">
                                <div class="flex flex-wrap gap-1 justify-center">
                                    @foreach ($finalList as $item)
                                        <span
                                            class="inline-flex items-center bg-green-100 text-green-700 px-2 py-1 rounded text-[11px] font-bold border border-green-300">
                                            {{ explode(' ', trim($item->employee->name ?? $item->employee_nik))[0] }}
                                            <form action="{{ route('approval_matrix.destroy', $item->id) }}"
                                                method="POST" onsubmit="return confirm('Hapus PIC ini?');"
                                                class="ml-1 pl-1 border-l border-green-300">
                                                @csrf @method('DELETE')
                                                <button type="submit"
                                                    class="text-green-600 hover:text-red-700 font-bold focus:outline-none">&times;</button>
                                            </form>
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 border border-gray-400 text-center text-gray-500 italic">
                                Belum ada data Approval Matrix yang diatur.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="p-3 bg-white">
                {{ $kpis->links() }}
            </div>
        </div>

    </div>

    {{-- Script --}}
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        // JS Untuk Select2 Karyawan
        $(document).ready(function() {
            $('.select2-emp').select2({
                placeholder: "-- Cari Karyawan (Nama/NIK) --",
                allowClear: true,
                width: '100%'
            });
        });

        // ==========================================
        // JS UNTUK CUSTOM DROPDOWN KPI TABLE
        // ==========================================
        document.addEventListener('DOMContentLoaded', function() {
            const dropdownBtn = document.getElementById('kpiDropdownBtn');
            const dropdownMenu = document.getElementById('kpiDropdownMenu');
            const dropdownText = document.getElementById('kpiDropdownText');
            const closeBtn = document.getElementById('closeKpiDropdownBtn');
            const searchInput = document.getElementById('kpiSearchInput');
            const selectAllCheckbox = document.getElementById('kpiSelectAll');
            const kpiCheckboxes = document.querySelectorAll('.kpi-checkbox');
            const kpiRows = document.querySelectorAll('.kpi-row');
            const form = document.getElementById('matrixForm');

            // 1. Toggle Open/Close Dropdown
            function toggleDropdown() {
                dropdownMenu.classList.toggle('hidden');
                if (!dropdownMenu.classList.contains('hidden')) {
                    searchInput.focus(); // Auto focus ke pencarian saat dibuka
                }
            }
            dropdownBtn.addEventListener('click', toggleDropdown);
            closeBtn.addEventListener('click', toggleDropdown);

            // Close saat klik di luar dropdown
            document.addEventListener('click', function(event) {
                if (!dropdownBtn.contains(event.target) && !dropdownMenu.contains(event.target)) {
                    dropdownMenu.classList.add('hidden');
                }
            });

            // 2. Fungsi Klik Baris Tabel = Toggle Checkbox
            window.toggleCheckbox = function(checkboxId, event) {
                // Cegah double trigger jika yang diklik langsung elemen checkbox-nya
                if (event.target.type !== 'checkbox') {
                    const checkbox = document.getElementById(checkboxId);
                    checkbox.checked = !checkbox.checked;
                    updateDropdownText();
                    checkSelectAllStatus();
                }
            };

            // Listener untuk checkbox langsung (bukan baris)
            kpiCheckboxes.forEach(cb => {
                cb.addEventListener('change', () => {
                    updateDropdownText();
                    checkSelectAllStatus();
                });
            });

            // 3. Fungsi Select All
            selectAllCheckbox.addEventListener('change', function() {
                const isChecked = this.checked;
                // Hanya check/uncheck baris yang sedang TAMPIL (hasil filter pencarian)
                kpiRows.forEach(row => {
                    if (row.style.display !== 'none') {
                        const cb = row.querySelector('.kpi-checkbox');
                        cb.checked = isChecked;
                    }
                });
                updateDropdownText();
            });

            function checkSelectAllStatus() {
                // Mengecek apakah semua checkbox yang tampil sudah tercentang
                let allVisibleChecked = true;
                let hasVisible = false;

                kpiRows.forEach(row => {
                    if (row.style.display !== 'none') {
                        hasVisible = true;
                        if (!row.querySelector('.kpi-checkbox').checked) {
                            allVisibleChecked = false;
                        }
                    }
                });
                selectAllCheckbox.checked = hasVisible && allVisibleChecked;
            }

            // 4. Fungsi Pencarian Realtime
            searchInput.addEventListener('input', function() {
                const filter = this.value.toLowerCase();
                kpiRows.forEach(row => {
                    const kpiText = row.querySelector('.kpi-text').textContent.toLowerCase();
                    const deptText = row.querySelector('.dept-text').textContent.toLowerCase();

                    if (kpiText.includes(filter) || deptText.includes(filter)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
                checkSelectAllStatus(); // Update status Select All berdasarkan pencarian baru
            });

            // 5. Update Teks Counter Tombol
            function updateDropdownText() {
                const selectedCount = document.querySelectorAll('.kpi-checkbox:checked').length;
                if (selectedCount === 0) {
                    dropdownText.textContent = '-- Pilih KPI --';
                    dropdownText.classList.remove('font-bold', 'text-blue-600');
                } else if (selectedCount === 1) {
                    const firstSelected = document.querySelector('.kpi-checkbox:checked').value;
                    dropdownText.textContent = firstSelected;
                    dropdownText.classList.add('font-bold', 'text-blue-600');
                } else {
                    dropdownText.textContent = selectedCount + ' KPI Terpilih';
                    dropdownText.classList.add('font-bold', 'text-blue-600');
                }
            }

            // 6. Validasi Submit: Pastikan minimal 1 KPI terpilih
            form.addEventListener('submit', function(e) {
                const selectedKpi = document.querySelectorAll('.kpi-checkbox:checked').length;
                if (selectedKpi === 0) {
                    e.preventDefault();
                    alert('Harap pilih minimal 1 KPI dari tabel dropdown!');
                    dropdownMenu.classList.remove('hidden'); // Buka dropdown otomatis
                }
            });
        });
    </script>
</x-app-layout>
