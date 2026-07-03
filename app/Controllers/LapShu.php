<?php

namespace App\Controllers;

use App\Models\GeneralModel;
use App\Models\LaporanModel;

class LapShu extends BaseController {
    protected $generalModel;
    protected $laporanModel;

    public function __construct() {
        $this->generalModel = new GeneralModel();
        $this->laporanModel = new LaporanModel();
        helper(['fungsi_helper']);
    }

    public function index() {
        $this->data['judul_browser'] = 'Laporan';
        $this->data['judul_utama'] = 'Laporan';
        $this->data['judul_sub'] = 'Sisa Hasil Usaha';

        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/default/easyui.css';
        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/icon.css';
        $this->data['js_files'][] = base_url() . 'assets/easyui/jquery.easyui.min.js';

        #include tanggal
        $this->data['css_files'][] = base_url() . 'assets/extra/bootstrap_date_time/css/bootstrap-datetimepicker.min.css';
        $this->data['js_files'][] = base_url() . 'assets/extra/bootstrap_date_time/js/bootstrap-datetimepicker.min.js';
        $this->data['js_files'][] = base_url() . 'assets/extra/bootstrap_date_time/js/locales/bootstrap-datetimepicker.id.js';

        #include seach
        $this->data['css_files'][] = base_url() . 'assets/theme_admin/css/daterangepicker/daterangepicker-bs3.css';
        $this->data['js_files'][] = base_url() . 'assets/theme_admin/js/plugins/daterangepicker/daterangepicker.js';

        $tgl_dari = $this->request->getVar('tgl_dari') ?? '';
        $tgl_samp = $this->request->getVar('tgl_samp') ?? $this->request->getVar('tgl_sampai') ?? '';

        $this->data['jml_pinjaman'] = $this->laporanModel->get_jml_pinjaman_kas($tgl_dari, $tgl_samp);
        $this->data['jml_tagihan'] = $this->laporanModel->get_jml_tagihan_kas($tgl_dari, $tgl_samp);
        $this->data['jml_angsuran'] = $this->laporanModel->get_jml_angsuran_kas($tgl_dari, $tgl_samp);
        $this->data['jml_denda'] = $this->laporanModel->get_jml_denda_kas($tgl_dari, $tgl_samp);

        $this->data['data_dapat'] = $this->laporanModel->get_data_akun_dapat();
        $this->data['data_biaya'] = $this->laporanModel->get_data_akun_biaya();

        // Pass class reference of laporanModel to view
        $this->data['laporanModel'] = $this->laporanModel;

        $this->data['isi'] = view('lap_shu_list_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }
}
