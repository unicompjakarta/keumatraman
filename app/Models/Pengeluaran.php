<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengeluaran extends Model
{
    protected $fillable = [
        'tanggal',
        'kategori',
        'keterangan',
        'jumlah',
    ];

    protected $casts = [
        'tanggal' => 'date:Y-m-d',
        'jumlah'  => 'decimal:2',
    ];
}
