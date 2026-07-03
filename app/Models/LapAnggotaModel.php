<?php

namespace App\Models;

use CodeIgniter\Model;

class LapAnggotaModel extends Model {
    protected $db;

    public function __construct() {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    public function get_jml_simpanan($jenis, $id) {
        return $this->db->table('tbl_trans_sp')
                        ->selectSum('jumlah', 'jml_total')
                        ->where('anggota_id', $id)
                        ->where('dk', 'D')
                        ->where('jenis_id', $jenis)
                        ->get()
                        ->getRow();
    }

    public function get_jenis_simpan() {
        $query = $this->db->table('jns_simpan')->where('tampil', 'Y')->get();
        return $query->getNumRows() > 0 ? $query->getResult() : false;
    }

    public function get_jml_penarikan($jenis, $id) {
        return $this->db->table('tbl_trans_sp')
                        ->selectSum('jumlah', 'jml_total')
                        ->where('dk', 'K')
                        ->where('anggota_id', $id)
                        ->where('jenis_id', $jenis)
                        ->get()
                        ->getRow();
    }

    public function get_data_anggota($limit, $start) {
        $query = $this->db->table('tbl_anggota')
                          ->where('aktif', 'Y')
                          ->orderBy('id', 'ASC')
                          ->limit($limit, $start)
                          ->get();
        return $query->getNumRows() > 0 ? $query->getResult() : false;
    }

    public function lap_data_anggota() {
        $query = $this->db->table('tbl_anggota')
                          ->where('aktif', 'Y')
                          ->orderBy('id', 'ASC')
                          ->get();
        return $query->getNumRows() > 0 ? $query->getResult() : false;
    }

    public function get_jml_data_anggota() {
        return $this->db->table('tbl_anggota')->where('aktif', 'Y')->countAllResults();
    }

    public function get_data_pinjam($id) {
        return $this->db->table('v_hitung_pinjaman')->where('anggota_id', $id)->get()->getRow() ?: false;
    }

    public function get_jml_bayar($id) {
        return $this->db->table('tbl_pinjaman_d')
                        ->selectSum('jumlah_bayar', 'total')
                        ->where('pinjam_id', $id)
                        ->get()
                        ->getRow();
    }

    public function get_jml_denda($id) {
        return $this->db->table('tbl_pinjaman_d')
                        ->selectSum('denda_rp', 'total_denda')
                        ->where('pinjam_id', $id)
                        ->get()
                        ->getRow();
    }
}
