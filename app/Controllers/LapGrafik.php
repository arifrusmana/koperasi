<?php

namespace App\Controllers;

use App\Models\GeneralModel;
use App\Models\LaporanModel;
use App\Libraries\Pdf;

class LapGrafik extends BaseController {
    protected $generalModel;
    protected $laporanModel;

    public function __construct() {
        $this->generalModel = new GeneralModel();
        $this->laporanModel = new LaporanModel();
        helper(['fungsi_helper']);
    }

    public function index() {
        $this->data['judul_browser'] = 'Grafik';
        $this->data['judul_utama'] = 'Grafik';
        $this->data['judul_sub'] = 'Grafik Perkembangan';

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
        $this->data['js_files'][] = base_url() . 'assets/theme_admin/js/plugins/sparkline/jquery.sparkline.min.js';
        $this->data['js_files'][] = base_url() . 'assets/theme_admin/js/plugins/jqueryKnob/jquery.knob.js';
        $this->data['js_files'][] = base_url() . 'assets/theme_admin/js/jquery.min.js';
        $this->data['js_files'][] = base_url() . 'assets/theme_admin/js/bootstrap.min.js';
        $this->data['js_files'][] = base_url() . 'assets/theme_admin/js/AdminLTE/app.js';

        // Add model reference to views
        $this->data['laporanModel'] = $this->laporanModel;

        $this->data['isi'] = view('lap_grafik_list_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function cetak() {
        $simpanan = $this->laporanModel->lap_jenis_simpan();

        $pdf = new Pdf('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->set_nsi_header(TRUE);
        $pdf->AddPage('P');
        
        $html = '
        <style>
            .h_tengah {text-align: center;}
            .h_kiri {text-align: left;}
            .h_kanan {text-align: right;}
            .txt_judul {font-size: 12pt; font-weight: bold; padding-bottom: 15px;}
            .header_kolom {background-color: #cccccc; text-align: center; font-weight: bold;}
        </style>
        ' . $pdf->nsi_box('<span class="txt_judul">Laporan Saldo Kas Simpanan</span>', '100%', '1', '1', '0', 'center') . '
        <table width="100%" cellspacing="0" cellpadding="3" border="1">
            <tr class="header_kolom">
                <th style="width:5%;"> No. </th>
                <th style="width:35%;"> Jenis Akun </th>
                <th style="width:20%;"> Simpanan  </th>
                <th style="width:20%;"> Penarikan  </th>
                <th style="width:20%;"> Jumlah  </th>
            </tr>';

        $no = 1;
        $simpanan_total = 0; 
        $penarikan_total = 0; 
        $simpanan_row_total = 0; 
        
        foreach ($simpanan as $jenis) {
            $nilai_s = $this->laporanModel->get_jml_simpanan($jenis->id);
            $nilai_p = $this->laporanModel->get_jml_penarikan($jenis->id);
            
            $simpanan_row = $nilai_s ? ($nilai_s->jml_total ?? 0) : 0; 
            $penarikan_row = $nilai_p ? ($nilai_p->jml_total ?? 0) : 0;
            $sub_total = $simpanan_row - $penarikan_row; 

            $simpanan_total += $simpanan_row;
            $penarikan_total += $penarikan_row;
            $simpanan_row_total += $sub_total;

            $html .= '
            <tr>
                <td class="h_tengah">' . $no++ . '</td>
                <td>' . $jenis->jns_simpan . '</td>
                <td class="h_kanan">' . number_format($simpanan_row) . '</td>
                <td class="h_kanan">' . number_format($penarikan_row) . '</td>
                <td class="h_kanan">' . number_format($sub_total) . '</td>
            </tr>';
        }

        $html .= '
            <tr class="header_kolom">
                <td colspan="2" class="h_tengah"><strong>Jumlah Total</strong></td>
                <td class="h_kanan"><strong>' . number_format($simpanan_total) . '</strong></td>
                <td class="h_kanan"><strong>' . number_format($penarikan_total) . '</strong></td>
                <td class="h_kanan"><strong>' . number_format($simpanan_row_total) . '</strong></td>
            </tr>
        </table>';
        
        $pdf->nsi_html($html);
        $this->response->setHeader('Content-Type', 'application/pdf');
        $pdf->Output('lap_grafik_' . date('Ymd_His') . '.pdf', 'I');
        exit();
    } 
}
