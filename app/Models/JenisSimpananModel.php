<?php

namespace App\Models;

use CodeIgniter\Model;

class JenisSimpananModel extends Model
{
    protected $table = 'jns_simpan';
    protected $primaryKey = 'id';
    protected $allowedFields = ['jns_simpan', 'jumlah', 'tampil'];
}
