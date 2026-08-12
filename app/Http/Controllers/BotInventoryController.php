<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ws;
use Illuminate\Support\Facades\Log;

class BotInventoryController extends Controller
{
    public function handle(Request $request)
    {
        $validated = $request->validate([
            'action'    => 'required|in:add,remove,update',
            'item_name' => 'required|string|max:255',
            'quantity'  => 'required|numeric|min:0',
            'unit'      => 'nullable|string|max:100',
            'notes'     => 'nullable|string',
        ]);

        Log::info('[BOT INVENTORY] request masuk', $validated);

        // cari item berdasarkan nama barang (case-insensitive)
        $item = ws::whereRaw('LOWER(nama_barang) = ?', [strtolower($validated['item_name'])])
            ->first();

        $deskripsiTambahan = trim(
            ($validated['unit'] ?? '') . (!empty($validated['notes']) ? ' - ' . $validated['notes'] : '')
        );

        switch ($validated['action']) {

            case 'add':
                if ($item) {
                    $item->qty = $item->qty + $validated['quantity'];
                    if ($deskripsiTambahan) {
                        $item->deskripsi = $deskripsiTambahan;
                    }
                    $item->save();
                } else {
                    $item = ws::create([
                        'pn'          => json_encode([]),
                        'nama_barang' => $validated['item_name'],
                        'merk'        => null,
                        'deskripsi'   => $deskripsiTambahan,
                        'dimensi'     => null,
                        'qty'         => $validated['quantity'],
                        'lokasi'      => 'Belum diisi',
                        'sn'          => json_encode([]),
                    ]);
                }
                break;

            case 'remove':
                if (!$item) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => "Item '{$validated['item_name']}' tidak ditemukan.",
                    ], 404);
                }

                $item->qty = max(0, $item->qty - $validated['quantity']);
                $item->save();
                break;

            case 'update':
                if (!$item) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => "Item '{$validated['item_name']}' tidak ditemukan.",
                    ], 404);
                }

                $item->qty = $validated['quantity'];
                if ($deskripsiTambahan) {
                    $item->deskripsi = $deskripsiTambahan;
                }
                $item->save();
                break;
        }

        return response()->json([
            'status'  => 'success',
            'action'  => $validated['action'],
            'data'    => [
                'id'          => $item->id,
                'nama_barang' => $item->nama_barang,
                'qty'         => $item->qty,
                'lokasi'      => $item->lokasi,
                'deskripsi'   => $item->deskripsi,
            ],
        ]);
    }
}