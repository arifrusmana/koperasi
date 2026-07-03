<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;

class ApiLaporanController extends ResourceController
{
    protected $format = 'json';
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    public function getAnggota()
    {
        $data = $this->db->table('tbl_anggota')->get()->getResultArray();
        return $this->respond(['status' => 'success', 'total' => count($data), 'data' => $data]);
    }

    public function getKasAnggota()
    {
        $data = $this->db->table('tbl_trans_sp')->get()->getResultArray();
        return $this->respond(['status' => 'success', 'total' => count($data), 'data' => $data]);
    }

    public function getJatuhTempo()
    {
        $data = $this->db->table('v_hitung_pinjaman')
                         ->where('tempo <', date('Y-m-d'))
                         ->where('lunas', 'Belum')
                         ->get()->getResultArray();
        return $this->respond(['status' => 'success', 'total' => count($data), 'data' => $data]);
    }

    public function getKreditMacet()
    {
        $data = $this->db->table('v_hitung_pinjaman')
                         ->where('lunas', 'Belum')
                         ->get()->getResultArray();
        return $this->respond(['status' => 'success', 'total' => count($data), 'data' => $data]);
    }

    public function getTransaksiKas()
    {
        $data = $this->db->table('tbl_trans_kas')->get()->getResultArray();
        return $this->respond(['status' => 'success', 'total' => count($data), 'data' => $data]);
    }

    public function getBukuBesar()
    {
        // Untuk buku besar, mengambil semua transaksi kas yang digrouping atau sorting
        $data = $this->db->table('tbl_trans_kas')
                         ->orderBy('jns_trans', 'ASC')
                         ->orderBy('tgl_catat', 'ASC')
                         ->get()->getResultArray();
        return $this->respond(['status' => 'success', 'total' => count($data), 'data' => $data]);
    }

    public function getNeracaSaldo()
    {
        // Neraca saldo rekap kas
        $data = $this->db->table('nama_kas_tbl')->get()->getResultArray();
        return $this->respond(['status' => 'success', 'total' => count($data), 'data' => $data]);
    }

    public function getKasSimpanan()
    {
        $data = $this->db->table('tbl_trans_sp')->get()->getResultArray();
        return $this->respond(['status' => 'success', 'total' => count($data), 'data' => $data]);
    }

    public function getKasPinjaman()
    {
        $data = $this->db->table('tbl_pinjaman_h')->get()->getResultArray();
        return $this->respond(['status' => 'success', 'total' => count($data), 'data' => $data]);
    }

    public function getSaldoKas()
    {
        $data = $this->db->table('nama_kas_tbl')->get()->getResultArray();
        return $this->respond(['status' => 'success', 'total' => count($data), 'data' => $data]);
    }

    public function getLabaRugi()
    {
        // Rekap pemasukan dan pengeluaran
        $pemasukan = $this->db->table('tbl_trans_kas')->selectSum('jumlah')->where('dk', 'D')->get()->getRow()->jumlah;
        $pengeluaran = $this->db->table('tbl_trans_kas')->selectSum('jumlah')->where('dk', 'K')->get()->getRow()->jumlah;
        
        $data = [
            'total_pemasukan' => $pemasukan,
            'total_pengeluaran' => $pengeluaran,
            'laba_rugi' => $pemasukan - $pengeluaran
        ];
        
        return $this->respond(['status' => 'success', 'data' => $data]);
    }

    public function getShu()
    {
        // Simulasi SHU
        $data = $this->db->table('tbl_anggota')->select('id, nama, identitas')->get()->getResultArray();
        return $this->respond(['status' => 'success', 'total' => count($data), 'message' => 'Data simulasi SHU per anggota', 'data' => $data]);
    }
}
