<?php

namespace App\Models;

use CodeIgniter\Model;

class PinjamanModel extends Model
{
    protected $table = 'tbl_pinjaman_h';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'tgl_pinjam', 'anggota_id', 'barang_id', 'lama_angsuran', 'jumlah', 
        'bunga', 'biaya_adm', 'dk', 'jns_trans', 'kas_id', 
        'keterangan', 'user_name', 'update_data'
    ];

    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
        helper('fungsi_helper');
    }

    public function get_pengajuan()
    {
        $request = \Config\Services::request();
        $offset = $request->getPost('offset') ?? 0;
        $limit = $request->getPost('limit') ?? 10;
        $search = $request->getPost('search') ?? '';
        
        $fr_jenis = $request->getPost('fr_jenis') ?? [];
        $fr_status = $request->getPost('fr_status') ?? [];
        $fr_bulan = $request->getPost('fr_bulan') ?? '';
        $tgl_dari = $request->getPost('tgl_dari') ?? '';
        $tgl_sampai = $request->getPost('tgl_sampai') ?? '';
        
        $where = "";
        if ($fr_bulan != '') {
            $bln_dari = date("Y-m-d", strtotime($fr_bulan . "-01 -1 month"));
            $bln_dari = substr($bln_dari, 0, 7) . '-21';
            $bln_samp = $fr_bulan . '-20';
            $where .= " AND DATE(tgl_input) >= " . $this->db->escape($bln_dari);
            $where .= " AND DATE(tgl_input) <= " . $this->db->escape($bln_samp);
        } else {
            if ($tgl_dari != '' && $tgl_sampai != '') {
                $where .= " AND DATE(tgl_input) >= " . $this->db->escape($tgl_dari);
                $where .= " AND DATE(tgl_input) <= " . $this->db->escape($tgl_sampai);
            }
        }

        if (session()->get('level') == 'operator') {
            $where .= " AND (a.status = '1' OR a.status = '3') ";
        }

        if (!empty($fr_jenis)) {
            $where .= " AND (";
            $no = 1;
            foreach ($fr_jenis as $fr) {
                if ($no > 1) {
                    $where .= " OR ";
                }
                $where .= " a.jenis = " . $this->db->escape($fr);
                $no++;
            }
            $where .= ") ";
        }

        if (!empty($fr_status)) {
            $where .= " AND (";
            $no = 1;
            foreach ($fr_status as $fr) {
                if ($no > 1) {
                    $where .= " OR ";
                }
                $where .= " a.status = " . $this->db->escape($fr);
                $no++;
            }
            $where .= ") ";
        }

        $order_by = " ORDER BY tgl_input DESC";
        $sort = $request->getPost('sort');
        $order = $request->getPost('order');
        if ($sort && $order) {
            $order_by = " ORDER BY " . $this->db->escapeString($sort) . " " . $this->db->escapeString($order) . " ";
        }
        $sql_limit = " LIMIT " . (int)$offset . "," . (int)$limit . " ";
        
        $sql_tampil = "SELECT 
            a.id AS id, a.no_ajuan AS no_ajuan, a.ajuan_id AS ajuan_id, a.anggota_id AS anggota_id, a.tgl_input AS tgl_input, a.jenis AS jenis, a.nominal AS nominal, a.lama_ags AS lama_ags, a.keterangan AS keterangan, a.status AS status, a.alasan AS alasan, a.tgl_update AS tgl_update, a.tgl_cair AS tgl_cair,
            b.identitas AS identitas, b.nama AS nama, b.departement AS departement
            FROM tbl_pengajuan AS a
            LEFT JOIN tbl_anggota AS b ON b.id = a.anggota_id
            WHERE 1=1 " . $where . " " . $order_by . " " . $sql_limit;
        
        $query = $this->db->query($sql_tampil);
        $data_list = $query->getResult();

        $sql_total = "SELECT id FROM tbl_pengajuan AS a WHERE 1=1 " . $where;
        $query_total = $this->db->query($sql_total);
        $total = $query_total->getNumRows();

        $data_list_i = [];
        foreach ($data_list as $key => $val) {
            $tgl_arr = explode(' ', $val->tgl_input);
            $tgl = $tgl_arr[0];
            $val->tgl_input_txt = jin_date_ina($tgl);
            $val->tgl_update_txt = jin_date_ina($tgl);
            $val->tgl_cair_txt = jin_date_ina($val->tgl_cair);
            $val->tgl_input = substr($val->tgl_input, 0, 16);
            $val->tgl_update = substr($val->tgl_update, 0, 16);
            $val->nominal = number_format($val->nominal);

            // sisa pinjaman
            $sisa_p = $this->get_sisa_pinjaman($val->anggota_id);
            $val->sisa_jml = number_format($sisa_p['sisa_jml']);
            $val->sisa_tagihan = number_format($sisa_p['sisa_tagihan']);
            $val->sisa_ags = number_format($sisa_p['sisa_ags']);

            $data_list_i[$key] = $val;
        }

        return ['rows' => $data_list_i, 'total' => $total];
    }

    public function get_pengajuan_cetak()
    {
        $request = \Config\Services::request();
        $fr_jenis = $request->getVar('fr_jenis') ? explode(',', $request->getVar('fr_jenis')) : [];
        $fr_status = $request->getVar('fr_status') ? explode(',', $request->getVar('fr_status')) : [];
        $fr_bulan = $request->getVar('fr_bulan') ?? '';
        $tgl_dari = $request->getVar('tgl_dari') ?? '';
        $tgl_sampai = $request->getVar('tgl_sampai') ?? '';

        $where = "";

        if ($fr_bulan != '') {
            $bln_dari = date("Y-m-d", strtotime($fr_bulan . "-01 -1 month"));
            $bln_dari = substr($bln_dari, 0, 7) . '-21';
            $bln_samp = $fr_bulan . '-20';
            $where .= " AND DATE(tgl_input) >= " . $this->db->escape($bln_dari);
            $where .= " AND DATE(tgl_input) <= " . $this->db->escape($bln_samp);
        } else {
            if ($tgl_dari != '' && $tgl_sampai != '') {
                $where .= " AND DATE(tgl_input) >= " . $this->db->escape($tgl_dari);
                $where .= " AND DATE(tgl_input) <= " . $this->db->escape($tgl_sampai);
            }
        }

        if (session()->get('level') == 'operator') {
            $where .= " AND (a.status = '1' OR a.status = '3') ";
        }
        
        $fr_jenis = array_diff($fr_jenis, [null, false, '']);
        $fr_status = array_diff($fr_status, [null, false, '']);
        
        if (!empty($fr_jenis)) {
            $where .= " AND (";
            $no = 1;
            foreach ($fr_jenis as $fr) {
                if ($fr != '') {
                    if ($no > 1) {
                        $where .= " OR ";
                    }
                    $where .= " a.jenis = " . $this->db->escape($fr);
                    $no++;
                }
            }
            $where .= ") ";
        }

        if (!empty($fr_status)) {
            $where .= " AND (";
            $no = 1;
            foreach ($fr_status as $fr) {
                if ($fr != '') {
                    if ($no > 1) {
                        $where .= " OR ";
                    }
                    $where .= " a.status = " . $this->db->escape($fr);
                    $no++;
                }
            }
            $where .= ") ";
        }

        $order_by = " ORDER BY tgl_input ASC";
        
        $sql_tampil = "SELECT 
            a.id AS id, a.no_ajuan AS no_ajuan, a.ajuan_id AS ajuan_id, a.anggota_id AS anggota_id, a.tgl_input AS tgl_input, a.jenis AS jenis, a.nominal AS nominal, a.lama_ags AS lama_ags, a.keterangan AS keterangan, a.status AS status, a.alasan AS alasan, a.tgl_update AS tgl_update, a.tgl_cair AS tgl_cair,
            b.identitas AS identitas, b.nama AS nama, b.departement AS departement
            FROM tbl_pengajuan AS a
            LEFT JOIN tbl_anggota AS b ON b.id = a.anggota_id
            WHERE 1=1 " . $where . " " . $order_by;
        
        $query = $this->db->query($sql_tampil);
        $data_list = $query->getResult();

        $sql_total = "SELECT id FROM tbl_pengajuan AS a WHERE 1=1 " . $where;
        $query_total = $this->db->query($sql_total);
        $total = $query_total->getNumRows();

        $data_list_i = [];
        foreach ($data_list as $key => $val) {
            $tgl_arr = explode(' ', $val->tgl_input);
            $tgl = $tgl_arr[0];
            $val->tgl_input_txt = jin_date_ina($tgl, 'pendek');
            $val->tgl_update_txt = jin_date_ina($tgl);
            $val->tgl_cair_txt = jin_date_ina($val->tgl_cair);
            $val->tgl_input = substr($val->tgl_input, 0, 16);
            $val->tgl_update = substr($val->tgl_update, 0, 16);
            $val->nominal = number_format($val->nominal);

            // sisa pinjaman
            $sisa_p = $this->get_sisa_pinjaman($val->anggota_id);
            $val->sisa_jml = number_format($sisa_p['sisa_jml']);
            $val->sisa_tagihan = number_format($sisa_p['sisa_tagihan']);
            $val->sisa_ags = number_format($sisa_p['sisa_ags']);

            $data_list_i[$key] = $val;
        }

        return ['rows' => $data_list_i, 'total' => $total];
    }

    public function get_sisa_pinjaman($anggota_id)
    {
        $builder = $this->db->table('v_hitung_pinjaman');
        $builder->select('*');
        $builder->where('lunas', 'Belum');
        $builder->where('anggota_id', $anggota_id);
        $query = $builder->get();

        $out = [
            'sisa_jml' => 0,
            'sisa_tagihan' => 0,
            'sisa_ags' => 0
        ];

        if ($query->getNumRows() > 0) {
            $result = $query->getResult();
            $item = 0;
            $sisa_tagihan = 0;
            $sisa_ags = 0;
            foreach ($result as $row) {
                $item++;
                $sisa_tagihan += $row->tagihan - $this->get_jml_bayar($row->id);
                $sisa_ags += $row->lama_angsuran - $this->get_sisa_ags($row->id);
            }
            $out['sisa_jml'] = $item;
            $out['sisa_tagihan'] = $sisa_tagihan;
            $out['sisa_ags'] = $sisa_ags;
        }
        return $out;
    }

    public function get_jml_bayar($pinjam_id)
    {
        $builder = $this->db->table('tbl_pinjaman_d');
        $builder->selectSum('jumlah_bayar', 'total');
        $builder->where('pinjam_id', $pinjam_id);
        $query = $builder->get();
        $row = $query->getRow();
        return $row ? ($row->total ?? 0) : 0;
    }

    public function get_sisa_ags($pinjam_id)
    {
        $builder = $this->db->table('tbl_pinjaman_d');
        $builder->selectMax('angsuran_ke', 'angsuran_ke');
        $builder->where('pinjam_id', $pinjam_id);
        $query = $builder->get();
        $row = $query->getRow();
        return $row ? ($row->angsuran_ke ?? 0) : 0;
    }

    public function pengajuan_aksi()
    {
        $request = \Config\Services::request();
        $status = $request->getPost('aksi');
        $id = $request->getPost('id');
        $alasan = $request->getPost('alasan');
        $status_txt = 0;
        $tgl_cair = '';
        $tanggal_u = date('Y-m-d H:i');

        switch ($status) {
            case 'Hapus':
                return $this->db->table('tbl_pengajuan')->where('id', $id)->delete();
            case 'Setuju':
                $status_txt = 1;
                $tgl_cair = $request->getPost('tgl_cair');
                $simpan_arr = [
                    'status'     => $status_txt,
                    'alasan'     => $alasan,
                    'tgl_cair'   => $tgl_cair,
                    'tgl_update' => $tanggal_u
                ];
                break;
            case 'Tolak':
                $status_txt = 2;
                $simpan_arr = [
                    'status'     => $status_txt,
                    'alasan'     => $alasan,
                    'tgl_update' => $tanggal_u
                ];
                break;
            case 'Pending':
                $status_txt = 0;
                $simpan_arr = [
                    'status'     => $status_txt,
                    'alasan'     => $alasan,
                    'tgl_update' => $tanggal_u
                ];
                break;
            case 'Batal':
                $status_txt = 4;
                $simpan_arr = [
                    'status'     => $status_txt,
                    'tgl_update' => $tanggal_u
                ];
                break;
            case 'Terlaksana':
                $status_txt = 3;
                $simpan_arr = [
                    'status'     => $status_txt,
                    'tgl_update' => $tanggal_u
                ];
                break;
            case 'Belum':
                $status_txt = 1;
                $simpan_arr = [
                    'status'     => $status_txt,
                    'tgl_update' => $tanggal_u
                ];
                break;
            default:
                return false;
        }

        return $this->db->table('tbl_pengajuan')->where('id', $id)->update($simpan_arr);
    }

    public function pengajuan_edit()
    {
        $request = \Config\Services::request();
        $kolom = $request->getPost('name');
        $id = $request->getPost('pk');
        $value = $request->getPost('value');
        $value_insert = $value;
        if ($kolom == 'nominal') {
            $value_insert = preg_replace("/[^0-9]/", "", $value);
        } else if ($kolom == 'keterangan') {
            // ok
        } else if ($kolom == 'lama_ags') {
            $value_insert = preg_replace("/[^0-9]/", "", $value);
        } else {
            return false;
        }

        $tanggal_u = date('Y-m-d H:i');
        $simpan_arr = [
            $kolom       => $value_insert,
            'tgl_update' => $tanggal_u
        ];

        if ($this->db->table('tbl_pengajuan')->where('id', $id)->update($simpan_arr)) {
            if ($kolom == 'nominal') {
                $value = number_format((double)$value_insert);
            }
            return $value;
        } else {
            return 'Error';
        }
    }

    public function get_data_kas()
    {
        $builder = $this->db->table('nama_kas_tbl');
        $builder->select('*');
        $builder->where('aktif', 'Y');
        $builder->where('tmpl_pinjaman', 'Y');
        $builder->orderBy('id', 'ASC');
        $query = $builder->get();
        return $query->getResult() ?? [];
    }

    public function get_data_angsuran()
    {
        $builder = $this->db->table('jns_angsuran');
        $builder->select('*');
        $builder->where('aktif', 'Y');
        $builder->orderBy('ket', 'ASC');
        $query = $builder->get();
        return $query->getResult() ?? [];
    }

    public function get_data_bunga()
    {
        $builder = $this->db->table('suku_bunga');
        $builder->select('*');
        $builder->where('opsi_key', 'bg_pinjam');
        $builder->orderBy('id', 'ASC');
        $query = $builder->get();
        if ($query->getNumRows() > 0) {
            return $query->getResult();
        } else {
            return false;
        }
    }

    public function get_biaya_adm()
    {
        $builder = $this->db->table('suku_bunga');
        $builder->select('*');
        $builder->where('opsi_key', 'biaya_adm');
        $builder->orderBy('id', 'ASC');
        $query = $builder->get();
        if ($query->getNumRows() > 0) {
            return $query->getResult();
        } else {
            return false;
        }
    }

    public function get_id_barang()
    {
        $builder = $this->db->table('tbl_barang');
        $builder->select('*');
        $builder->where('jml_brg >', 0);
        $builder->orWhere('type', 'uang');
        $builder->orderBy('nm_barang', 'ASC');
        $query = $builder->get();
        return $query->getResult() ?? [];
    }

    public function get_data_barang($id)
    {
        $builder = $this->db->table('tbl_barang');
        $builder->select('*');
        $builder->where('id', $id);
        $query = $builder->get();
        return $query->getRow() ?? [];
    }

    public function lap_data_anggota()
    {
        $builder = $this->db->table('tbl_anggota');
        $builder->select('*');
        $builder->where('aktif', 'Y');
        $builder->orderBy('id', 'ASC');
        $query = $builder->get();
        if ($query->getNumRows() > 0) {
            return $query->getResult();
        } else {
            return false;
        }
    }

    public function get_data_pinjam_id($id)
    {
        $builder = $this->db->table('v_hitung_pinjaman');
        $builder->select('*');
        $builder->where('anggota_id', $id);
        $query = $builder->get();
        if ($query->getNumRows() > 0) {
            return $query->getRow();
        } else {
            return false;
        }
    }

    public function get_data_pinjam($id)
    {
        $builder = $this->db->table('v_hitung_pinjaman');
        $builder->select('*');
        $builder->where('id', $id);
        $query = $builder->get();
        if ($query->getNumRows() > 0) {
            return $query->getRow();
        } else {
            return false;
        }
    }

    public function get_data_pengajuan($id)
    {
        $sql_tampil = "SELECT 
            a.id AS id, a.anggota_id AS anggota_id, a.tgl_input AS tgl_input, a.jenis AS jenis, a.nominal AS nominal, a.lama_ags AS lama_ags, a.keterangan AS keterangan, a.status AS status, a.alasan AS alasan, a.tgl_update AS tgl_update, a.tgl_cair AS tgl_cair,
            b.identitas AS identitas, b.nama AS nama, b.departement AS departement
            FROM tbl_pengajuan AS a
            LEFT JOIN tbl_anggota AS b ON b.id = a.anggota_id
            WHERE a.id = " . (int)$id;
        $query = $this->db->query($sql_tampil);
        if ($query->getNumRows() > 0) {
            return $query->getRow();
        } else {
            return false;
        }
    }

    public function get_simulasi_pinjaman($pinjam_id)
    {
        $row = $this->get_data_pinjam($pinjam_id);
        $bungaModel = new \App\Models\BungaModel();
        if ($row) {
            $out = [];
            $conf_bunga = $bungaModel->get_key_val();
            $denda_hari = sprintf('%02d', $conf_bunga['denda_hari']);
            $biaya_admin = $conf_bunga['biaya_adm'];
            for ($i = 1; $i <= $row->lama_angsuran; $i++) {
                $odat = [];
                $odat['angsuran_pokok'] = $row->pokok_angsuran * 1;
                $odat['tgl_pinjam'] = substr($row->tgl_pinjam, 0, 10);
                $odat['biaya_adm'] = $row->biaya_adm;
                $odat['bunga_pinjaman'] = $row->bunga_pinjaman;
                $odat['jumlah_ags'] = $row->ags_per_bulan;
                $tgl_tempo_var = substr($row->tgl_pinjam, 0, 7) . '-01';
                $tgl_tempo = date("Y-m-d", strtotime($tgl_tempo_var . " +".$i." month"));
                $tgl_tempo = substr($tgl_tempo, 0, 7) . '-' . $denda_hari;
                $odat['tgl_tempo'] = $tgl_tempo;
                $out[] = $odat;
            }
            return $out;
        } else {
            return false;
        }
    }

    public function get_data_transaksi_ajax($offset, $limit, $q = '', $sort = 'id', $order = 'desc')
    {
        $sql = "SELECT v_hitung_pinjaman.* FROM v_hitung_pinjaman ";
        $where = " WHERE dk = 'K' ";
        if (is_array($q)) {
            if (isset($q['kode_transaksi']) && $q['kode_transaksi'] != '') {
                $kode = $q['kode_transaksi'];
                $kode = str_replace('PJ', '', $kode);
                $kode = str_replace('AG', '', $kode);
                $kode = (int)$kode;
                $where .= " AND (id LIKE '%" . $this->db->escapeLikeString($kode) . "%' OR anggota_id LIKE '%" . $this->db->escapeLikeString($kode) . "%') ";
            } else {
                if (isset($q['cari_nama']) && $q['cari_nama'] != '') {
                    $where .= " AND tbl_anggota.nama LIKE '%" . $this->db->escapeLikeString($q['cari_nama']) . "%' ";
                    $sql .= " LEFT JOIN tbl_anggota ON (v_hitung_pinjaman.anggota_id = tbl_anggota.id) ";
                }
                if (isset($q['cari_status']) && $q['cari_status'] != '') {
                    $where .= " AND lunas LIKE '%" . $this->db->escapeLikeString($q['cari_status']) . "%' ";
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

    public function lap_data_pinjaman()
    {
        $request = \Config\Services::request();
        $kode_transaksi = $request->getVar('kode_transaksi') ?? '';
        $cari_status = $request->getVar('cari_status') ?? '';
        $tgl_dari = $request->getVar('tgl_dari') ?? '';
        $tgl_sampai = $request->getVar('tgl_sampai') ?? '';

        $sql = " SELECT * FROM v_hitung_pinjaman WHERE dk = 'K' ";
        if ($kode_transaksi != '') {
            $kode = str_replace('PJ', '', $kode_transaksi);
            $kode = str_replace('AG', '', $kode);
            $kode = (int)$kode;
            $sql .= " AND (id LIKE '%" . $this->db->escapeLikeString($kode) . "%' OR anggota_id LIKE '%" . $this->db->escapeLikeString($kode) . "%') ";
        } else {
            if ($cari_status != '') {
                $sql .= " AND lunas LIKE '%" . $this->db->escapeLikeString($cari_status) . "%' ";
            }
            if ($tgl_dari != '' && $tgl_sampai != '') {
                $sql .= " AND DATE(tgl_pinjam) >= " . $this->db->escape($tgl_dari);
                $sql .= " AND DATE(tgl_pinjam) <= " . $this->db->escape($tgl_sampai);
            }
        }
        $sql .= " ORDER BY tgl_pinjam ASC ";
        $query = $this->db->query($sql);
        if ($query->getNumRows() > 0) {
            return $query->getResult();
        } else {
            return false;
        }
    }

    public function create()
    {
        $request = \Config\Services::request();
        $jumlah = str_replace(',', '', $request->getPost('jumlah') ?? '0');
        if ($jumlah <= 0) {
            return false;
        }

        $this->db->transStart();

        $barang_id = $request->getPost('barang_id');
        $this->db->table('tbl_barang')
            ->where('id', $barang_id)
            ->where('type <>', 'uang')
            ->set('jml_brg', 'jml_brg - 1', false)
            ->update();

        $data = [
            'tgl_pinjam'    => $request->getPost('tgl_pinjam'),
            'anggota_id'    => $request->getPost('anggota_id'),
            'barang_id'     => $barang_id,
            'lama_angsuran' => $request->getPost('lama_angsuran'),
            'jumlah'        => $jumlah,
            'bunga'         => $request->getPost('bunga'),
            'biaya_adm'     => str_replace(',', '', $request->getPost('biaya_adm') ?? '0'),
            'dk'            => 'K',
            'jns_trans'     => '7',
            'kas_id'        => $request->getPost('kas_id'),
            'keterangan'    => $request->getPost('ket'),
            'user_name'     => session()->get('u_name')
        ];
        
        $this->db->table('tbl_pinjaman_h')->insert($data);

        $this->db->transComplete();
        return $this->db->transStatus();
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
            'tgl_pinjam'    => $request->getPost('tgl_pinjam'),
            'lama_angsuran' => $request->getPost('lama_angsuran'),
            'jumlah'        => $jumlah,
            'bunga'         => $request->getPost('bunga'),
            'biaya_adm'     => str_replace(',', '', $request->getPost('biaya_adm') ?? '0'),
            'kas_id'        => $request->getPost('kas_id'),
            'update_data'   => $tanggal_u,
            'keterangan'    => $request->getPost('ket'),
            'user_name'     => session()->get('u_name')
        ];

        return $this->db->table('tbl_pinjaman_h')->where('id', $id)->update($data);
    }

    public function delete_transaksi($id)
    {
        $this->db->transStart();

        $row = $this->db->table('tbl_pinjaman_h')
            ->select('barang_id')
            ->where('id', $id)
            ->get()
            ->getRow();

        if ($row) {
            $barang_id = $row->barang_id;
            $this->db->table('tbl_barang')
                ->where('id', $barang_id)
                ->set('jml_brg', 'jml_brg + 1', false)
                ->update();
        }

        $this->db->table('tbl_pinjaman_h')->where('id', $id)->delete();

        $this->db->transComplete();
        return $this->db->transStatus();
    }
}
