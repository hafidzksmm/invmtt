<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;
use Illuminate\Support\Facades\Storage;
class DoModel extends Model
{
    use LogsActivity; 

    protected $table = 'do';

    protected $fillable = [
        'project',
        'vendor',
        'year',
        'tanggal_do',
        'nomor_do',
        'tanggal_bast',
        'position'
    ];



    public function files()
    {
        return $this->hasMany(ProjectFile::class, 'do_id');
    }

    public function performDelete(): void
{
    $deletedPosition = $this->position;
    $year = $this->year;

    foreach ($this->files as $file) {
        Storage::disk('public')->delete($file->file_path);
        $file->delete();
    }

    $this->delete();

    self::where('year', $year)
        ->where('position', '>', $deletedPosition)
        ->decrement('position');
}
}