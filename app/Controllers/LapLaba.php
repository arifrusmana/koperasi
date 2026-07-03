<?php

namespace App\Controllers;

use App\Models\GeneralModel;
use App\Models\LaporanModel;
use App\Libraries\Pdf;

class LapLaba extends BaseController {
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
        $this->data['judul_sub'] = 'Laba Rugi';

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
        $this->data['jml_biaya_adm'] = $this->laporanModel->get_jml_biaya_adm($tgl_dari, $tgl_samp);
        $this->data['jml_bunga'] = $this->laporanModel->get_jml_bunga($tgl_dari, $tgl_samp);
        $this->data['jml_tagihan'] = $this->laporanModel->get_jml_tagihan_kas($tgl_dari, $tgl_samp);
        $this->data['jml_angsuran'] = $this->laporanModel->get_jml_angsuran_kas($tgl_dari, $tgl_samp);
        $this->data['jml_denda'] = $this->laporanModel->get_jml_denda_kas($tgl_dari, $tgl_samp);

        $this->data['data_dapat'] = $this->laporanModel->get_data_akun_dapat();
        $this->data['data_biaya'] = $this->laporanModel->get_data_akun_biaya();

        // Pass class reference of laporanModel to view so it can query values dynamically for each COA
        $this->data['laporanModel'] = $this->laporanModel;

