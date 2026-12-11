<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/*
 * One DISC centre's contacts (city, phone, Facebook page, map link) for the
 * page printed QR codes open, /qr/disc. The table has no primary key; `id`
 * is only the order the centres are listed in.
 */
class InfoDisc extends Model
{
    protected $table = 'info_disc';

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'id';
}
