<?php

namespace App\Models;

use CodeIgniter\Model;

class JenisAkunModel extends Model
{
    protected $table = 'jns_akun';
    protected $primaryKey = 'id';
    protected $allowedFields = ['kd_aktiva', 'jns_trans', 'akun', 'laba_rugi', 'pemasukan', 'pengeluaran', 'aktif'];
}
