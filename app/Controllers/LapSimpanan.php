<?php

namespace App\Controllers;

use App\Models\GeneralModel;
use App\Models\LaporanModel;
use App\Libraries\Pdf;

class LapSimpanan extends BaseController {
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
        $this->data['judul_sub'] = 'Data Simpanan';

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
        $total_rows = $this->laporanModel->get_jml_data_simpan();
        
        $pager = \Config\Services::pager();
        $page = $this->request->getVar('page') ? intval($this->request->getVar('page')) : 1;
        $offset = ($page - 1) * $per_page;

        $this->data["data_jns_simpanan"] = $this->laporanModel->get_data_jenis_simpan($per_page, $offset) ?: [];
        $this->data["halaman"] = $pager->makeLinks($page, $per_page, $total_rows, 'default_full');
        $this->data["offset"] = $offset;
        
        $this->data['isi'] = view('lap_simpanan_list_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function cetak() {
        $simpanan = $this->laporanModel->lap_jenis_simpan();
        if(empty($simpanan)) {
            return "DATA KOSONG";
        }

        $tgl_dari = $this->request->getVar('tgl_dari') ?? date('Y') . '-01-01';
        $tgl_samp = $this->request->getVar('tgl_samp') ?? date('Y') . '-12-31';
        
        $tgl_dari_txt = jin_date_ina($tgl_dari, 'p');
        $tgl_samp_txt = jin_date_ina($tgl_samp, 'p');
        $tgl_periode_txt = $tgl_dari_txt . ' - ' . $tgl_samp_txt;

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
        ' . $pdf->nsi_box('<span class="txt_judul">Laporan Saldo Kas Simpanan Periode '.$tgl_periode_txt.' </span>', '100%', '1', '1', '0', 'center') . '';
        
        $html.='<table width="100%" cellspacing="0" cellpadding="3" border="1">
        <tr class="header_kolom">
            <th style="width:5%;"> No. </th>
            <th style="width:35%;"> Jenis Akun </th>
            <th style="width:20%;"> Simpanan  </th>
            <th style="width:20%;"> Penarikan  </th>
            <th style="width:20%;"> Jumlah  </th>
        </tr>';

        $no = 1;
        $simpanan_row_total = 0; 
        $simpanan_total = 0; 
        $penarikan_total = 0; 
        foreach ($simpanan as $jenis) {
            $nilai_s = $this->laporanModel->get_jml_simpanan($jenis->id, $tgl_dari, $tgl_samp);
            $nilai_p = $this->laporanModel->get_jml_penarikan($jenis->id, $tgl_dari, $tgl_samp);

            $simpanan_row = $nilai_s ? ($nilai_s->jml_total ?? 0) : 0; 
            $penarikan_row = $nilai_p ? ($nilai_p->jml_total ?? 0) : 0;
            $sub_total = $simpanan_row - $penarikan_row; 

            $simpanan_total += $simpanan_row;
            $penarikan_total += $penarikan_row;
            $simpanan_row_total += $sub_total;

            $html .= '
            <tr>
                <td class="h_tengah">'.$no++.'</td>
                <td>'.$jenis->jns_simpan.'</td>
                <td class="h_kanan">'. number_format($simpanan_row).'</td>
                <td class="h_kanan">'. number_format($penarikan_row).'</td>
                <td class="h_kanan">'. number_format($sub_total).'</td>
            </tr>';
        }
        
        $html .= '
        <tr class="header_kolom">
            <td colspan="2" class="h_tengah"><strong>Jumlah Total</strong></td>
            <td class="h_kanan"><strong>'.number_format($simpanan_total).'</strong></td>
            <td class="h_kanan"><strong>'.number_format($penarikan_total).'</strong></td>
            <td class="h_kanan"><strong>'.number_format($simpanan_row_total).'</strong></td>
        </tr>';
        $html .= '</table>';
        
        $pdf->nsi_html($html);
        $pdf->Output('lap_simpan'.date('Ymd_His') . '.pdf', 'I');
        exit();
    }
}
