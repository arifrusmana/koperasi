<?php

namespace App\Controllers;

use App\Models\HomeModel;

class Home extends BaseController
{
    protected $homeModel;

    public function __construct()
    {
        $this->homeModel = new HomeModel();
    }

    public function index()
    {
        $this->data['judul_browser'] = 'Beranda';
        $this->data['judul_utama']   = 'Beranda';
        $this->data['judul_sub']     = 'Menu Utama';

        $this->data['anggota_all']   = $this->homeModel->getAnggotaAll();
        $this->data['anggota_aktif'] = $this->homeModel->getAnggotaAktif();
        $this->data['anggota_non']   = $this->homeModel->getAnggotaNon();

        $this->data['jml_simpanan']  = $this->homeModel->getJmlSimpanan();
        $this->data['jml_penarikan'] = $this->homeModel->getJmlPenarikan();

        $this->data['jml_pinjaman']  = $this->homeModel->getJmlPinjaman();
        $this->data['jml_angsuran']  = $this->homeModel->getJmlAngsuran();
        $this->data['jml_denda']     = $this->homeModel->getJmlDenda();
        $this->data['peminjam']      = $this->homeModel->getPeminjamBlnIni();

        $this->data['peminjam_aktif'] = $this->homeModel->getPeminjamAktif();
        $this->data['peminjam_lunas'] = $this->homeModel->getPeminjamLunas();
        $this->data['peminjam_belum'] = $this->homeModel->getPeminjamBelum();

        $this->data['kas_debet']  = $this->homeModel->getJmlDebet();
        $this->data['kas_kredit'] = $this->homeModel->getJmlKredit();

        $this->data['user_aktif'] = $this->homeModel->getUserAktif();
        $this->data['user_non']   = $this->homeModel->getUserNon();

        $this->data['isi'] = view('home_list_v', $this->data);

        return view('themes/layout_utama_v', $this->data);
    }

    public function noAkses()
    {
        $this->data['judul_browser'] = 'Tidak Ada Akses';
        $this->data['judul_utama']   = 'Tidak Ada Akses';
        $this->data['judul_sub']     = '';
        $this->data['isi']           = '<div class="alert alert-danger">Anda tidak memiliki Akses.</div>';

        return view('themes/layout_utama_v', $this->data);
    }
}
