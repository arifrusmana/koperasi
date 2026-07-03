<?php

namespace App\Models;

use CodeIgniter\Model;

class PelunasanModel extends Model
{
    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    public function get_data_transaksi_ajax($offset, $limit, $q = '', $sort = 'id', $order = 'desc')
    {
        $sql = "SELECT v_hitung_pinjaman.* FROM v_hitung_pinjaman ";
        $where = " WHERE lunas = 'Lunas' ";
        if (is_array($q)) {
            if (isset($q['kode_transaksi']) && $q['kode_transaksi'] != '') {
                $kode = $q['kode_transaksi'];
                $kode = str_replace('TPJ', '', $kode);
                $kode = (int)$kode;
                $where .= " AND (id LIKE '%" . $this->db->escapeLikeString($kode) . "%' OR anggota_id LIKE '%" . $this->db->escapeLikeString($kode) . "%') ";
            } else {
                if (isset($q['cari_nama']) && $q['cari_nama'] != '') {
                    $where .= " AND tbl_anggota.nama LIKE '%" . $this->db->escapeLikeString($q['cari_nama']) . "%' ";
                    $sql .= " LEFT JOIN tbl_anggota ON (v_hitung_pinjaman.anggota_id = tbl_anggota.id) ";
                }
                if (isset($q['tgl_dari']) && $q['tgl_dari'] != '' && isset($q['tgl_sampai']) && $q['tgl_sampai'] != '') {
                    $where .= " AND DATE(tgl_pinjam) >= " . $this->db->escape($q['tgl_dari']);
                    $where .= " AND DATE(tgl_pinjam) <= " . $this->db->escape($q['tgl_sampai']);
                }
            }
        }
        $sql .= $where;
        $countQuery = $this->db->query($sql);
        $result['count'] = $countQuery->getNumRows();
        
        $sql .= " ORDER BY {$sort} {$order} ";
        $sql .= " LIMIT {$offset},{$limit} ";
        
        $dataQuery = $this->db->query($sql);
        $result['data'] = $dataQuery->getResult();
        return $result;
    }
}
