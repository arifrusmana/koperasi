<?php

namespace App\Controllers;

use App\Models\SettingModel;

class Profil extends BaseController
{
    protected $settingModel;

    public function __construct()
    {
        $this->settingModel = new SettingModel();
    }

    public function index()
    {
        $this->data['judul_browser'] = 'Data';
        $this->data['judul_utama'] = 'Data';
        $this->data['judul_sub'] = 'Profil';

        $out = [];
        $out['tersimpan'] = '';
        
        if ($this->request->getPost('submit')) {
            if ($this->settingModel->simpan()) {
                $out['tersimpan'] = 'Y';
            } else {
                $out['tersimpan'] = 'N';
            }
        }
        
        $opsi_val_arr = $this->settingModel->get_key_val();
        if ($opsi_val_arr) {
            foreach ($opsi_val_arr as $key => $value) {
                $out[$key] = $value;
            }
        }

        $this->data['isi'] = view('form_setting_v', $out);
        return view('themes/layout_utama_v', $this->data);
    }

    public function simpan()
    {
        if ($this->settingModel->simpan()) {
            session()->setFlashdata('message', 'Profil berhasil disimpan.');
        } else {
            session()->setFlashdata('error', 'Gagal menyimpan profil.');
        }
        return redirect()->to(site_url('profil'));
    }
}
