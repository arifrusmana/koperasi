<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use App\Models\PemasukanModel;
use App\Models\PengeluaranModel;
use App\Models\TransferModel;

class ApiKasController extends ResourceController
{
    protected $format = 'json';

    // Helper untuk inject JSON ke $_POST agar method Model bawaan (getPost) bisa membaca datanya
    private function injectJSONtoPost()
    {
        $json = $this->request->getJSON(true) ?? [];
        $_POST = array_merge($_POST, $json);
    }

    // ============================================
    // PEMASUKAN KAS
    // ============================================
    public function getPemasukan()
    {
        $model = new PemasukanModel();
        $data = $model->lap_data_pemasukan();
        
        return $this->respond([
            'status' => 'success',
            'message' => 'Berhasil mengambil data pemasukan kas',
            'total' => $data ? count($data) : 0,
            'data' => $data ?: []
        ]);
    }

    public function createPemasukan()
    {
        $this->injectJSONtoPost();
        $model = new PemasukanModel();
        
        if ($model->create()) {
            return $this->respondCreated(['status' => 'success', 'message' => 'Data pemasukan berhasil disimpan']);
        } else {
            return $this->fail('Gagal menyimpan data pemasukan. Pastikan field mandatory (tgl_transaksi, jumlah, kas_id, akun_id) terisi dan jumlah > 0.');
        }
    }

    // ============================================
    // PENGELUARAN KAS
    // ============================================
    public function getPengeluaran()
    {
        $model = new PengeluaranModel();
        $data = $model->lap_data_pengeluaran();
        
        return $this->respond([
            'status' => 'success',
            'message' => 'Berhasil mengambil data pengeluaran kas',
            'total' => $data ? count($data) : 0,
            'data' => $data ?: []
        ]);
    }

    public function createPengeluaran()
    {
        $this->injectJSONtoPost();
        $model = new PengeluaranModel();
        
        if ($model->create()) {
            return $this->respondCreated(['status' => 'success', 'message' => 'Data pengeluaran berhasil disimpan']);
        } else {
            return $this->fail('Gagal menyimpan data pengeluaran. Pastikan field mandatory terisi dan jumlah > 0.');
        }
    }

    // ============================================
    // TRANSFER KAS
    // ============================================
    public function getTransfer()
    {
        $model = new TransferModel();
        $data = $model->lap_data_transfer();
        
        return $this->respond([
            'status' => 'success',
            'message' => 'Berhasil mengambil data transfer kas',
            'total' => $data ? count($data) : 0,
            'data' => $data ?: []
        ]);
    }

    public function createTransfer()
    {
        $this->injectJSONtoPost();
        $model = new TransferModel();
        
        if ($model->create()) {
            return $this->respondCreated(['status' => 'success', 'message' => 'Data transfer berhasil disimpan']);
        } else {
            return $this->fail('Gagal menyimpan data transfer. Pastikan field mandatory (dari_kas_id, untuk_kas_id) terisi dan jumlah > 0.');
        }
    }
}
