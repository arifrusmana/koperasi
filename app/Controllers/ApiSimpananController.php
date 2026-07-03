<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use App\Models\SimpananModel;
use App\Models\PenarikanModel;

class ApiSimpananController extends ResourceController
{
    protected $format = 'json';

    private function injectJSONtoPost()
    {
        $json = $this->request->getJSON(true) ?? [];
        $_POST = array_merge($_POST, $json);
    }

    // ============================================
    // SETOR TUNAI SIMPANAN
    // ============================================
    public function getSetor()
    {
        $model = new SimpananModel();
        $data = $model->lap_data_simpanan();
        
        return $this->respond([
            'status' => 'success',
            'message' => 'Berhasil mengambil data setor tunai (simpanan)',
            'total' => $data ? count($data) : 0,
            'data' => $data ?: []
        ]);
    }

    public function createSetor()
    {
        $this->injectJSONtoPost();
        $model = new SimpananModel();
        
        if ($model->create()) {
            return $this->respondCreated(['status' => 'success', 'message' => 'Data setor tunai berhasil disimpan']);
        } else {
            return $this->fail('Gagal menyimpan data setor tunai. Pastikan field mandatory (tgl_transaksi, anggota_id, jenis_id, jumlah, kas_id) terisi dan jumlah > 0.');
        }
    }

    // ============================================
    // PENARIKAN TUNAI SIMPANAN
    // ============================================
    public function getTarik()
    {
        $model = new PenarikanModel();
        $data = $model->lap_data_penarikan();
        
        return $this->respond([
            'status' => 'success',
            'message' => 'Berhasil mengambil data penarikan tunai',
            'total' => $data ? count($data) : 0,
            'data' => $data ?: []
        ]);
    }

    public function createTarik()
    {
        $this->injectJSONtoPost();
        $model = new PenarikanModel();
        
        if ($model->create()) {
            return $this->respondCreated(['status' => 'success', 'message' => 'Data penarikan tunai berhasil disimpan']);
        } else {
            return $this->fail('Gagal menyimpan data penarikan tunai. Pastikan field mandatory terisi dan jumlah > 0.');
        }
    }
}
