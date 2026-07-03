<?php

namespace App\Controllers;

use App\Models\GeneralModel;
use App\Models\PinjamanModel;

class Pengajuan extends BaseController {
    protected $generalModel;
    protected $pinjamanModel;

    public function __construct() {
        $this->generalModel = new GeneralModel();
        $this->pinjamanModel = new PinjamanModel();
        helper(['fungsi_helper']);
    }

    public function index() {
        $this->data['judul_browser'] = 'Pengajuan Pinjaman';
        $this->data['judul_utama'] = 'Pengajuan';
        $this->data['judul_sub'] = 'Pinjaman';

        //table
        $this->data['css_files'][] = base_url() . 'assets/extra/bootstrap-table/bootstrap-table.min.css';
        $this->data['js_files2'][] = base_url() . 'assets/extra/bootstrap-table/bootstrap-table.min.js';
        $this->data['js_files2'][] = base_url() . 'assets/extra/bootstrap-table/extensions/filter-control/bootstrap-table-filter-control.min.js';
        $this->data['js_files2'][] = base_url() . 'assets/extra/bootstrap-table/bootstrap-table-id-ID.js';

        //modal
        $this->data['css_files'][] = base_url() . 'assets/extra/bootstrap-modal/css/bootstrap-modal-bs3patch.css';
        $this->data['css_files'][] = base_url() . 'assets/extra/bootstrap-modal/css/bootstrap-modal.css';
        $this->data['js_files'][] = base_url() . 'assets/extra/bootstrap-modal/js/bootstrap-modalmanager.js';
        $this->data['js_files'][] = base_url() . 'assets/extra/bootstrap-modal/js/bootstrap-modal.js';
        $this->data['js_files'][] = base_url() . 'assets/extra/bootstrap-modal/js/nsi_modal_default.js';

        // datepicker
        $this->data['css_files'][] = base_url() . 'assets/theme_admin/css/datepicker/datepicker3.css';
        $this->data['js_files'][] = base_url() . 'assets/theme_admin/js/plugins/datepicker/bootstrap-datepicker.js';
        $this->data['js_files'][] = base_url() . 'assets/theme_admin/js/plugins/datepicker/locales/bootstrap-datepicker.id.js';

        //daterange
        $this->data['css_files'][] = base_url() . 'assets/theme_admin/css/daterangepicker/daterangepicker-bs3.css';
        $this->data['js_files'][] = base_url() . 'assets/theme_admin/js/plugins/daterangepicker/daterangepicker.js';

        //select2
        $this->data['css_files'][] = base_url() . 'assets/extra/select2/select2.css';
        $this->data['js_files'][] = base_url() . 'assets/extra/select2/select2.min.js';

        //editable
        $this->data['css_files'][] = base_url() . 'assets/extra/bootstrap3-editable/css/bootstrap-editable.css';
        $this->data['js_files'][] = base_url() . 'assets/extra/bootstrap3-editable/js/bootstrap-editable.min.js';    

        $this->data['jenis_ags'] = $this->pinjamanModel->get_data_angsuran();

        $this->data['isi'] = view('pengajuan_list_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function ajax_pengajuan() {
        $out = $this->pinjamanModel->get_pengajuan();
        return $this->response->setJSON($out);
    }

    public function aksi() {
        if($this->pinjamanModel->pengajuan_aksi()) {
            return $this->response->setBody('OK');
        } else {
            return $this->response->setBody('Gagal');
        }
    }

    public function edit() {
        $res = $this->pinjamanModel->pengajuan_edit();
        return $this->response->setBody($res);
    }
}
