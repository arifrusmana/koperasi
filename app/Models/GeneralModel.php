<?php

namespace App\Models;

use CodeIgniter\Model;

class GeneralModel extends Model
{
    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    public function getDataAnggotaAjax(string $q = ''): array
    {
        $sql = "SELECT * FROM tbl_anggota WHERE aktif='Y' ";
        if ($q != '') {
            $sql .= " AND (identitas LIKE '%{$q}%' OR nama LIKE '%{$q}%') ";
        }
        $result['count'] = $this->db->query($sql)->getNumRows();
        $sql .= " ORDER BY identitas ASC LIMIT 50 ";
        $result['data'] = $this->db->query($sql)->getResult();
        return $result;
    }

    public function getDataAnggota($id)
    {
        $row = $this->db->table('tbl_anggota')->where('id', $id)->get()->getRow();
        return $row ?: false;
    }

    public function getAnggota()
    {
        $row = $this->db->table('tbl_anggota')->get()->getRow();
        return $row ?: false;
    }

    public function getJmlAnggota($id): int
    {
        return $this->db->table('tbl_anggota')->where('aktif', 'Y')->countAllResults();
    }

    public function getJnsSimpanan($id)
    {
        $row = $this->db->table('jns_simpan')->where('id', $id)->get()->getRow();
        return $row ?: false;
    }

    public function getIdSimpanan(): array
    {
        $query = $this->db->table('jns_simpan')->where('tampil', 'Y')->orderBy('id', 'ASC')->get();
        return $query->getNumRows() > 0 ? $query->getResult() : [];
    }

    public function getTotalPinjaman()
    {
        return $this->db->table('v_hitung_pinjaman')->select('SUM(tagihan) AS total')->get()->getRow();
    }

    public function getJmlBayar($id)
    {
        return $this->db->table('tbl_pinjaman_d')->select('SUM(jumlah_bayar) AS total')->where('pinjam_id', $id)->get()->getRow();
    }

    public function getTotalDibayar()
    {
        return $this->db->table('tbl_pinjaman_d')->select('SUM(jumlah_bayar) AS total')->get()->getRow();
    }

    public function getJmlDenda($id)
    {
        return $this->db->table('tbl_pinjaman_d')->select('SUM(denda_rp) AS total_denda')->where('pinjam_id', $id)->get()->getRow();
    }

    public function getTotalDenda()
    {
        return $this->db->table('tbl_pinjaman_d')->select('SUM(denda_rp) AS total_denda')->get()->getRow();
    }

    public function getRecordBayar($id): int
    {
        return $this->db->table('tbl_pinjaman_d')->where('pinjam_id', $id)->where('ket_bayar', 'Angsuran')->countAllResults();
    }

    public function getDataPinjam($id)
    {
        $row = $this->db->table('v_hitung_pinjaman')->where('id', $id)->get()->getRow();
        return $row ?: false;
    }

    public function dataPinjaman()
    {
        $query = $this->db->table('v_hitung_pinjaman')->orderBy('id', 'ASC')->get();
        return $query->getNumRows() > 0 ? $query->getResult() : false;
    }

    public function getDataPembayaran($id)
    {
        $query = $this->db->table('tbl_pinjaman_d')->where('pinjam_id', $id)->orderBy('id', 'ASC')->get();
        return $query->getNumRows() > 0 ? $query->getResult() : false;
    }

    public function getDataPembayaranById($id)
    {
        $row = $this->db->table('tbl_pinjaman_d')->where('id', $id)->get()->getRow();
        return $row ?: false;
    }

    public function getSemuaDendaByPinjaman($master_id)
    {
        $pinjam = $this->getDataPinjam($master_id);
        $ags    = $this->db->table('tbl_pinjaman_d')
            ->select('MAX(angsuran_ke) AS angsuran_ke')
            ->where('pinjam_id', $master_id)
            ->get()->getRow();

        $ags_ke       = $ags->angsuran_ke ?? 0;
        $sisa_ags_det = $pinjam->lama_angsuran - $ags_ke;

        $denda_semua = 0;
        $tgl_pinjam  = substr($pinjam->tgl_pinjam, 0, 7) . '-01';
        $tgl_tempo   = date('Y-m-d', strtotime("+{$ags_ke} months", strtotime($tgl_pinjam)));
        $tgl_bayar   = date('Y-m-d');

        $bungaModel     = new BungaModel();
        $data_bunga_arr = $bungaModel->getKeyVal();
        $denda_hari     = $data_bunga_arr['denda_hari'] ?? 15;

        $tgl_tempo2     = str_replace('-', '', $tgl_tempo);
        $tgl_bayar2     = str_replace('-', '', $tgl_bayar);
        $tgl_toleransi  = $tgl_bayar2 - ($tgl_tempo2 - 1);

        if ($tgl_toleransi > $denda_hari) {
            $denda_semua = (($data_bunga_arr['denda'] ?? 0) * $sisa_ags_det);
        }
        return $denda_semua;
    }

    public function __call(string $name, array $params)
    {
        // Convert snake_case to camelCase
        $camelName = lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $name))));
        if (method_exists($this, $camelName)) {
            return $this->{$camelName}(...$params);
        }
        
        $studlyName = ucfirst($camelName);
        if (method_exists($this, $studlyName)) {
            return $this->{$studlyName}(...$params);
        }

        return parent::__call($name, $params);
    }
}
