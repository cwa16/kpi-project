<x-app-layout :title="$title" :desc="$desc">
    @php
        $currentSemester = request()->query('semester') ?: (now()->month <= 6 ? 1 : 2);
        $currentYear = request()->query('year') ?: now()->year;
        $employeeIdParam = request()->query('employee') ?: ($employee->id ?? null);
        $templateMonths = $currentSemester == 1
            ? ['1' => 'Januari', '2' => 'Februari', '3' => 'Maret', '4' => 'April', '5' => 'Mei', '6' => 'Juni']
            : ['7' => 'Juli', '8' => 'Agustus', '9' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'];
    @endphp
    <div class="ml-64 mt-4 overflow-x-auto p-4 bg-gray-100 border border-gray-100 shadow-md shadow-black/10 rounded-md">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
            <div>
                <div class="font-bold text-2xl">Monitoring Input Pencapaian KPI</div>
                <div class="font-semibold text-base text-gray-700">
                    @if ($employee)
                        {{ $employee->nik }} - {{ $employee->name }} |
                    @endif
                    Periode Semester {{ $currentSemester }} Tahun {{ $currentYear }}
                </div>
            </div>

            @if ($employeeIdParam)
                <div class="flex flex-wrap items-center gap-2">
                    <form id="downloadTemplateForm" action="{{ route('actual.individual.template') }}" method="GET" class="flex flex-wrap items-center gap-2">
                        <input type="hidden" name="employee" value="{{ $employeeIdParam }}">
                        <input type="hidden" name="year" value="{{ $currentYear }}">
                        <input type="hidden" name="semester" value="{{ $currentSemester }}">
                        <select name="input_filter" id="downloadInputFilter"
                                class="rounded-md border border-gray-300 bg-white py-1.5 pl-3 pr-7 text-xs text-gray-700 focus:border-emerald-500 focus:outline-none">
                            <option value="">-- Pilih Kategori KPI --</option>
                            <option value="unfilled">KPI yang Belum Diinput</option>
                            <option value="filled">KPI yang Sudah Diinput</option>
                            <option value="both">Kombinasi Keduanya</option>
                        </select>
                        <select name="month" class="rounded-md border border-gray-300 bg-white py-1.5 pl-3 pr-7 text-xs text-gray-700 focus:border-blue-500 focus:outline-none">
                            <option value="">Semua Bulan (Sem {{ $currentSemester }})</option>
                            @foreach ($templateMonths as $mNum => $mLabel)
                                <option value="{{ $mNum }}">{{ $mLabel }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-md shadow-sm transition">
                            <i class="ri-file-excel-2-line text-base"></i>
                            <span>Download Template Excel</span>
                        </button>
                    </form>

                    <a href="{{ route('actual.individual.import', ['employee' => $employeeIdParam, 'year' => $currentYear, 'semester' => $currentSemester]) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-md shadow-sm transition">
                        <i class="ri-upload-2-line text-base"></i>
                        <span>Import Excel & Evidence</span>
                    </a>
                </div>
            @endif
        </div>

        @if (session('import_errors') && count(session('import_errors')) > 0)
            <div class="mb-3 rounded-md bg-amber-50 border border-amber-300 p-3 text-xs text-amber-800">
                <div class="font-semibold mb-1">Beberapa baris dilewati saat import:</div>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach (session('import_errors') as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="p-0 mt-2">
        <table class="w-full bg-white">
            @php
            $months = [];

            if ($currentSemester == 1) {
                $months = [
                    '1' => 'Jan', '2' => 'Feb', '3' => 'Mar', '4' => 'Apr',
                    '5' => 'May', '6' => 'Jun'
                ];
            } else {
                $months = [
                    '7' => 'Jul', '8' => 'Aug', '9' => 'Sep', '10' => 'Oct',
                    '11' => 'Nov', '12' => 'Dec'
                ];
            }
            @endphp
            <tr>
                <th style="width: 3%;" class="border border-gray-400 text-[13px] tracking-wide font-medium text-white py-1 bg-blue-700">No.</th>
                <th style="width: 4%" class="border border-gray-400 text-[13px] tracking-wide font-medium text-white py-1 bg-blue-700">Kode KPI</th>
                <th class="border border-gray-400 text-[13px] tracking-wide font-medium text-white py-1 bg-blue-700">KPI</th>
                <th class="border border-gray-400 text-[13px] tracking-wide font-medium text-white py-1 bg-blue-700">Periode</th>
                @foreach ($months as $monthName)
                    <th class="border border-gray-400 text-[13px] tracking-wide font-medium text-white py-1 bg-blue-700">{{ $monthName }}</th>
                @endforeach
                <th class="border border-gray-400 text-[13px] tracking-wide font-medium text-white py-1 bg-blue-700">Aksi</th>
            </tr>
            @php
                $i = 0;
            @endphp
            @forelse ($targets as $target)
                @php
                    $i++;
                @endphp
                <tr class="{{ $i % 2 === 0 ? 'bg-white' : 'bg-blue-100'}}">
                    <td class="border border-gray-400 text-[10px] tracking-wide  py-0 px-2 text-center">{{ $i }}</td>
                    <td class="border border-gray-400 text-[10px] tracking-wide  py-0 px-2">{{ $target->code }}</td>
                    <td class="border border-gray-400 text-[10px] tracking-wide  py-0 px-2">{{ $target->indicator }}</td>
                    <td class="border border-gray-400 text-[10px] tracking-wide  py-0 px-2">{{ $target->period }}</td>
                    @php

                    if ($currentSemester == 1) {
                        $targetUnits = $targetUnits1;
                        $targetRange = range(1, 6);
                    } else {
                        $targetUnits = $targetUnits2;
                        $targetRange = range(7, 12);
                    }
                    @endphp
                    @foreach ($months as $month => $monthName)
                    @php
                        $actual = $actuals->first(function($item) use ($target, $month) {

                        $itemMonth = \Carbon\Carbon::parse($item->actual_date)->format('m');
                        $itemIndicator = $item->kpi_item;
                        $targetIndicator = $target->indicator;

                        // Debugging output
                        // dump('Item Month:', $itemMonth, 'Month:', $month, 'Item Indicator:', $itemIndicator, 'Target Indicator:', $targetIndicator);

                        return $itemMonth == $month && $itemIndicator == $targetIndicator;
                    });
                    $targetUnitCheck = $targetUnits->first(function($item) use ($target, $month){
                        return $target->id == $item->target_id;
                    });

                    $targetColumn = 'target_' . $month;

                    @endphp

                    @if ($actual !== null && $targetUnitCheck->$targetColumn !== null && $actual->status == 'Revise')
                    <td style="width: 6%" class="border border-gray-400 text-[10px] tracking-wide py-0 px-2 text-center">
                        <i class="ri-error-warning-fill text-xl text-yellow-500"></i>
                    </td>
                    @elseif ($actual !== null && $targetUnitCheck->$targetColumn !== null)
                        <td style="width: 6%" class="border border-gray-400 text-[10px] tracking-wide py-0 px-2 text-center">
                            <i class="ri-checkbox-circle-fill text-xl text-green-500"></i>
                        </td>
                    @elseif ($targetUnitCheck->$targetColumn !== null)
                    <td style="width: 6%" class="border border-gray-400 text-[10px] tracking-wide py-0 px-2 text-center">
                        <i class="ri-pencil-fill text-xl text-gray-500"></i>
                    </td>
                    @else
                        <td style="width: 6%" class="border border-gray-400 text-[10px] tracking-wide py-0 px-2 text-center">

                        </td>
                    @endif
                    @endforeach
                    <td class="border border-gray-400 text-[10px] tracking-wide  py-0 px-2 text-center">
                        <div class="flex justify-center gap-2">
                            @php
                                $year = request()->query('year');
                            @endphp
                            <a href="{{ route('actual.edit', $target->id . '?year=' . $year ) }}">
                                <i class="ri-edit-box-line p-0.5 text-xl bg-yellow-400 text-white rounded-sm"></i>
                            </a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="16" class="border border-gray-400 tracking-wide  py-0 px-2 text-center">Data Tidak ditemukan</td>
                </tr>
            @endforelse
        </table>
    </div>
    </div>
    <x-import-popup-modal />
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const downloadForm = document.getElementById('downloadTemplateForm');
            const filterSelect = document.getElementById('downloadInputFilter');
            if (downloadForm && filterSelect) {
                downloadForm.addEventListener('submit', function (event) {
                    if (!filterSelect.value) {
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
        });
    </script>
</x-app-layout>
