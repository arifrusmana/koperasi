<?php

namespace App\Models;

use CodeIgniter\Model;

class HomeModel extends Model
{
    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    public function getAnggotaAll(): int
    {
        return $this->db->table('tbl_anggota')->countAllResults();
    }

    public function getAnggotaAktif(): int
    {
        return $this->db->table('tbl_anggota')->where('aktif', 'Y')->countAllResults();
    }

    public function getAnggotaNon(): int
    {
        return $this->db->table('tbl_anggota')->where('aktif', 'N')->countAllResults();
    }

    public function getJmlSimpanan()
    {
        $thn = date('Y');
        $bln = date('m');
        return $this->db->table('tbl_trans_sp')
            ->select('SUM(jumlah) AS jml_total')
            ->where('dk', 'D')
            ->where("YEAR(tgl_transaksi) = '{$thn}' AND MONTH(tgl_transaksi) = '{$bln}'", null, false)
            ->get()->getRow();
    }

    public function getJmlPenarikan()
    {
        $thn = date('Y');
        $bln = date('m');
        return $this->db->table('tbl_trans_sp')
            ->select('SUM(jumlah) AS jml_total')
            ->where('dk', 'K')
            ->where("YEAR(tgl_transaksi) = '{$thn}' AND MONTH(tgl_transaksi) = '{$bln}'", null, false)
            ->get()->getRow();
    }

    public function getPeminjamAktif(): int
    {
        $tgl_dari = date('Y') . '-01-01';
        $tgl_samp = date('Y') . '-12-31';
        return $this->db->table('v_hitung_pinjaman')
            ->where('DATE(tgl_pinjam) >=', $tgl_dari)
            ->where('DATE(tgl_pinjam) <=', $tgl_samp)
            ->countAllResults();
    }

    public function getPeminjamLunas(): int
    {
        $tgl_dari = date('Y') . '-01-01';
        $tgl_samp = date('Y') . '-12-31';
        return $this->db->table('v_hitung_pinjaman')
            ->where('lunas', 'Lunas')
            ->where('DATE(tgl_pinjam) >=', $tgl_dari)
            ->where('DATE(tgl_pinjam) <=', $tgl_samp)
            ->countAllResults();
    }

    public function getPeminjamBelum(): int
    {
        $tgl_dari = date('Y') . '-01-01';
        $tgl_samp = date('Y') . '-12-31';
        return $this->db->table('v_hitung_pinjaman')
            ->where('lunas', 'Belum')
            ->where('DATE(tgl_pinjam) >=', $tgl_dari)
            ->where('DATE(tgl_pinjam) <=', $tgl_samp)
            ->countAllResults();
    }

    public function getJmlPinjaman()
    {
        $tgl_dari = date('Y') . '-01-01';
        $tgl_samp = date('Y') . '-12-31';
        return $this->db->table('v_hitung_pinjaman')
            ->select('SUM(tagihan) AS jml_total')
            ->where('DATE(tgl_pinjam) >=', $tgl_dari)
            ->where('DATE(tgl_pinjam) <=', $tgl_samp)
            ->get()->getRow();
    }

    public function getJmlAngsuran()
    {
        $tgl_dari = date('Y') . '-01-01';
        $tgl_samp = date('Y') . '-12-31';
        return $this->db->table('tbl_pinjaman_d')
            ->select('SUM(jumlah_bayar) AS jml_total')
            ->where('DATE(tgl_bayar) >=', $tgl_dari)
            ->where('DATE(tgl_bayar) <=', $tgl_samp)
            ->get()->getRow();
    }

    public function getJmlDenda()
    {
        $request = service('request');
        if ($request->getGet('tgl_dari') && $request->getGet('tgl_samp')) {
            $tgl_dari = $request->getGet('tgl_dari');
            $tgl_samp = $request->getGet('tgl_samp');
        } else {
            $tgl_dari = date('Y') . '-01-01';
            $tgl_samp = date('Y') . '-12-31';
        }
        return $this->db->table('tbl_pinjaman_d')
            ->select('SUM(denda_rp) AS total_denda')
            ->where('DATE(tgl_bayar) >=', $tgl_dari)
            ->where('DATE(tgl_bayar) <=', $tgl_samp)
            ->get()->getRow();
    }

    public function getPeminjamBlnIni(): int
    {
        $thn = date('Y');
        $bln = date('m');
        return $this->db->table('v_hitung_pinjaman')
            ->where('lunas', 'Belum')
            ->where("YEAR(tgl_pinjam) = '{$thn}' AND MONTH(tgl_pinjam) = '{$bln}'", null, false)
            ->countAllResults();
    }

    public function getJmlDebet()
    {
        $thn = date('Y');
        $bln = date('m');
        return $this->db->table('v_transaksi')
            ->select('SUM(debet) AS jml_total')
            ->where("YEAR(tgl) = '{$thn}' AND MONTH(tgl) = '{$bln}'", null, false)
            ->get()->getRow();
    }

    public function getJmlKredit()
    {
        $thn = date('Y');
        $bln = date('m');
        return $this->db->table('v_transaksi')
            ->select('SUM(kredit) AS jml_total')
            ->where("YEAR(tgl) = '{$thn}' AND MONTH(tgl) = '{$bln}'", null, false)
            ->get()->getRow();
    }

    public function getUserAktif(): int
    {
        return $this->db->table('tbl_user')->where('aktif', 'Y')->countAllResults();
    }

    public function getUserNon(): int
    {
        return $this->db->table('tbl_user')->where('aktif', 'N')->countAllResults();
    }
}
