<?php

namespace App\Controllers;

use App\Models\BungaModel;

class SukuBunga extends BaseController
{
    protected $bungaModel;

    public function __construct()
    {
        $this->bungaModel = new BungaModel();
    }

    public function index()
    {
        $this->data['judul_browser'] = 'Setting';
        $this->data['judul_utama'] = 'Setting';
        $this->data['judul_sub'] = 'Biaya dan Administrasi';

        $out = [];
        $out['tersimpan'] = '';
        
        if ($this->request->getPost('submit')) {
            if ($this->bungaModel->simpan()) {
                $out['tersimpan'] = 'Y';
            } else {
                $out['tersimpan'] = 'N';
            }
        }
        
        $opsi_val_arr = $this->bungaModel->getKeyVal();
        if ($opsi_val_arr) {
            foreach ($opsi_val_arr as $key => $value) {
                $out[$key] = $value;
            }
        }

        $this->data['isi'] = view('form_bunga_v', $out);
        return view('themes/layout_utama_v', $this->data);
    }

    public function simpan()
    {
        if ($this->bungaModel->simpan()) {
            session()->setFlashdata('message', 'Suku bunga berhasil disimpan.');
        } else {
            session()->setFlashdata('error', 'Gagal menyimpan suku bunga.');
        }
        return redirect()->to(site_url('suku_bunga'));
    }
}
