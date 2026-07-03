<?php

namespace App\Models;

use CodeIgniter\Model;

class JenisKasModel extends Model
{
    protected $table = 'nama_kas_tbl';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'nama', 'aktif', 'tmpl_simpan', 'tmpl_penarikan', 
        'tmpl_pinjaman', 'tmpl_bayar', 'tmpl_pemasukan', 
        'tmpl_pengeluaran', 'tmpl_transfer'
    ];
}
