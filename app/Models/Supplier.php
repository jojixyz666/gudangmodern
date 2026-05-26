<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'kode', 'nama', 'kontak_person', 'telepon', 'email',
        'alamat', 'kota', 'npwp', 'status',
    ];
}
