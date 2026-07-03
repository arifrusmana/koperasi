<?php

namespace App\Models;

use CodeIgniter\Model;

class DataBarangModel extends Model
{
    protected $table = 'tbl_barang';
    protected $primaryKey = 'id';
    protected $allowedFields = ['nm_barang', 'type', 'merk', 'harga', 'jml_brg', 'ket'];
}
