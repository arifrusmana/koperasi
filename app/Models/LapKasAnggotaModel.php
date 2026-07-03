<?php

namespace App\Models;

use CodeIgniter\Model;

class LapKasAnggotaModel extends Model
{
    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    public function get_jml_simpanan($jenis, $id)
    {
        $builder = $this->db->table('tbl_trans_sp');
        $builder->selectSum('jumlah', 'jml_total');
        $builder->where('anggota_id', $id);
        $builder->where('dk', 'D');
        $builder->where('jenis_id', $jenis);
        $query = $builder->get();
        return $query->getRow();
    }

    public function get_jenis_simpan()
    {
        $builder = $this->db->table('jns_simpan');
        $builder->select('*');
        $builder->where('tampil', 'Y');
        $query = $builder->get();
        return $query->getResult() ?? [];
    }

    public function get_jml_penarikan($jenis, $id)
    {
        $builder = $this->db->table('tbl_trans_sp');
        $builder->selectSum('jumlah', 'jml_total');
        $builder->where('dk', 'K');
        $builder->where('anggota_id', $id);
        $builder->where('jenis_id', $jenis);
        $query = $builder->get();
        return $query->getRow();
    }

    public function get_data_anggota($limit, $start, $q = '')
    {
        $request = \Config\Services::request();
        $anggota_id = $request->getVar('anggota_id') ?? '';
        
        $sql = "SELECT * FROM tbl_anggota WHERE aktif='Y'";
        if ($anggota_id != '') {
            $anggota_id = str_replace('AG', '', $anggota_id);
            $sql .= " AND (id LIKE '%" . $this->db->escapeLikeString($anggota_id) . "%' OR nama LIKE '%" . $this->db->escapeLikeString($anggota_id) . "%') ";
        }
        $sql .= " LIMIT " . (int)$start . ", " . (int)$limit;
        
        $query = $this->db->query($sql);
        return $query->getResult() ?? [];
    }

    public function lap_data_anggota()
    {
        $request = \Config\Services::request();
        $anggota_id = $request->getVar('anggota_id') ?? '';
        
        $sql = "SELECT * FROM tbl_anggota WHERE aktif='Y'";
        if ($anggota_id != '') {
            $anggota_id = str_replace('AG', '', $anggota_id);
            $sql .= " AND (id = " . (int)$anggota_id . ") ";
        }
        $query = $this->db->query($sql);
        return $query->getResult() ?? [];
    }

    public function get_jml_data_anggota()
    {
        return $this->db->table('tbl_anggota')->where('aktif', 'Y')->countAllResults();
    }

    public function get_data_pinjam($id)
    {
        $builder = $this->db->table('v_hitung_pinjaman');
        $builder->select('*');
        $builder->where('anggota_id', $id);
        $builder->where('lunas', 'Belum');
        $query = $builder->get();
        if ($query->getNumRows() > 0) {
            return $query->getRow();
        }
        return [];
    }

    public function get_peminjam_lunas($id)
    {
        return $this->db->table('v_hitung_pinjaman')
            ->where('lunas', 'Lunas')
            ->where('anggota_id', $id)
            ->countAllResults();
    }

    public function get_peminjam_tot($id)
    {
        return $this->db->table('v_hitung_pinjaman')
            ->where('anggota_id', $id)
            ->countAllResults();
    }

    public function get_jml_pinjaman($id)
    {
        $builder = $this->db->table('v_hitung_pinjaman');
        $builder->selectSum('jumlah', 'total');
        $builder->where('anggota_id', $id);
        $query = $builder->get();
        return $query->getRow();
    }

    public function get_jml_tagihan($id)
    {
        $builder = $this->db->table('v_hitung_pinjaman');
        $builder->selectSum('tagihan', 'total');
        $builder->where('anggota_id', $id);
        $query = $builder->get();
        return $query->getRow();
    }

    public function get_jml_bayar($id)
    {
        $builder = $this->db->table('tbl_pinjaman_d');
        $builder->selectSum('jumlah_bayar', 'total');
        $builder->where('pinjam_id', $id);
        $query = $builder->get();
        return $query->getRow();
    }

    public function get_jml_denda($id)
    {
        $builder = $this->db->table('tbl_pinjaman_d');
        $builder->selectSum('denda_rp', 'total_denda');
        $builder->where('pinjam_id', $id);
        $query = $builder->get();
        return $query->getRow();
    }
}
