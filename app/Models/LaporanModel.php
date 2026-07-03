<?php

namespace App\Models;

use CodeIgniter\Model;

class LaporanModel extends Model {
    protected $db;

    public function __construct() {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    // ==========================================
    // LAPORAN SIMPANAN
    // ==========================================
    public function get_data_jenis_simpan($limit, $start) {
        $query = $this->db->table('jns_simpan')
                          ->where('tampil', 'Y')
                          ->orderBy('id', 'ASC')
                          ->limit($limit, $start)
                          ->get();
        return $query->getNumRows() > 0 ? $query->getResult() : [];
    }

    public function get_jml_data_simpan() {
        return $this->db->table('jns_simpan')->where('tampil', 'Y')->countAllResults();
    }

    public function get_jml_simpanan($jenis, $tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        return $this->db->table('tbl_trans_sp')
                        ->selectSum('jumlah', 'jml_total')
                        ->where('dk', 'D')
                        ->where('jenis_id', $jenis)
                        ->where('DATE(tgl_transaksi) >=', $tgl_dari)
                        ->where('DATE(tgl_transaksi) <=', $tgl_sampai)
                        ->get()
                        ->getRow();
    }

    public function get_jml_penarikan($jenis, $tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        return $this->db->table('tbl_trans_sp')
                        ->selectSum('jumlah', 'jml_total')
                        ->where('dk', 'K')
                        ->where('jenis_id', $jenis)
                        ->where('DATE(tgl_transaksi) >=', $tgl_dari)
                        ->where('DATE(tgl_transaksi) <=', $tgl_sampai)
                        ->get()
                        ->getRow();
    }

    public function lap_jenis_simpan() {
        $query = $this->db->table('jns_simpan')->where('tampil', 'Y')->get();
        return $query->getNumRows() > 0 ? $query->getResult() : [];
    }

    // ==========================================
    // LAPORAN KAS PINJAMAN
    // ==========================================
    public function get_jml_pinjaman_kas($tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        return $this->db->table('v_hitung_pinjaman')
                        ->selectSum('jumlah', 'jml_total')
                        ->where('DATE(tgl_pinjam) >=', $tgl_dari)
                        ->where('DATE(tgl_pinjam) <=', $tgl_sampai)
                        ->get()
                        ->getRow();
    }

    public function get_jml_tagihan_kas($tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        return $this->db->table('v_hitung_pinjaman')
                        ->selectSum('tagihan', 'jml_total')
                        ->where('DATE(tgl_pinjam) >=', $tgl_dari)
                        ->where('DATE(tgl_pinjam) <=', $tgl_sampai)
                        ->get()
                        ->getRow();
    }

    public function get_jml_angsuran_kas($tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        return $this->db->table('tbl_pinjaman_d')
                        ->selectSum('jumlah_bayar', 'jml_total')
                        ->join('tbl_pinjaman_h', 'tbl_pinjaman_h.id = tbl_pinjaman_d.pinjam_id', 'left')
                        ->where('DATE(tbl_pinjaman_h.tgl_pinjam) >=', $tgl_dari)
                        ->where('DATE(tbl_pinjaman_h.tgl_pinjam) <=', $tgl_sampai)
                        ->get()
                        ->getRow();
    }

    public function get_jml_denda_kas($tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        return $this->db->table('tbl_pinjaman_d')
                        ->selectSum('denda_rp', 'total_denda')
                        ->join('tbl_pinjaman_h', 'tbl_pinjaman_h.id = tbl_pinjaman_d.pinjam_id', 'left')
                        ->where('DATE(tbl_pinjaman_h.tgl_pinjam) >=', $tgl_dari)
                        ->where('DATE(tbl_pinjaman_h.tgl_pinjam) <=', $tgl_sampai)
                        ->get()
                        ->getRow();
    }

    public function get_peminjam_aktif($tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        return $this->db->table('v_hitung_pinjaman')
                        ->where('DATE(tgl_pinjam) >=', $tgl_dari)
                        ->where('DATE(tgl_pinjam) <=', $tgl_sampai)
                        ->countAllResults();
    }

    public function get_peminjam_lunas($tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        return $this->db->table('v_hitung_pinjaman')
                        ->where('lunas', 'Lunas')
                        ->where('DATE(tgl_pinjam) >=', $tgl_dari)
                        ->where('DATE(tgl_pinjam) <=', $tgl_sampai)
                        ->countAllResults();
    }

    public function get_peminjam_belum($tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        return $this->db->table('v_hitung_pinjaman')
                        ->where('lunas', 'Belum')
                        ->where('DATE(tgl_pinjam) >=', $tgl_dari)
                        ->where('DATE(tgl_pinjam) <=', $tgl_sampai)
                        ->countAllResults();
    }

    // ==========================================
    // LAPORAN TEMPO & MACET
    // ==========================================
    public function get_data_tempo($limit, $start, $periode = '', $is_macet = false) {
        if ($periode != '') {
            $tgl_arr = explode('-', $periode);
            $thn = $tgl_arr[0];
            $bln = $tgl_arr[1];
        } else {
            $thn = date('Y');            
            $bln = date('m');            
        }

        $operator = $is_macet ? '<' : '=';

        $query = $this->db->table('v_hitung_pinjaman')
                          ->select('v_hitung_pinjaman.id AS id, v_hitung_pinjaman.tempo AS tempo, v_hitung_pinjaman.tgl_pinjam AS tgl_pinjam, v_hitung_pinjaman.tagihan AS tagihan, v_hitung_pinjaman.lama_angsuran AS lama_angsuran, tbl_anggota.identitas AS identitas, tbl_anggota.nama AS nama, SUM(tbl_pinjaman_d.jumlah_bayar) AS jum_bayar, SUM(tbl_pinjaman_d.denda_rp) AS jum_denda')
                          ->join('tbl_anggota', 'tbl_anggota.id = v_hitung_pinjaman.anggota_id', 'left')
                          ->join('tbl_pinjaman_d', 'tbl_pinjaman_d.pinjam_id = v_hitung_pinjaman.id', 'left')
                          ->where('v_hitung_pinjaman.lunas', 'Belum')
                          ->where("YEAR(v_hitung_pinjaman.tempo) = '{$thn}' AND MONTH(v_hitung_pinjaman.tempo) {$operator} '{$bln}'")
                          ->groupBy('v_hitung_pinjaman.id')
                          ->orderBy('v_hitung_pinjaman.tempo', 'ASC')
                          ->limit($limit, $start)
                          ->get();
        return $query->getNumRows() > 0 ? $query->getResult() : [];
    }

    public function get_jml_data_tempo() {
        return $this->db->table('v_hitung_pinjaman')->where('lunas', 'Belum')->countAllResults();
    }

    public function lap_data_tempo($periode = '', $is_macet = false) {
        if ($periode != '') {
            $tgl_arr = explode('-', $periode);
            $thn = $tgl_arr[0];
            $bln = $tgl_arr[1];
        } else {
            $thn = date('Y');            
            $bln = date('m');            
        }

        $operator = $is_macet ? '<' : '=';

        $query = $this->db->table('v_hitung_pinjaman')
                          ->where('lunas', 'Belum')
                          ->where("YEAR(tempo) = '{$thn}' AND MONTH(tempo) {$operator} '{$bln}'")
                          ->get();
        return $query->getNumRows() > 0 ? $query->getResult() : [];
    }

    // ==========================================
    // LAPORAN TRANSAKSI KAS
    // ==========================================
    public function get_data_trans_kas($limit, $start, $tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        $query = $this->db->table('v_transaksi')
                          ->where('DATE(tgl) >=', $tgl_dari)
                          ->where('DATE(tgl) <=', $tgl_sampai)
                          ->orderBy('tgl', 'ASC')
                          ->limit($limit, $start)
                          ->get();
        return $query->getNumRows() > 0 ? $query->getResult() : [];
    }

    public function get_jml_data_kas($tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        return $this->db->table('v_transaksi')
                        ->where('DATE(tgl) >=', $tgl_dari)
                        ->where('DATE(tgl) <=', $tgl_sampai)
                        ->countAllResults();
    }

    public function get_saldo_sblm($tgl_dari = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';

        $row_sblm = $this->db->table('v_transaksi')
                             ->selectSum('debet', 'jum_debet')
                             ->selectSum('kredit', 'jum_kredit')
                             ->where('DATE(tgl) <', $tgl_dari)
                             ->get()
                             ->getRow();
        return $row_sblm ? (($row_sblm->jum_debet ?? 0) - ($row_sblm->jum_kredit ?? 0)) : 0;
    }

    public function get_saldo_awal($start, $tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        $query = $this->db->table('v_transaksi')
                          ->select('debet, kredit')
                          ->where('DATE(tgl) >=', $tgl_dari)
                          ->where('DATE(tgl) <=', $tgl_sampai)
                          ->orderBy('tgl', 'ASC')
                          ->limit($start, 0)
                          ->get();
        $saldo = 0;
        if ($query->getNumRows() > 0) {
            foreach ($query->getResult() as $row) {
                $saldo += ($row->debet - $row->kredit);
            }
        }
        return $saldo;
    }

    public function get_nama_kas_id($id) {
        $row = $this->db->table('nama_kas_tbl')->where('id', $id)->get()->getRow();
        return $row ?: (object) ['nama' => ''];
    }

    public function get_nama_akun_id($id) {
        $row = $this->db->table('jns_akun')->where('id', $id)->get()->getRow();
        return $row ?: (object) ['nama' => ''];
    }

    public function lap_trans_kas($tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        $query = $this->db->table('v_transaksi')
                          ->where('DATE(tgl) >=', $tgl_dari)
                          ->where('DATE(tgl) <=', $tgl_sampai)
                          ->orderBy('tgl', 'ASC')
                          ->get();
        return $query->getNumRows() > 0 ? $query->getResult() : [];
    }

    // ==========================================
    // LAPORAN BUKU BESAR
    // ==========================================
    public function get_data_buku_besar($limit, $start, $akun_id, $tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        $query = $this->db->table('v_transaksi')
                          ->where('transaksi', $akun_id)
                          ->where('DATE(tgl) >=', $tgl_dari)
                          ->where('DATE(tgl) <=', $tgl_sampai)
                          ->orderBy('tgl', 'ASC')
                          ->limit($limit, $start)
                          ->get();
        return $query->getNumRows() > 0 ? $query->getResult() : [];
    }

    public function get_jml_data_buku_besar($akun_id, $tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        return $this->db->table('v_transaksi')
                        ->where('transaksi', $akun_id)
                        ->where('DATE(tgl) >=', $tgl_dari)
                        ->where('DATE(tgl) <=', $tgl_sampai)
                        ->countAllResults();
    }

    public function get_saldo_sblm_buku_besar($akun_id, $tgl_dari = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';

        $row_sblm = $this->db->table('v_transaksi')
                             ->selectSum('debet', 'jum_debet')
                             ->selectSum('kredit', 'jum_kredit')
                             ->where('transaksi', $akun_id)
                             ->where('DATE(tgl) <', $tgl_dari)
                             ->get()
                             ->getRow();
        return $row_sblm ? (($row_sblm->jum_debet ?? 0) - ($row_sblm->jum_kredit ?? 0)) : 0;
    }

    public function get_saldo_awal_buku_besar($akun_id, $start, $tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        $query = $this->db->table('v_transaksi')
                          ->select('debet, kredit')
                          ->where('transaksi', $akun_id)
                          ->where('DATE(tgl) >=', $tgl_dari)
                          ->where('DATE(tgl) <=', $tgl_sampai)
                          ->orderBy('tgl', 'ASC')
                          ->limit($start, 0)
                          ->get();
        $saldo = 0;
        if ($query->getNumRows() > 0) {
            foreach ($query->getResult() as $row) {
                $saldo += ($row->debet - $row->kredit);
            }
        }
        return $saldo;
    }

    public function lap_buku_besar($akun_id, $tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        $query = $this->db->table('v_transaksi')
                          ->where('transaksi', $akun_id)
                          ->where('DATE(tgl) >=', $tgl_dari)
                          ->where('DATE(tgl) <=', $tgl_sampai)
                          ->orderBy('tgl', 'ASC')
                          ->get();
        return $query->getNumRows() > 0 ? $query->getResult() : [];
    }

    // ==========================================
    // GENERAL UTILS
    // ==========================================
    public function get_jenis_akun() {
        return $this->db->table('jns_akun')->orderBy('id', 'ASC')->get()->getResult() ?? [];
    }

    // ==========================================
    // LAPORAN NERACA SALDO
    // ==========================================
    public function get_data_jenis_kas() {
        $query = $this->db->table('nama_kas_tbl')
                          ->where('aktif', 'Y')
                          ->orderBy('id', 'ASC')
                          ->get();
        return $query->getNumRows() > 0 ? $query->getResult() : [];
    }

    public function get_jml_debet_neraca($jenis, $tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        return $this->db->table('v_transaksi')
                        ->selectSum('debet', 'jml_total')
                        ->where('untuk_kas', $jenis)
                        ->where('DATE(tgl) >=', $tgl_dari)
                        ->where('DATE(tgl) <=', $tgl_sampai)
                        ->get()
                        ->getRow();
    }

    public function get_jml_kredit_neraca($jenis, $tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        return $this->db->table('v_transaksi')
                        ->selectSum('kredit', 'jml_total')
                        ->where('dari_kas', $jenis)
                        ->where('DATE(tgl) >=', $tgl_dari)
                        ->where('DATE(tgl) <=', $tgl_sampai)
                        ->get()
                        ->getRow();
    }

    public function get_data_akun_neraca() {
        $sql = "SELECT * FROM jns_akun WHERE aktif = 'Y' ORDER BY LPAD(kd_aktiva, 1, 0) ASC, LPAD(kd_aktiva, 5, 1) ASC";
        $query = $this->db->query($sql);
        return $query->getNumRows() > 0 ? $query->getResult() : [];
    }

    public function get_jml_akun_neraca($akun_id, $tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        return $this->db->table('v_transaksi')
                        ->selectSum('debet', 'jum_debet')
                        ->selectSum('kredit', 'jum_kredit')
                        ->where('transaksi', $akun_id)
                        ->where('DATE(tgl) >=', $tgl_dari)
                        ->where('DATE(tgl) <=', $tgl_sampai)
                        ->get()
                        ->getRow();
    }

    // ==========================================
    // LAPORAN SALDO KAS
    // ==========================================
    public function get_jml_debet_saldo($jenis, $periode = '') {
        if ($periode != '') {
            $tgl_arr = explode('-', $periode);
            $thn = $tgl_arr[0];
            $bln = $tgl_arr[1];
        } else {
            $thn = date('Y');            
            $bln = date('m');            
        }

        return $this->db->table('v_transaksi')
                        ->selectSum('debet', 'jml_total')
                        ->where('untuk_kas', $jenis)
                        ->where("YEAR(tgl) = '{$thn}' AND MONTH(tgl) = '{$bln}'")
                        ->get()
                        ->getRow();
    }

    public function get_jml_kredit_saldo($jenis, $periode = '') {
        if ($periode != '') {
            $tgl_arr = explode('-', $periode);
            $thn = $tgl_arr[0];
            $bln = $tgl_arr[1];
        } else {
            $thn = date('Y');            
            $bln = date('m');            
        }

        return $this->db->table('v_transaksi')
                        ->selectSum('kredit', 'jml_total')
                        ->where('dari_kas', $jenis)
                        ->where("YEAR(tgl) = '{$thn}' AND MONTH(tgl) = '{$bln}'")
                        ->get()
                        ->getRow();
    }

    public function get_saldo_sblm_saldo($periode = '') {
        if ($periode != '') {
            $tgl_arr = explode('-', $periode);
            $thn = $tgl_arr[0];
            $bln = $tgl_arr[1];
        } else {
            $thn = date('Y');            
            $bln = date('m');            
        }

        $row_sblm = $this->db->table('v_transaksi')
                             ->selectSum('debet', 'jum_debet')
                             ->selectSum('kredit', 'jum_kredit')
                             ->where("YEAR(tgl) = '{$thn}' AND MONTH(tgl) < '{$bln}'")
                             ->get()
                             ->getRow();
        return $row_sblm ? (($row_sblm->jum_debet ?? 0) - ($row_sblm->jum_kredit ?? 0)) : 0;
    }

    // ==========================================
    // LAPORAN LABA RUGI / SHU / SHU ANGGOTA & GRAFIK METRIC HELPER METHODS
    // ==========================================

    public function get_jml_biaya_adm($tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        return $this->db->table('v_hitung_pinjaman')
                        ->select('SUM(biaya_adm * lama_angsuran) AS jml_total')
                        ->where('DATE(tgl_pinjam) >=', $tgl_dari)
                        ->where('DATE(tgl_pinjam) <=', $tgl_sampai)
                        ->get()
                        ->getRow();
    }

    public function get_jml_bunga($tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        return $this->db->table('v_hitung_pinjaman')
                        ->select('SUM(bunga_pinjaman * lama_angsuran) AS jml_total')
                        ->where('DATE(tgl_pinjam) >=', $tgl_dari)
                        ->where('DATE(tgl_pinjam) <=', $tgl_sampai)
                        ->get()
                        ->getRow();
    }

    public function get_data_akun_dapat() {
        return $this->db->table('jns_akun')
                        ->where('aktif', 'Y')
                        ->where('laba_rugi', 'PENDAPATAN')
                        ->where('CHAR_LENGTH(kd_aktiva) >', 1)
                        ->orderBy("LPAD(kd_aktiva, 1, '0') ASC, LPAD(kd_aktiva, 5, '1') ASC")
                        ->get()
                        ->getResult() ?? [];
    }

    public function get_data_akun_biaya() {
        return $this->db->table('jns_akun')
                        ->where('aktif', 'Y')
                        ->where('laba_rugi', 'BIAYA')
                        ->where('CHAR_LENGTH(kd_aktiva) >', 1)
                        ->orderBy("LPAD(kd_aktiva, 1, '0') ASC, LPAD(kd_aktiva, 5, '1') ASC")
                        ->get()
                        ->getResult() ?? [];
    }

    public function jml_simpanan_shu($tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        return $this->db->table('tbl_trans_sp')
                        ->selectSum('jumlah', 'total')
                        ->where('dk', 'D')
                        ->whereIn('jenis_id', [40, 41])
                        ->where('DATE(tgl_transaksi) >=', $tgl_dari)
                        ->where('DATE(tgl_transaksi) <=', $tgl_sampai)
                        ->get()
                        ->getRow();
    }

    public function jml_penarikan_shu($tgl_dari = '', $tgl_sampai = '') {
        if ($tgl_dari == '') $tgl_dari = date('Y') . '-01-01';
        if ($tgl_sampai == '') $tgl_sampai = date('Y') . '-12-31';

        return $this->db->table('tbl_trans_sp')
                        ->selectSum('jumlah', 'total')
                        ->where('dk', 'K')
                        ->whereIn('jenis_id', [40, 41])
                        ->where('DATE(tgl_transaksi) >=', $tgl_dari)
                        ->where('DATE(tgl_transaksi) <=', $tgl_sampai)
                        ->get()
                        ->getRow();
    }

    public function get_jml_simpanan_anggota($jenis, $anggota_id) {
        return $this->db->table('tbl_trans_sp')
                        ->selectSum('jumlah', 'jml_total')
                        ->where('anggota_id', $anggota_id)
                        ->where('dk', 'D')
                        ->where('jenis_id', $jenis)
                        ->get()
                        ->getRow();
    }

    public function get_jenis_simpan_shu() {
        return $this->db->table('jns_simpan')
                        ->where('tampil', 'Y')
                        ->whereIn('id', [40, 41])
                        ->get()
                        ->getResult() ?? [];
    }

    public function get_jml_penarikan_anggota($jenis, $anggota_id) {
        return $this->db->table('tbl_trans_sp')
                        ->selectSum('jumlah', 'jml_total')
                        ->where('anggota_id', $anggota_id)
                        ->where('dk', 'K')
                        ->where('jenis_id', $jenis)
                        ->get()
                        ->getRow();
    }

    public function lap_data_anggota_shu($anggota_id = '') {
        $builder = $this->db->table('tbl_anggota')->where('aktif', 'Y');
        if ($anggota_id != '') {
            $clean_id = str_replace('AG', '', $anggota_id);
            $builder->groupStart()
                    ->like('id', $clean_id)
                    ->orLike('nama', $clean_id)
                    ->groupEnd();
        }
        return $builder->get()->getResult() ?? [];
    }

    public function get_data_pinjam_shu($anggota_id) {
        return $this->db->table('v_hitung_pinjaman')
                        ->where('anggota_id', $anggota_id)
                        ->where('lunas', 'Lunas')
                        ->get()
                        ->getRow();
    }

    public function get_jml_bayar_shu($pinjam_id) {
        return $this->db->table('tbl_pinjaman_d')
                        ->selectSum('jumlah_bayar', 'total')
                        ->where('pinjam_id', $pinjam_id)
                        ->get()
                        ->getRow();
    }

    public function get_jml_denda_shu($pinjam_id) {
        return $this->db->table('tbl_pinjaman_d')
                        ->selectSum('denda_rp', 'total_denda')
                        ->where('pinjam_id', $pinjam_id)
                        ->get()
                        ->getRow();
    }

    public function get_nama_kas() {
        return $this->get_data_jenis_kas();
    }

    public function get_transaksi_kas($kas_id, $periode = '') {
        $request = \Config\Services::request();
        if ($periode == '') {
            $periode = $request->getVar('periode') ?? '';
        }
        if ($periode != '') {
            $tgl_arr = explode('-', $periode);
            $thn = $tgl_arr[0];
            $bln = $tgl_arr[1];
        } else {
            $thn = date('Y');
            $bln = date('m');
        }
        return $this->db->table('v_transaksi')
                        ->where("YEAR(tgl) = '{$thn}' AND MONTH(tgl) = '{$bln}'")
                        ->groupStart()
                            ->where('dari_kas', $kas_id)
                            ->orWhere('untuk_kas', $kas_id)
                        ->groupEnd()
                        ->orderBy('tgl', 'ASC')
                        ->get()
                        ->getResult() ?? [];
    }

    // ==========================================
    // LEGACY COMPATIBILITY ALIAS METHODS FOR VIEW TEMPLATES
    // ==========================================

    public function jml_simpanan($tgl_dari = '', $tgl_sampai = '') {
        return $this->jml_simpanan_shu($tgl_dari, $tgl_sampai);
    }

    public function jml_penarikan($tgl_dari = '', $tgl_sampai = '') {
        return $this->jml_penarikan_shu($tgl_dari, $tgl_sampai);
    }

    public function get_key_val() {
        $bungaModel = new BungaModel();
        return $bungaModel->getKeyVal();
    }

    public function get_jml_akun($akun, $tgl_dari = '', $tgl_sampai = '') {
        return $this->get_jml_akun_neraca($akun, $tgl_dari, $tgl_sampai);
    }

    public function get_jml_debet($jenis, $periode = '') {
        return $this->get_jml_debet_saldo($jenis, $periode);
    }

    public function get_jml_kredit($jenis, $periode = '') {
        return $this->get_jml_kredit_saldo($jenis, $periode);
    }
}


