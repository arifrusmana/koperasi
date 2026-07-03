<?php

namespace App\Models;

use CodeIgniter\Model;

class PenarikanModel extends Model
{
    protected $table = 'tbl_trans_sp';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'tgl_transaksi', 'anggota_id', 'jenis_id', 'jumlah', 'keterangan', 
        'akun', 'dk', 'kas_id', 'user_name', 'nama_penyetor', 
        'no_identitas', 'alamat', 'update_data'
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
        $builder->where('tmpl_penarikan', 'Y');
        $builder->orderBy('id', 'ASC');
        $query = $builder->get();
        if ($query->getNumRows() > 0) {
            return $query->getResult();
        } else {
            return false;
        }
    }

    public function lap_data_penarikan()
    {
        $request = \Config\Services::request();
        $kode_transaksi = $request->getVar('kode_transaksi') ?? '';
        $cari_simpanan = $request->getVar('cari_simpanan') ?? '';
        $tgl_dari = $request->getVar('tgl_dari') ?? '';
        $tgl_sampai = $request->getVar('tgl_sampai') ?? '';

        $sql = " SELECT * FROM tbl_trans_sp WHERE dk='K' ";
        
        if ($kode_transaksi != '') {
            $kode_transaksi = str_replace('TRD', '', $kode_transaksi);
            $kode_transaksi = str_replace('AG', '', $kode_transaksi);
            $kode_transaksi = (int)$kode_transaksi;
            $sql .= " AND (id LIKE '%" . $this->db->escapeLikeString($kode_transaksi) . "%' OR anggota_id LIKE '%" . $this->db->escapeLikeString($kode_transaksi) . "%') ";
        } else {
            if ($cari_simpanan != '') {
                $sql .= " AND jenis_id LIKE '" . $this->db->escapeLikeString($cari_simpanan) . "%' ";
            }
            if ($tgl_dari != '' && $tgl_sampai != '') {
                $sql .= " AND DATE(tgl_transaksi) >= " . $this->db->escape($tgl_dari);
                $sql .= " AND DATE(tgl_transaksi) <= " . $this->db->escape($tgl_sampai);
            }
        }

        $query = $this->db->query($sql);
        if ($query->getNumRows() > 0) {
            return $query->getResult();
        } else {
            return false;
        }
    }

    public function get_data_anggota($id)
    {
        $builder = $this->db->table('tbl_anggota');
        $builder->select('*');
        $builder->where('id', $id);
        $query = $builder->get();
        if ($query->getNumRows() > 0) {
            return $query->getRow();
        } else {
            return false;
        }
    }

    public function get_jenis_simpan($id)
    {
        $builder = $this->db->table('jns_simpan');
        $builder->select('*');
        $builder->where('id', $id);
        $query = $builder->get();
        if ($query->getNumRows() > 0) {
            return $query->getRow();
        } else {
            return false;
        }
    }

    public function get_jml_penarikan()
    {
        $builder = $this->db->table('tbl_trans_sp');
        $builder->selectSum('jumlah', 'jml_total');
        $builder->where('dk', 'K');
        $query = $builder->get();
        return $query->getRow();
    }

    public function get_data_transaksi_ajax($offset, $limit, $q = '', $sort = 'id', $order = 'desc')
    {
        $sql = "SELECT * FROM tbl_trans_sp WHERE dk='K' ";
        if (is_array($q)) {
            if (isset($q['kode_transaksi']) && $q['kode_transaksi'] != '') {
                $kode = $q['kode_transaksi'];
                $kode = str_replace('TRK', '', $kode);
                $kode = str_replace('AG', '', $kode);
                $kode = (int)$kode;
                $sql .= " AND (id LIKE '%" . $this->db->escapeLikeString($kode) . "%' OR anggota_id LIKE '%" . $this->db->escapeLikeString($kode) . "%') ";
            } else {
                if (isset($q['cari_simpanan']) && $q['cari_simpanan'] != '') {
                    $sql .= " AND jenis_id LIKE '" . $this->db->escapeLikeString($q['cari_simpanan']) . "%' ";
                }
                if (isset($q['tgl_dari']) && $q['tgl_dari'] != '' && isset($q['tgl_sampai']) && $q['tgl_sampai'] != '') {
                    $sql .= " AND DATE(tgl_transaksi) >= " . $this->db->escape($q['tgl_dari']);
                    $sql .= " AND DATE(tgl_transaksi) <= " . $this->db->escape($q['tgl_sampai']);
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
            'tgl_transaksi' => $request->getPost('tgl_transaksi'),
            'anggota_id'    => $request->getPost('anggota_id'),
            'jenis_id'      => $request->getPost('jenis_id'),
            'jumlah'        => $jumlah,
            'keterangan'    => $request->getPost('ket'),
            'akun'          => 'Penarikan',
            'dk'            => 'K',
            'kas_id'        => $request->getPost('kas_id'),
            'user_name'     => session()->get('u_name'),
            'nama_penyetor' => $request->getPost('nama_penyetor'),
            'no_identitas'  => $request->getPost('no_identitas'),
            'alamat'        => $request->getPost('alamat')
        ];
        
        return $this->db->table('tbl_trans_sp')->insert($data);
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
            'tgl_transaksi' => $request->getPost('tgl_transaksi'),
            'jenis_id'      => $request->getPost('jenis_id'),
            'jumlah'        => $jumlah,
            'keterangan'    => $request->getPost('ket'),
            'kas_id'        => $request->getPost('kas_id'),
            'update_data'   => $tanggal_u,
            'user_name'     => session()->get('u_name'),
            'nama_penyetor' => $request->getPost('nama_penyetor'),
            'no_identitas'  => $request->getPost('no_identitas'),
            'alamat'        => $request->getPost('alamat')
        ];
        
        return $this->db->table('tbl_trans_sp')->where('id', $id)->update($data);
    }

    public function delete_transaksi($id)
    {
        return $this->db->table('tbl_trans_sp')->where('id', $id)->delete();
    }

    public function get_jml_simpanan($anggota_id)
    {
        $db = \Config\Database::connect();
        
        $simpan = $db->table('tbl_trans_sp')
                     ->selectSum('jumlah', 'total')
                     ->where('anggota_id', $anggota_id)
                     ->where('dk', 'D')
                     ->get()
                     ->getRow();
                     
        $tarik = $db->table('tbl_trans_sp')
                    ->selectSum('jumlah', 'total')
                    ->where('anggota_id', $anggota_id)
                    ->where('dk', 'K')
                    ->get()
                    ->getRow();
                    
        $total = ($simpan ? ($simpan->total ?? 0) : 0) - ($tarik ? ($tarik->total ?? 0) : 0);
        return (object) ['total' => $total];
    }
}
