<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengajuan extends Model
{
    protected $fillable = [
        'tanggal',
        'keperluan',
        'keterangan',
        'jumlah',
        'status',
    ];

    protected $casts = [
        'tanggal' => 'date:Y-m-d',
        'jumlah'  => 'decimal:2',
    ];
}
