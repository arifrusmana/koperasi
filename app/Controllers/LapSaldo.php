<?php

namespace App\Controllers;

use App\Models\GeneralModel;
use App\Models\LaporanModel;
use App\Libraries\Pdf;

class LapSaldo extends BaseController {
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
        $this->data['judul_sub'] = 'Saldo Kas';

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

        $per_page = 10;
        $total_rows = $this->laporanModel->get_jml_data_kas();
        
        $pager = \Config\Services::pager();
        $page = $this->request->getVar('page') ? intval($this->request->getVar('page')) : 1;
        $offset = ($page - 1) * $per_page;

        $this->data["data_jns_kas"] = $this->laporanModel->get_data_jenis_kas(); // all data kas
        $this->data["halaman"] = $pager->makeLinks($page, $per_page, $total_rows, 'default_full');
        $this->data["offset"] = $offset;

        $periode = $this->request->getVar('periode') ?? '';
        $this->data["saldo_sblm"] = $this->laporanModel->get_saldo_sblm_saldo($periode);
        
        $this->data['isi'] = view('lap_saldo_list_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function cetak() {
        $nama_kas = $this->laporanModel->get_data_jenis_kas();
        if(empty($nama_kas)) {
            return "Data Kosong";
        }

        $periode_req = $this->request->getVar('periode') ?? '';
        $saldo_sblm = $this->laporanModel->get_saldo_sblm_saldo($periode_req);

        $txt_periode_arr = explode('-', $periode_req);
        if(is_array($txt_periode_arr) && count($txt_periode_arr) == 2) {
            $periode = jin_nama_bulan($txt_periode_arr[1]) . ' ' . $txt_periode_arr[0];
        } else {
            $periode = jin_nama_bulan(date('m')) . ' ' . date('Y');
        }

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
        ' . $pdf->nsi_box('<span class="txt_judul">Laporan Saldo Kas Periode '.$periode.'</span>', '100%', '1', '1', '0', 'center') . '';
        
        $html .= '
        <table width="100%" cellspacing="0" cellpadding="3" border="1">
            <tr class="header_kolom">
                <th style="width:5%;" > No. </th>
                <th style="width:60%;">Nama Kas </th>
                <th style="width:35%;"> Saldo  </th>
            </tr>

            <tr>
                <td class="h_kanan" colspan="2"><strong> SALDO PERIODE SEBELUMNYA </strong></td>
                <td class="h_kanan"><strong> '.number_format(nsi_round($saldo_sblm)).'</strong></td>
            </tr>';

            $no = 1;
            $saldo_total = 0; 
            foreach ($nama_kas as $jenis) {
                $nilai_debet = $this->laporanModel->get_jml_debet_saldo($jenis->id, $periode_req);
                $nilai_kredit = $this->laporanModel->get_jml_kredit_saldo($jenis->id, $periode_req);

                $debet_row = $nilai_debet ? ($nilai_debet->jml_total ?? 0) : 0; 
                $kredit_row = $nilai_kredit ? ($nilai_kredit->jml_total ?? 0) : 0;
                $saldo_row = $debet_row - $kredit_row; 

                $saldo_total += $saldo_row;

                $html.='
                <tr>
                    <td class="h_tengah">'.$no++.'</td>
                    <td>'.$jenis->nama.'</td>
                    <td class="h_kanan">'. number_format(nsi_round($saldo_row)).'</td>
                </tr>';
            }

            $html .= '
            <tr class="header_kolom">
                <td colspan="2" class="h_kanan"><strong>Jumlah </strong></td>
                <td class="h_kanan"><strong>'.number_format(nsi_round($saldo_total)).'</strong></td>
            </tr>
            <tr class="header_kolom">
                <td colspan="2" class="h_kanan"><strong>Total Saldo </strong></td>
                <td class="h_kanan"><strong>'.number_format(nsi_round($saldo_total + $saldo_sblm)).'</strong></td>
            </tr>';
            $html .= '</table>';
            
            $pdf->nsi_html($html);
            $pdf->Output('lap_saldo'.date('Ymd_His') . '.pdf', 'I');
            exit();
        } 
}
