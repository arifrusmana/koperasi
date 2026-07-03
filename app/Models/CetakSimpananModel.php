<?php

namespace App\Models;

use CodeIgniter\Model;

class CetakSimpananModel extends Model {
    protected $db;

    public function __construct() {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    public function lap_data_simpanan($id) {
        return $this->db->table('tbl_trans_sp')->where('id', $id)->get()->getResult();
    }

    public function lap_data_penarikan($id) {
        return $this->db->table('tbl_trans_sp')->where('id', $id)->get()->getResult();
    }

    public function get_data_anggota($id) {
        return $this->db->table('tbl_anggota')->where('id', $id)->get()->getRow();
    }

    public function get_jenis_simpan($id) {
        return $this->db->table('jns_simpan')->where('id', $id)->get()->getRow();
    }
}