        $this->data['isi'] = view('lap_laba_list_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function cetak() {
        $tgl_dari = $this->request->getVar('tgl_dari') ?? '';
        $tgl_samp = $this->request->getVar('tgl_samp') ?? $this->request->getVar('tgl_sampai') ?? '';

        if ($tgl_dari == '') {
            $tgl_dari = date('Y') . '-01-01';
        }
        if ($tgl_samp == '') {
            $tgl_samp = date('Y') . '-12-31';
        }

        $jml_pinjaman = $this->laporanModel->get_jml_pinjaman_kas($tgl_dari, $tgl_samp);
        $jml_biaya_adm = $this->laporanModel->get_jml_biaya_adm($tgl_dari, $tgl_samp);
        $jml_bunga = $this->laporanModel->get_jml_bunga($tgl_dari, $tgl_samp);
        $jml_tagihan = $this->laporanModel->get_jml_tagihan_kas($tgl_dari, $tgl_samp);
        $jml_angsuran = $this->laporanModel->get_jml_angsuran_kas($tgl_dari, $tgl_samp);
        $jml_denda = $this->laporanModel->get_jml_denda_kas($tgl_dari, $tgl_samp);
        
        $data_dapat = $this->laporanModel->get_data_akun_dapat();
        $data_biaya = $this->laporanModel->get_data_akun_biaya();

        $tgl_dari_txt = jin_date_ina($tgl_dari, 'p');
        $tgl_samp_txt = jin_date_ina($tgl_samp, 'p');
        $tgl_periode_txt = $tgl_dari_txt . ' - ' . $tgl_samp_txt;

        $pdf = new Pdf('L', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->set_nsi_header(TRUE);
        $pdf->AddPage('L');
        
        $html = '
        <style>
            .h_tengah {text-align: center;}
            .h_kiri {text-align: left;}
            .h_kanan {text-align: right;}
            .txt_judul {font-size: 12pt; font-weight: bold; padding-bottom: 15px;}
            .header_kolom {background-color: #cccccc; text-align: center; font-weight: bold;}
        </style>
        ' . $pdf->nsi_box('<span class="txt_judul">Laporan Laba / Rugi Periode ' . $tgl_periode_txt . '</span>', '100%', '1', '1', '0', 'center') . '';

        $pinjaman = $jml_pinjaman ? ($jml_pinjaman->jml_total ?? 0) : 0;
        $biaya_adm = $jml_biaya_adm ? ($jml_biaya_adm->jml_total ?? 0) : 0; 
        $bunga = $jml_bunga ? ($jml_bunga->jml_total ?? 0) : 0;
        
        $tagihan = $jml_tagihan ? ($jml_tagihan->jml_total ?? 0) : 0;
        $bulatan = $tagihan - ($pinjaman + $bunga + $biaya_adm);
        $estimasi = $tagihan - $pinjaman;

        $sd_dibayar = $jml_angsuran ? ($jml_angsuran->jml_total ?? 0) : 0;
        $laba = $sd_dibayar - $pinjaman;

        $html .= '
        <h3> Estimasi Data Pinjaman </h3>
        <table width="100%" cellspacing="0" cellpadding="3" border="1">
            <tr class="header_kolom">
                <th style="width:10%; vertical-align: middle; text-align:center" > No. </th>
                <th style="width:50%; vertical-align: middle; text-align:center">Keterangan </th>
                <th style="width:40%; vertical-align: middle; text-align:center"> Jumlah  </th>
            </tr>
            <tr>
                <td class="h_tengah"> 1 </td>
                <td> Jumlah Pinjaman</td>
                <td class="h_kanan">' . number_format(nsi_round($pinjaman)) . '</td>
            </tr>
            <tr>
                <td class="h_tengah"> 2 </td>
                <td> Pendapatan Biaya Administrasi</td>
                <td class="h_kanan">' . number_format(nsi_round($biaya_adm)) . '</td>
            </tr>
            <tr>
                <td class="h_tengah"> 3 </td>
                <td> Pendapatan Biaya Bunga</td>
                <td class="h_kanan">' . number_format(nsi_round($bunga)) . '</td>
            </tr>
            <tr>
                <td class="h_tengah"> 4 </td>
                <td> Pendapatan Biaya Pembulatan</td>
                <td class="h_kanan">' . number_format(nsi_round($bulatan)) . '</td>
            </tr>
            <tr class="header_kolom">
                <td colspan="2" class="h_kanan">Jumlah Tagihan</td>
                <td class="h_kanan">' . number_format($tagihan) . '</td>
            </tr>
            <tr>
                <td colspan="2" class="h_kanan">Estimasi Pendapatan Pinjaman</td>
                <td class="h_kanan"><strong>' . number_format(nsi_round($estimasi)) . '</strong></td>
            </tr>			
        </table>';

        $html .= '
        <h3> Pendapatan </h3>
        <table width="100%" cellspacing="0" cellpadding="3" border="1">
            <tr class="header_kolom">
                <th style="width:10%; vertical-align: middle; text-align:center" > No. </th>
                <th style="width:50%; vertical-align: middle; text-align:center">Keterangan </th>
                <th style="width:40%; vertical-align: middle; text-align:center"> Jumlah  </th>
            </tr>
            <tr>
                <td class="h_tengah"> 1 </td>
                <td> Pendapatan Pinjaman</td>
                <td class="h_kanan">' . number_format(nsi_round($laba)) . '</td>
            </tr>';
            
        $jml_dapat = 0;
        $no_dapat = 2;
        foreach ($data_dapat as $row) {
            $jml_akun = $this->laporanModel->get_jml_akun_neraca($row->id, $tgl_dari, $tgl_samp);
            $total_akun = $jml_akun ? (($jml_akun->jum_debet ?? 0) + ($jml_akun->jum_kredit ?? 0)) : 0;
            $jml_dapat += $total_akun;
            $html .= '
            <tr>
                <td class="h_tengah"> ' . $no_dapat++ . ' </td>
                <td> ' . $row->jns_trans . '</td>
                <td class="h_kanan">' . number_format(nsi_round($total_akun)) . '</td>
            </tr>';
        }
        $jml_p = $laba + $jml_dapat;
        $html .= '
            <tr class="header_kolom">
                <td colspan="2" class="h_kanan">Jumlah Pendapatan</td>
                <td class="h_kanan">' . number_format($jml_p) . '</td>
            </tr>
        </table>';

        $html .= '
        <h3> Biaya-biaya </h3>
        <table width="100%" cellspacing="0" cellpadding="3" border="1">
            <tr class="header_kolom">
                <th style="width:10%; vertical-align: middle; text-align:center" > No. </th>
                <th style="width:50%; vertical-align: middle; text-align:center">Keterangan </th>
                <th style="width:40%; vertical-align: middle; text-align:center"> Jumlah  </th>
            </tr>';
            
        $no = 1;
        $jml_beban = 0;
        foreach ($data_biaya as $rows) {
            $jml_akun = $this->laporanModel->get_jml_akun_neraca($rows->id, $tgl_dari, $tgl_samp);
            $jumlah = $jml_akun ? (($jml_akun->jum_debet ?? 0) + ($jml_akun->jum_kredit ?? 0)) : 0;
            $jml_beban += $jumlah;

            $html .= '
            <tr>
                <td class="h_tengah">' . $no++ . '</td>
                <td>' . $rows->jns_trans . '</td>
                <td class="h_kanan">' . number_format(nsi_round($jumlah)) . '</td>
            </tr>';
        }
        $html .= '
            <tr class="header_kolom">
                <td colspan="2" class="h_kanan"> Jumlah Biaya </td>
                <td class="h_kanan"> ' . number_format($jml_beban) . '</td>
            </tr>
        </table>

        <p></p>
        <table width="100%" cellspacing="0" cellpadding="3" border="0">
            <tr class="header_kolom" style="background-color: #98FB98;">
                <td class="h_tengah"> Laba / Rugi </td>
                <td class="h_kanan">' . number_format(nsi_round($jml_p - $jml_beban)) . '</td>
            </tr>
        </table>';
        
        $pdf->nsi_html($html);
        $this->response->setHeader('Content-Type', 'application/pdf');
        $pdf->Output('lap_laba_rugi_' . date('Ymd_His') . '.pdf', 'I');
        exit();
    }
}
