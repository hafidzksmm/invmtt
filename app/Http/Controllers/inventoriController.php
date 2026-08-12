<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ws;
use App\Models\DeleteRequest;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Collection;
use App\Imports\InventoriImport;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class inventoriController extends Controller
{
    public function ws()
    {
        $inventaris = ws::orderBy('created_at', 'desc')->get();
        return view('inventori.ws', compact('inventaris'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_barang' => 'required|string|max:255',
            'qty' => 'required|integer|min:0',
            'lokasi' => 'required|string|max:255',
        ]);

        // parse PN & SN (set ke array kosong bila textarea kosong)
        $pnRaw = (string) $request->pn;
        $snRaw = (string) $request->sn;

        $pnList = $pnRaw === '' ? [] : array_filter(array_map('trim', preg_split("/\r\n|\n|\r/", $pnRaw)));
        $snList = $snRaw === '' ? [] : array_filter(array_map('trim', preg_split("/\r\n|\n|\r/", $snRaw)));

        ws::create([
            'pn' => json_encode(array_values($pnList)),
            'nama_barang' => $request->nama_barang,
            'merk' => $request->merk,
            'deskripsi' => $request->deskripsi,
            'dimensi' => $request->dimensi,
            'qty' => $request->qty,
            'lokasi' => $request->lokasi,
            'sn' => json_encode(array_values($snList)),
        ]);

        return redirect()->route('view-ws')->with('success', 'Data berhasil ditambahkan.');
    }

    // UPDATE
    public function update(Request $request, $id)
    {
        $request->validate([
            'nama_barang' => 'required|string|max:255',
            'qty' => 'required|integer|min:0',
            'lokasi' => 'required|string|max:255',
        ]);

        $inventaris = ws::findOrFail($id);

        $pnRaw = (string) $request->pn;
        $snRaw = (string) $request->sn;

        $pnList = $pnRaw === '' ? [] : array_filter(array_map('trim', preg_split("/\r\n|\n|\r/", $pnRaw)));
        $snList = $snRaw === '' ? [] : array_filter(array_map('trim', preg_split("/\r\n|\n|\r/", $snRaw)));

        $inventaris->update([
            'pn' => json_encode(array_values($pnList)),
            'nama_barang' => $request->nama_barang,
            'merk' => $request->merk,
            'deskripsi' => $request->deskripsi,
            'dimensi' => $request->dimensi,
            'qty' => $request->qty,
            'lokasi' => $request->lokasi,
            'sn' => json_encode(array_values($snList)),
        ]);

        return redirect()->back()->with('success', 'Data inventaris berhasil diperbarui!');
    }

    /**
     * DELETE DATA WS (INVENTORI WORKSHOP)
     * - Approver (andi/ridhon/superadmin) -> hapus langsung
     * - Selain itu (admin biasa)          -> ajukan permintaan hapus ke approver
     */
    public function destroy($id)
    {
        $inventaris = ws::findOrFail($id);

        Log::info('[DELETE WS] destroy dipanggil', [
            'ws_id' => $id,
            'user'  => Auth::user()->username,
            'is_approver' => Auth::user()->isDeleteApprover(),
        ]);

        if (Auth::user()->isDeleteApprover()) {

            Log::info('[DELETE WS] user adalah approver, hapus langsung');

            $inventaris->delete();

            return redirect()->back()->with('success', 'Data inventaris berhasil dihapus!');
        }

        $existing = DeleteRequest::where('model_type', ws::class)
            ->where('model_id', $inventaris->id)
            ->where('status', 'pending')
            ->first();

        if ($existing) {
            Log::info('[DELETE WS] sudah ada request pending, tidak buat baru', ['existing_id' => $existing->id]);
            return redirect()->back()->with('info', 'Permintaan hapus untuk data ini sudah diajukan, menunggu persetujuan Superadmin.');
        }

        $new = DeleteRequest::create([
            'model_type'   => ws::class,
            'model_id'     => $inventaris->id,
            'requested_by' => Auth::id(),
            'status'       => 'pending',
        ]);

        Log::info('[DELETE WS] request baru dibuat', ['new_id' => $new->id]);

        return redirect()->back()->with('success', 'Permintaan hapus data inventaris dikirim ke Superadmin.');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls'
        ]);

        Excel::import(new InventoriImport, $request->file('file'));
        return redirect()->back()->with('success', 'Data inventaris berhasil diimport!');
    }

    public function export(Request $request)
    {
        $query = ws::query();

        if ($request->filled('nama_barang')) {
            $query->where('nama_barang', 'like', '%' . $request->nama_barang . '%');
        }
        if ($request->filled('merk')) {
            $query->where('merk', 'like', '%' . $request->merk . '%');
        }
        if ($request->filled('deskripsi')) {
            $query->where('deskripsi', 'like', '%' . $request->deskripsi . '%');
        }

        $data = $query->get([
            'pn', 'nama_barang', 'merk', 'deskripsi', 'dimensi', 'qty', 'lokasi', 'sn', 'created_at',
        ]);

        $exportData = new Collection();
        $exportData->push(['No','Produk No', 'Nama Barang', 'Merk', 'Deskripsi', 'Dimensi', 'Qty','Serial No', 'Lokasi', 'Tanggal Dibuat']);

        foreach ($data as $index => $item) {
            $exportData->push([
                $index + 1,
                implode(", ", json_decode($item->pn, true) ?? []),
                $item->nama_barang,
                $item->merk,
                $item->deskripsi,
                $item->dimensi,
                $item->qty,
                implode(", ", json_decode($item->sn, true) ?? []),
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
            'Data_Inventaris_' . now()->format('Ymd_His') . '.xlsx',
            ExcelWriter::XLSX
        );
    }

    public function filter(Request $request)
    {
        $query = ws::query();

        if ($request->filled('nama_barang')) {
            $query->where('nama_barang', 'like', '%' . $request->nama_barang . '%');
        }
        if ($request->filled('merk')) {
            $query->where('merk', 'like', '%' . $request->merk . '%');
        }
        if ($request->filled('deskripsi')) {
            $query->where('deskripsi', 'like', '%' . $request->deskripsi . '%');
        }

        $inventaris = $query->orderBy('created_at', 'desc')->get();
        return view('inventori.ws', compact('inventaris'));
    }
}