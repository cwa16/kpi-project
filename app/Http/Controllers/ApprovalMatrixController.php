<?php
namespace App\Http\Controllers;

use App\Models\ApprovalMatrix;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApprovalMatrixController extends Controller
{
    // Menampilkan halaman manajemen Approval Matrix
    public function index()
    {
        // 1. Ambil daftar KPI unik yang sudah diatur matriksnya (untuk Pagination)
        $kpis = ApprovalMatrix::select('kpi_name')
            ->distinct()
            ->orderBy('kpi_name')
            ->paginate(15);

        // 2. Ambil detail PIC khusus untuk KPI yang tampil di halaman ini (di-grouping)
        $matrices = ApprovalMatrix::with('employee')
            ->whereIn('kpi_name', $kpis->pluck('kpi_name'))
            ->get()
            ->groupBy('kpi_name');

        // 3. Dropdown Form Tambah
        $employees = Employee::where('is_active', 1)->orderBy('name')->get();

        // 4. Ambil daftar KPI beserta nama Departemennya (digabung jika KPI sama ada di beda Dept)
        $kpiList = DB::table('department_targets')
            ->join('departments', 'department_targets.department_id', '=', 'departments.id')
            ->select('department_targets.indicator as name', 'departments.name as dept_name')
            ->whereNotNull('department_targets.indicator')
            ->distinct()
            ->orderBy('department_targets.indicator')
            ->get()
            ->groupBy('name'); // Group berdasarkan nama KPI

        return view('approval_matrix.index', [
            'title'     => 'Approval Matrix',
            'desc'      => 'Manajemen PIC Approval per Nama KPI',
            'kpis'      => $kpis,
            'matrices'  => $matrices,
            'employees' => $employees,
            'kpiList'   => $kpiList, // Menggunakan kpiList yang baru
        ]);
    }

    // Menyimpan data matriks baru (Dukung Multiple Insert)
    public function store(Request $request)
    {
        // Validasi input array
        $request->validate([
            'employee_nik'   => 'required|array',
            'employee_nik.*' => 'required',
            'kpi_name'       => 'required|array',
            'kpi_name.*'     => 'required',
            'approval_type'  => 'required',
        ]);

        $added   = 0;
        $skipped = 0;

        // Looping semua Karyawan yang dipilih
        foreach ($request->employee_nik as $nik) {
            // Looping semua KPI yang dipilih
            foreach ($request->kpi_name as $kpi) {
                // Cek apakah data sudah ada agar tidak duplikat
                $exists = ApprovalMatrix::where('employee_nik', $nik)
                    ->where('kpi_name', $kpi)
                    ->where('approval_type', $request->approval_type)
                    ->exists();

                if (! $exists) {
                    ApprovalMatrix::create([
                        'employee_nik'  => $nik,
                        'kpi_name'      => $kpi,
                        'approval_type' => $request->approval_type,
                    ]);
                    $added++;
                } else {
                    $skipped++;
                }
            }
        }

        // Tampilkan pesan sesuai hasil looping
        if ($added > 0 && $skipped > 0) {
            return back()->with('success', "$added Akses ditambahkan. $skipped dilewati (sudah ada).");
        } elseif ($added > 0) {
            return back()->with('success', 'Semua Akses PIC Approval berhasil ditambahkan!');
        } else {
            return back()->with('error', 'Semua PIC & KPI yang dipilih sudah terdaftar!');
        }
    }

    // Menghapus data matriks
    public function destroy($id)
    {
        $matrix = ApprovalMatrix::findOrFail($id);
        $matrix->delete();

        return back()->with('success', 'Akses PIC berhasil dihapus!');
    }
}
