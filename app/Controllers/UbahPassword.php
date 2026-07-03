<?php

namespace App\Controllers;

use App\Models\ProfilModel;

class UbahPassword extends BaseController
{
    protected $profilModel;

    public function __construct()
    {
        $this->profilModel = new ProfilModel();
    }

    public function index()
    {
        $this->data['judul_browser'] = 'Ubah Password';
        $this->data['judul_utama'] = 'Profil';
        $this->data['judul_sub'] = 'Ubah Password';

        $out = [];
        $out['tersimpan'] = '';
        
        if ($this->request->getPost('submit')) {
            if ($this->profilModel->validasi()) {
                if ($this->request->getPost('password_baru') == $this->request->getPost('ulangi_password_baru')) {
                    if ($this->profilModel->simpan()) {
                        $out['tersimpan'] = 'Y';
                    } else {
                        $out['tersimpan'] = 'N';
                    }
                } else {
                    $out['pesan'] = 'Password Tidak Sama, Silahkan Ulangi';
                }
            }
        }
        
        $this->data['isi'] = view('form_ubah_password_v', $out);
        return view('themes/layout_utama_v', $this->data);
    }
}
