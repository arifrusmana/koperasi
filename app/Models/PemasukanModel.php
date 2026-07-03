<?php

namespace App\Models;

use CodeIgniter\Model;

class PemasukanModel extends Model
{
    protected $table = 'tbl_trans_kas';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'tgl_catat', 'jumlah', 'keterangan', 'dk', 'akun', 
        'untuk_kas_id', 'dari_kas_id', 'jns_trans', 'user_name', 'update_data'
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
        $builder->where('tmpl_pemasukan', 'Y');
        $builder->orderBy('id', 'ASC');
        $query = $builder->get();
        return $query->getResult() ?? [];
    }

    public function get_jenis_kas($id)
    {
        $builder = $this->db->table('nama_kas_tbl');
        $builder->select('*');
        $builder->where('id', $id);
        $query = $builder->get();
        if ($query->getNumRows() > 0) {
            return $query->getRow();
        } else {
            return false;
        }
    }

    public function get_data_akun()
    {
        $builder = $this->db->table('jns_akun');
        $builder->select('*');
        $builder->where('aktif', 'Y');
        $builder->where('pemasukan', 'Y');
        $builder->orderBy('id', 'ASC');
        $query = $builder->get();
        return $query->getResult() ?? [];
    }

    public function get_jenis_akun($id)
    {
        $builder = $this->db->table('jns_akun');
        $builder->select('*');
        $builder->where('id', $id);
        $query = $builder->get();
        if ($query->getNumRows() > 0) {
            return $query->getRow();
        } else {
            return false;
        }
    }

    public function lap_data_pemasukan()
    {
        $request = \Config\Services::request();
        $kode_transaksi = $request->getVar('kode_transaksi') ?? '';
        $tgl_dari = $request->getVar('tgl_dari') ?? '';
        $tgl_sampai = $request->getVar('tgl_sampai') ?? '';

        $sql = " SELECT * FROM tbl_trans_kas WHERE akun='Pemasukan' ";
        
        if ($kode_transaksi != '') {
            $kode_transaksi = str_replace('TKD', '', $kode_transaksi);
            $kode_transaksi = (int)$kode_transaksi;
            $sql .= " AND id LIKE '%" . $this->db->escapeLikeString($kode_transaksi) . "%' ";
        } else {
            if ($tgl_dari != '' && $tgl_sampai != '') {
                $sql .= " AND DATE(tgl_catat) >= " . $this->db->escape($tgl_dari);
                $sql .= " AND DATE(tgl_catat) <= " . $this->db->escape($tgl_sampai);
            }
        }

        $query = $this->db->query($sql);
        if ($query->getNumRows() > 0) {
            return $query->getResult();
        } else {
            return false;
        }
    }

    public function get_data_transaksi_ajax($offset, $limit, $q = '', $sort = 'id', $order = 'desc')
    {
        $sql = "SELECT * FROM tbl_trans_kas WHERE akun='Pemasukan' ";
        if (is_array($q)) {
            if (isset($q['kode_transaksi']) && $q['kode_transaksi'] != '') {
                $kode = $q['kode_transaksi'];
                $kode = str_replace('TKD', '', $kode);
                $kode = (int)$kode;
                $sql .= " AND id LIKE '%" . $this->db->escapeLikeString($kode) . "%' ";
            } else {
                if (isset($q['tgl_dari']) && $q['tgl_dari'] != '' && isset($q['tgl_sampai']) && $q['tgl_sampai'] != '') {
                    $sql .= " AND DATE(tgl_catat) >= " . $this->db->escape($q['tgl_dari']);
                    $sql .= " AND DATE(tgl_catat) <= " . $this->db->escape($q['tgl_sampai']);
                }
            }
        }
        
        $countQuery = $this->db->query($sql);
        $result['count'] = $countQuery->getNumRows();
        
        $sql .= " ORDER BY {$sort} {$order} ";
        $sql .= " LIMIT {$offset}, {$limit} ";
        
        $dataQuery = $this->db->query($sql);
        $result['data'] = $dataQuery->getResult();
        return $result;
    }

    public function create()
    {
        $request = \Config\Services::request();
        $jumlah = str_replace(',', '', $request->getPost('jumlah') ?? '0');
        if ($jumlah <= 0) {
            return false;
        }
        
        $data = [
            'tgl_catat'    => $request->getPost('tgl_transaksi'),
            'jumlah'       => $jumlah,
            'keterangan'   => $request->getPost('ket'),
            'dk'           => 'D',
            'akun'         => 'Pemasukan',
            'untuk_kas_id' => $request->getPost('kas_id'),
            'jns_trans'    => $request->getPost('akun_id'),
            'user_name'    => session()->get('u_name')
        ];
        
        return $this->db->table('tbl_trans_kas')->insert($data);
    }

    public function update_transaksi($id)
    {
        $request = \Config\Services::request();
        $jumlah = str_replace(',', '', $request->getPost('jumlah') ?? '0');
        if ($jumlah <= 0) {
            return false;
        }
        
        $tanggal_u = date('Y-m-d H:i');
        
        $data = [
            'tgl_catat'    => $request->getPost('tgl_transaksi'),
            'jumlah'       => $jumlah,
            'keterangan'   => $request->getPost('ket'),
            'untuk_kas_id' => $request->getPost('kas_id'),
            'jns_trans'    => $request->getPost('akun_id'),
            'update_data'  => $tanggal_u,
            'user_name'    => session()->get('u_name')
        ];
        
        return $this->db->table('tbl_trans_kas')->where('id', $id)->update($data);
    }

    public function delete_transaksi($id)
    {
        return $this->db->table('tbl_trans_kas')->where('id', $id)->delete();
    }
}
