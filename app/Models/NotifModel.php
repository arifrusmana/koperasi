<?php

namespace App\Models;

use CodeIgniter\Model;

class NotifModel extends Model
{
    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    public function getDataTempo(): array
    {
        $builder = $this->db->table('v_hitung_pinjaman');
        $builder->select('v_hitung_pinjaman.tempo AS tempo, v_hitung_pinjaman.tagihan AS tagihan, tbl_anggota.nama AS nama, SUM(tbl_pinjaman_d.jumlah_bayar) AS jum_bayar, SUM(tbl_pinjaman_d.denda_rp) AS jum_denda');
        $builder->where('lunas', 'Belum');
        $builder->where("DATE(tempo) < (CURDATE() + INTERVAL 14 DAY)", null, false);
        $builder->join('tbl_anggota', 'tbl_anggota.id = v_hitung_pinjaman.anggota_id', 'LEFT');
        $builder->join('tbl_pinjaman_d', 'tbl_pinjaman_d.pinjam_id = v_hitung_pinjaman.id', 'LEFT');
        $builder->orderBy('v_hitung_pinjaman.tempo', 'ASC');
        $builder->groupBy('v_hitung_pinjaman.id');
        $query = $builder->get();

        return $query->getNumRows() > 0 ? $query->getResult() : [];
    }

    public function getPengajuan(): array
    {
        $session = session();
        $builder = $this->db->table('tbl_pengajuan');

        if ($session->get('level') === 'pinjaman' || $session->get('level') === 'admin') {
            $builder->where('status', 0);
        } else {
            $builder->where('status', 1);
        }

        $query = $builder->get();
        return $query->getNumRows() > 0 ? $query->getResult() : [];
    }
}
