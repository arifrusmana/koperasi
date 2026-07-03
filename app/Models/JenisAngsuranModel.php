<?php

namespace App\Models;

use CodeIgniter\Model;

class JenisAngsuranModel extends Model
{
    protected $table = 'jns_angsuran';
    protected $primaryKey = 'id';
    protected $allowedFields = ['ket', 'aktif'];
}
