<?php

namespace App\Models;

use CodeIgniter\Model;

class AngsuranModel extends Model
{
    protected $table = 'tbl_pinjaman_d';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'tgl_bayar', 'pinjam_id', 'angsuran_ke', 'jumlah_bayar', 'denda_rp', 
        'ket_bayar', 'kas_id', 'jns_trans', 'keterangan', 'user_name', 
        'update_data'
    ];

    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    public function get_data_kas()
    {
        $builder = $this->db->table('nama_kas_tbl');
        $builder->select('*');
        $builder->where('aktif', 'Y');
        $builder->where('tmpl_bayar', 'Y');
        $builder->orderBy('id', 'ASC');
        $query = $builder->get();
        if ($query->getNumRows() > 0) {
            return $query->getResult();
        } else {
            return false;
        }
    }

    public function get_data_transaksi_ajax($offset, $limit, $q = '', $sort = 'id', $order = 'desc', $id = null)
    {
        $sql = "SELECT * FROM tbl_pinjaman_d WHERE pinjam_id = " . (int)$id;
        if (is_array($q)) {
            if (isset($q['kode_transaksi']) && $q['kode_transaksi'] != '') {
                $kode = $q['kode_transaksi'];
                $kode = str_replace('TBY', '', $kode);
                $kode = (int)$kode;
                $sql .= " AND id LIKE '%" . $this->db->escapeLikeString($kode) . "%'";
            }
            if (isset($q['tgl_dari']) && $q['tgl_dari'] != '' && isset($q['tgl_sampai']) && $q['tgl_sampai'] != '') {
                $sql .= " AND DATE(tgl_bayar) >= " . $this->db->escape($q['tgl_dari']);
                $sql .= " AND DATE(tgl_bayar) <= " . $this->db->escape($q['tgl_sampai']);
            }
        }
        $sql .= " AND (ket_bayar = 'Angsuran') ";
        
        $countQuery = $this->db->query($sql);
        $result['count'] = $countQuery->getNumRows();
        
        $sql .= " ORDER BY {$sort} {$order} ";
        $sql .= " LIMIT {$offset},{$limit} ";
        
        $dataQuery = $this->db->query($sql);
        $result['data'] = $dataQuery->getResult();
        return $result;
    }

    public function get_data_pembayaran_by_id($id)
    {
        $builder = $this->db->table('tbl_pinjaman_d');
        $builder->select('*');
        $builder->where('id', $id);
        $query = $builder->get();
        if ($query->getNumRows() > 0) {
            return $query->getResult();
        } else {
            return false;
        }
    }

    public function create()
    {
        $request = \Config\Services::request();
        $generalModel = new \App\Models\GeneralModel();
        
        $pinjam_id = $request->getPost('pinjam_id');
        $ags_ke = $generalModel->get_record_bayar($pinjam_id) + 1;
        $jumlah = (double)str_replace(',', '', $request->getPost('jml_bayar') ?? '0');
        $denda = (double)str_replace(',', '', $request->getPost('denda_val') ?? '0');
        $jumlah_bayar = $jumlah + $denda;
        
        $data = [
            'tgl_bayar'    => $request->getPost('tgl_transaksi'),
            'pinjam_id'    => $pinjam_id,
            'angsuran_ke'  => $ags_ke,
            'jumlah_bayar' => str_replace(',', '', $request->getPost('angsuran') ?? '0'),
            'denda_rp'     => $denda,
            'ket_bayar'    => 'Angsuran',
            'kas_id'       => $request->getPost('kas_id'),
            'jns_trans'    => '48',
            'keterangan'   => $request->getPost('ket'),
            'user_name'    => session()->get('u_name')
        ];

        $this->db->transStart();
        
        $this->db->table('tbl_pinjaman_d')->insert($data);

        $status = ($jumlah_bayar == 0) ? 'Lunas' : 'Belum';
        
        $this->db->table('tbl_pinjaman_h')
            ->where('id', $pinjam_id)
            ->update(['lunas' => $status]);

        $this->db->transComplete();
        return $this->db->transStatus();
    }

    public function get_data_angsuran($pinjam_id)
    {
        $builder = $this->db->table('tbl_pinjaman_d');
        $builder->select('*');
        $builder->where('pinjam_id', $pinjam_id);
        $builder->orderBy('tgl_bayar', 'ASC');
        $query = $builder->get();
        if ($query->getNumRows() > 0) {
            return $query->getResult();
        } else {
            return false;
        }
    }

    public function update_transaksi($id)
    {
        $request = \Config\Services::request();
        $tanggal_u = date('Y-m-d H:i');
        
        $data = [
            'tgl_bayar'   => $request->getPost('tgl_transaksi'),
            'kas_id'      => $request->getPost('kas_id'),
            'denda_rp'    => str_replace(',', '', $request->getPost('denda_val') ?? '0'),
            'update_data' => $tanggal_u,
            'keterangan'  => $request->getPost('ket'),
            'user_name'   => session()->get('u_name')
        ];

        return $this->db->table('tbl_pinjaman_d')->where('id', $id)->update($data);
    }

    public function delete_transaksi($id, $master_id)
    {
        $row_akhir = $this->db->table('tbl_pinjaman_d')
            ->selectMax('id', 'id_akhir')
            ->where('pinjam_id', $master_id)
            ->get()
            ->getRow();

        if ($row_akhir && $row_akhir->id_akhir != $id) {
            return false;
        }

        $this->db->table('tbl_pinjaman_d')->where('id', $id)->delete();
        return $this->auto_status_lunas($master_id);
    }

    public function auto_status_lunas($master_id)
    {
        $generalModel = new \App\Models\GeneralModel();
        $pinjam = $generalModel->get_data_pinjam($master_id);
        if (!$pinjam) {
            return false;
        }

        $tagihan = $pinjam->lama_angsuran * $pinjam->ags_per_bulan;
        $denda = $generalModel->get_semua_denda_by_pinjaman($master_id);
        $total_tagihan = $tagihan + $denda;
        
        $status = ($total_tagihan <= 0) ? 'Lunas' : 'Belum';
        
        return $this->db->table('tbl_pinjaman_h')
            ->where('id', $master_id)
            ->update(['lunas' => $status]);
    }
}
