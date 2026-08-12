<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\projek;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Collection;
use App\Imports\ProjekImport;     // <-- pastikan class ini ada: app/Imports/ProjekImport.php
use App\Exports\ProjekExport;     // <-- optional, jika Anda memakai export class
use Maatwebsite\Excel\Excel as ExcelWriter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\DeleteRequest;

class proyekController extends Controller
{
    /**
     * Tampilkan halaman inventori projek
     */
public function projek()
{
    $inventaryprojek = projek::orderBy('position')->get(); // ganti Proyek dengan nama model asli

    return view('inventori.proyek', compact('inventaryprojek'));
}

public function reorder(Request $request)
{
    foreach ($request->order as $item) {
        projek::where('id', $item['id'])
            ->update(['position' => $item['position']]);
    }

    return response()->json(['status' => 'success']);
}
    /**
     * Simpan data baru
     */
    public function store(Request $request)
{
    $request->validate([
        'nama_barang' => 'required|string|max:255',
        'jumlah' => 'required|integer|min:0',
        'lokasi' => 'required|string|max:255',
    ]);

    // Ambil raw PN & SN dari textarea
    $pnRaw = trim((string) $request->pn);

    // Ubah menjadi array per baris
    $pnList = $pnRaw === ''
        ? []
        : array_values(array_filter(array_map('trim', preg_split("/\r\n|\n|\r/", $pnRaw))));

    // Simpan ke database
    projek::create([
        'pn'         => json_encode($pnList),
        'nama_barang'=> $request->nama_barang,
        'jenis'      => $request->jenis,
        'tipe'       => $request->tipe,
        'merk'       => $request->merk,
        'ukuran'     => $request->ukuran,
        'jumlah'     => $request->jumlah,
        'lokasi'     => $request->lokasi,
    ]);

    return redirect()->route('view-projek')->with('success', 'Data berhasil ditambahkan.');
}

    /**
     * Update data berdasarkan id
     */
    public function update(Request $request, $id)
{
    $request->validate([
        'nama_barang' => 'required|string|max:255',
        'jumlah' => 'required|integer|min:0',
        'lokasi' => 'required|string|max:255',
    ]);

    // Convert PN & SN menjadi array list (per baris)
    $pnRaw = (string) $request->pn;

    $pnList = $pnRaw === '' ? [] : array_filter(array_map('trim', preg_split("/\r\n|\n|\r/", $pnRaw)));

    $inventaris = projek::findOrFail($id);

    $inventaris->update([
        'pn'          => json_encode($pnList),
        'nama_barang' => $request->nama_barang,
        'jenis'       => $request->jenis,
        'tipe'        => $request->tipe,
        'merk'        => $request->merk,
        'ukuran'      => $request->ukuran,
        'jumlah'      => $request->jumlah,
        'lokasi'      => $request->lokasi,
    ]);

    return redirect()->back()->with('success', 'Data inventaris berhasil diperbarui!');
}


