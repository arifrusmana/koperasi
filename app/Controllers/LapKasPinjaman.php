<?php

namespace App\Controllers;

use App\Models\GeneralModel;
use App\Models\LaporanModel;
use App\Libraries\Pdf;

class LapKasPinjaman extends BaseController {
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
        $this->data['judul_sub'] = 'Data Kas Pinjaman';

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
        $tgl_samp = $this->request->getVar('tgl_samp') ?? '';

        $this->data['jml_pinjaman'] = $this->laporanModel->get_jml_pinjaman_kas($tgl_dari, $tgl_samp);
        $this->data['jml_tagihan'] = $this->laporanModel->get_jml_tagihan_kas($tgl_dari, $tgl_samp);
        $this->data['jml_angsuran'] = $this->laporanModel->get_jml_angsuran_kas($tgl_dari, $tgl_samp);
        $this->data['jml_denda'] = $this->laporanModel->get_jml_denda_kas($tgl_dari, $tgl_samp);

        $this->data['peminjam_aktif'] = $this->laporanModel->get_peminjam_aktif($tgl_dari, $tgl_samp);
        $this->data['peminjam_lunas'] = $this->laporanModel->get_peminjam_lunas($tgl_dari, $tgl_samp);
        $this->data['peminjam_belum'] = $this->laporanModel->get_peminjam_belum($tgl_dari, $tgl_samp);
        
        $this->data['isi'] = view('lap_kas_pinjaman_list_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function cetak() {
        $tgl_dari = $this->request->getVar('tgl_dari') ?? date('Y') . '-01-01';
        $tgl_samp = $this->request->getVar('tgl_samp') ?? date('Y') . '-12-31';

        $jml_pinjaman = $this->laporanModel->get_jml_pinjaman_kas($tgl_dari, $tgl_samp);
        $jml_tagihan = $this->laporanModel->get_jml_tagihan_kas($tgl_dari, $tgl_samp);
        $jml_angsuran = $this->laporanModel->get_jml_angsuran_kas($tgl_dari, $tgl_samp);
        $jml_denda = $this->laporanModel->get_jml_denda_kas($tgl_dari, $tgl_samp);

        $tgl_dari_txt = jin_date_ina($tgl_dari, 'p');
        $tgl_samp_txt = jin_date_ina($tgl_samp, 'p');
        $tgl_periode_txt = $tgl_dari_txt . ' - ' . $tgl_samp_txt;

        $pdf = new Pdf('L', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->set_nsi_header(TRUE);
        $pdf->AddPage('L');
        
        $html = '<style>
            .h_tengah {text-align: center;}
            .h_kiri {text-align: left;}
            .h_kanan {text-align: right;}
            .txt_judul {font-size: 12pt; font-weight: bold; padding-bottom: 15px;}
            .header_kolom {background-color: #cccccc; text-align: center; font-weight: bold;}
            </style>
            ' . $pdf->nsi_box('<span class="txt_judul">Laporan Pinjaman Periode '.$tgl_periode_txt.'</span>', '100%', '1', '1', '0', 'center') . '';

        $p_tagihan = $jml_tagihan ? ($jml_tagihan->jml_total ?? 0) : 0;
        $p_denda = $jml_denda ? ($jml_denda->total_denda ?? 0) : 0;
        $p_angsuran = $jml_angsuran ? ($jml_angsuran->jml_total ?? 0) : 0;
        $p_pinjaman = $jml_pinjaman ? ($jml_pinjaman->jml_total ?? 0) : 0;

        $tot_tagihan = $p_tagihan + $p_denda;
        
        $html .= '
        <table width="100%" cellspacing="0" cellpadding="3" border="0">
            <tr class="header_kolom">
                <th style="width:10%; vertical-align: middle; text-align:center" > No. </th>
                <th style="width:50%; vertical-align: middle; text-align:center">Keterangan </th>
                <th style="width:40%; vertical-align: middle; text-align:center"> Jumlah  </th>
            </tr>
            <tr>
                <td class="h_tengah"> 1 </td>
                <td> Pokok Pinjaman</td>
                <td class="h_kanan">'.number_format(nsi_round($p_pinjaman)) .'</td>
            </tr>
            <tr>
                <td class="h_tengah"> 2 </td>
                <td> Tagihan Pinjaman</td>
                <td class="h_kanan">'.number_format(nsi_round($p_tagihan)).'</td>
            </tr>
            <tr>
                <td class="h_tengah"> 3 </td>
                <td> Tagihan Denda </td>
                <td class="h_kanan">'.number_format(nsi_round($p_denda)).'</td>
            </tr>
            <tr class="header_kolom">
                <td class="h_tengah">  </td>
                <td> Jumlah Tagihan + Denda </td>
                <td class="h_kanan">'.number_format(nsi_round($tot_tagihan)).'</td>
            </tr>
            <tr>
                <td class="h_tengah"> 4 </td>
                <td> Tagihan Sudah Dibayar </td>
                <td class="h_kanan">'.number_format(nsi_round($p_angsuran)).'</td>
            </tr>
            <tr style="background-color: #98FB98;">
                <td class="h_tengah"> 5 </td>
                <td> Sisa Tagihan </td>
                <td class="h_kanan">'.number_format(nsi_round($tot_tagihan - $p_angsuran)).'</td>
            </tr>
        </table>';

        $pdf->nsi_html($html);
        $pdf->Output('lap_pinjam'.date('Ymd_His') . '.pdf', 'I');
        exit();
    } 
}
