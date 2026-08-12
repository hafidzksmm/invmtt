<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeleteRequest extends Model
{
    protected $guarded = [];

    protected $casts = [
        'decided_at' => 'datetime',
    ];

    public function model()
    {
        return $this->morphTo();
    }

    public function requestedBy()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Label yang enak dibaca untuk data yang mau dihapus,
     * ditampilkan di halaman approval.
     */
    public function modelLabel(): string
    {
        $record = $this->model;

        if (!$record) {
            return 'Data tidak ditemukan (mungkin sudah dihapus)';
        }

        if ($record instanceof DoModel) {
            return 'DO: ' . ($record->project ?? '-') . ' — ' . ($record->vendor ?? '-');
        }

        if ($record instanceof ws) {
            return 'Inventori Workshop: ' . ($record->nama_barang ?? '-') . ' — ' . ($record->lokasi ?? '-');
        }

        if ($record instanceof asetjual) {
            return 'Aset Jual: ' . ($record->nama_barang ?? '-') . ' — ' . ($record->merk ?? '-') . ' ' . ($record->tipe ?? '');
        }

        if ($record instanceof projek) {
            return 'Inventory Project: ' . ($record->nama_barang ?? '-') . ' — ' . ($record->lokasi ?? '-');
        }
        if ($record instanceof \App\Models\TrainingProvider) {
            return 'Principal Sertifikasi: ' . ($record->name ?? '-');
        }

        if ($record instanceof \App\Models\TrainingCertificate) {
            $providerName = optional($record->provider)->name;
            return 'Sertifikat: ' . ($record->title ?? '-') . ($providerName ? ' — ' . $providerName : '');
        }
        return class_basename($this->model_type) . ' #' . $this->model_id;
    }
}   