    /**
     * Hapus data
     */
/**
     * Hapus data (DENGAN SISTEM APPROVAL)
     * - Approver (andi/ridhon/superadmin) -> hapus langsung
     * - Selain itu (admin biasa)          -> ajukan permintaan hapus ke approver
     */
    public function destroy($id)
    {
        $inventaris = projek::findOrFail($id);

        Log::info('[DELETE PROJEK] destroy dipanggil', [
            'projek_id' => $id,
            'user'      => Auth::user()->username,
            'is_approver' => Auth::user()->isDeleteApprover(),
        ]);

        if (Auth::user()->isDeleteApprover()) {

            Log::info('[DELETE PROJEK] user adalah approver, hapus langsung');

            $inventaris->delete();

            return redirect()->back()->with('success', 'Data inventaris berhasil dihapus!');
        }

        $existing = DeleteRequest::where('model_type', projek::class)
            ->where('model_id', $inventaris->id)
            ->where('status', 'pending')
            ->first();

        if ($existing) {
            Log::info('[DELETE PROJEK] sudah ada request pending, tidak buat baru', ['existing_id' => $existing->id]);
            return redirect()->back()->with('info', 'Permintaan hapus untuk data ini sudah diajukan, menunggu persetujuan Superadmin.');
        }

        $new = DeleteRequest::create([
            'model_type'   => projek::class,
            'model_id'     => $inventaris->id,
            'requested_by' => Auth::id(),
            'status'       => 'pending',
        ]);

        Log::info('[DELETE PROJEK] request baru dibuat', ['new_id' => $new->id]);

        return redirect()->back()->with('success', 'Permintaan hapus data inventaris project dikirim ke Superadmin.');
    }    /**
     * Import data dari Excel
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls'
        ]);

        try {
            // Pastikan class App\Imports\ProjekImport benar-benar ada
            Excel::import(new ProjekImport, $request->file('file'));
        } catch (\Throwable $e) {
            // Jika ada error class not found / lainnya, beri pesan yang jelas
            return redirect()->back()->with('error', 'Import gagal: ' . $e->getMessage());
        }

        return redirect()->back()->with('success', 'Data inventaris berhasil diimport!');
    }

    /**
     * Export data ke Excel (menggunakan anonymous export)
     */
    public function export(Request $request)
    {
        // Ambil parameter filter
        $filters = $request->only(['nama_barang','jenis','tipe','merk','ukuran']);

        // Query data sesuai filter (cari partial match)
        $query = projek::query();
        foreach ($filters as $key => $value) {
            if (!empty($value)) {
                $query->where($key, 'like', "%{$value}%");
            }
        }

        $data = $query->get([
            'pn','nama_barang','jenis','tipe','merk','ukuran','jumlah','lokasi','created_at'
        ]);

        // Siapkan collection untuk export
        $exportData = new Collection();
        $exportData->push([
            'No','Produk No','Nama Barang','Jenis','Tipe','Merk','Ukuran','Jumlah','Lokasi','Tanggal Dibuat'
        ]);

        foreach ($data as $index => $item) {
            $exportData->push([
                $index + 1,
                $item->pn,
                $item->nama_barang,
                $item->jenis,
                $item->tipe,
                $item->merk,
                $item->ukuran,
                $item->jumlah,
                $item->lokasi,
                $item->created_at ? $item->created_at->format('d-m-Y') : '',
            ]);
        }

        return Excel::download(
            new class($exportData) implements \Maatwebsite\Excel\Concerns\FromCollection {
                protected $exportData;
                public function __construct($exportData)
                {
                    $this->exportData = $exportData;
                }
                public function collection()
                {
                    return $this->exportData;
                }
            },
            'Data_Projek_' . now()->format('Ymd_His') . '.xlsx',
            ExcelWriter::XLSX
        );
    }

    /**
     * Filter - mengembalikan view atau JSON jika AJAX
     */
    public function filter(Request $request)
    {
        $query = projek::query();

        if ($request->filled('nama_barang')) {
            $query->where('nama_barang', 'like', '%' . $request->nama_barang . '%');
        }
        if ($request->filled('jenis')) {
            $query->where('jenis', 'like', '%' . $request->jenis . '%');
        }
        if ($request->filled('tipe')) {
            $query->where('tipe', 'like', '%' . $request->tipe . '%');
        }
        if ($request->filled('merk')) {
            $query->where('merk', 'like', '%' . $request->merk . '%');
        }
        if ($request->filled('ukuran')) {
            $query->where('ukuran', 'like', '%' . $request->ukuran . '%');
        }

        $inventaryprojek = $query->orderBy('created_at', 'desc')->get();

        // Jika dipanggil AJAX, kembalikan JSON agar JS bisa update tabel
        if ($request->ajax()) {
            return response()->json($inventaryprojek);
        }

        // Normal request -> render view
        return view('inventori.proyek', compact('inventaryprojek'));
    }

    /**
     * Ambil detail item (misal untuk modal)
     */
    public function getDetail(Request $request)
    {
        $id = $request->query('id');
        $item = projek::find($id);

        if (!$item) {
            return response()->json(['error' => 'Item tidak ditemukan'], 404);
        }

        return response()->json($item);
    }
}
