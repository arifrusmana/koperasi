<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;

class ApiPinjamanController extends ResourceController
{
    protected $format = 'json';
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    private function injectJSONtoPost()
    {
        $json = $this->request->getJSON(true) ?? [];
        $_POST = array_merge($_POST, $json);
        return $json;
    }

    // ============================================
    // PENGAJUAN PINJAMAN
    // ============================================
    public function getPengajuan()
    {
        $builder = $this->db->table('tbl_pengajuan');
        $data = $builder->get()->getResultArray();
        
        return $this->respond([
            'status' => 'success',
            'message' => 'Berhasil mengambil data pengajuan pinjaman',
            'total' => count($data),
            'data' => $data
        ]);
    }

    public function createPengajuan()
    {
        $json = $this->injectJSONtoPost();
        
        // Trick: MemberModel uses session()->get('u_name') as anggota_id
        $old_user = session()->get('u_name');
        session()->set('u_name', $json['anggota_id'] ?? 1);
        
        $model = new \App\Models\MemberModel();
        $result = $model->pengajuan_simpan();
        
        // Restore session
        session()->set('u_name', $old_user);
        
        if ($result) {
            return $this->respondCreated(['status' => 'success', 'message' => 'Pengajuan pinjaman berhasil dibuat']);
        } else {
            return $this->fail('Gagal membuat pengajuan pinjaman.');
        }
    }

    // ============================================
    // DATA PINJAMAN (ACC PENGAJUAN)
    // ============================================
    public function getData()
    {
        $builder = $this->db->table('tbl_pinjaman_h');
        $data = $builder->get()->getResultArray();
        
        return $this->respond([
            'status' => 'success',
            'message' => 'Berhasil mengambil data pinjaman',
            'total' => count($data),
            'data' => $data
        ]);
    }

    public function createData()
    {
        $this->injectJSONtoPost();
        $model = new \App\Models\PinjamanModel();
        
        if ($model->create()) {
            return $this->respondCreated(['status' => 'success', 'message' => 'Data pinjaman berhasil disimpan']);
        } else {
            return $this->fail('Gagal menyimpan data pinjaman.');
        }
    }

    // ============================================
    // ANGSURAN PINJAMAN
    // ============================================
    public function getAngsuran()
    {
        $builder = $this->db->table('tbl_pinjaman_d');
        $data = $builder->get()->getResultArray();
        
        return $this->respond([
            'status' => 'success',
            'message' => 'Berhasil mengambil data angsuran',
            'total' => count($data),
            'data' => $data
        ]);
    }

    public function createAngsuran()
    {
        $this->injectJSONtoPost();
        $model = new \App\Models\AngsuranModel();
        
        if ($model->create()) {
            return $this->respondCreated(['status' => 'success', 'message' => 'Data pembayaran angsuran berhasil disimpan']);
        } else {
            return $this->fail('Gagal menyimpan data angsuran.');
        }
    }

    // ============================================
    // PELUNASAN PINJAMAN
    // ============================================
    public function getLunas()
    {
        $builder = $this->db->table('v_hitung_pinjaman');
        $builder->where('lunas', 'Lunas');
        $data = $builder->get()->getResultArray();
        
        return $this->respond([
            'status' => 'success',
            'message' => 'Berhasil mengambil data pinjaman lunas',
            'total' => count($data),
            'data' => $data
        ]);
    }

    public function createLunas()
    {
        $this->injectJSONtoPost();
        $model = new \App\Models\PelunasanModel();
        
        if ($model->create()) {
            return $this->respondCreated(['status' => 'success', 'message' => 'Pelunasan pinjaman berhasil diproses']);
        } else {
            return $this->fail('Gagal memproses pelunasan pinjaman.');
        }
    }
}
