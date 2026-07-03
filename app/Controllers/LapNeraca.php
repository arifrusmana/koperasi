<?php

namespace App\Controllers;

use App\Models\GeneralModel;
use App\Models\LaporanModel;
use App\Libraries\Pdf;

class LapNeraca extends BaseController {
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
        $this->data['judul_sub'] = 'Neraca Saldo';

        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/default/easyui.css';
        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/icon.css';
        $this->data['js_files'][] = base_url() . 'assets/easyui/jquery.easyui.min.js';

        //include tanggal
        $this->data['css_files'][] = base_url() . 'assets/extra/bootstrap_date_time/css/bootstrap-datetimepicker.min.css';
        $this->data['js_files'][] = base_url() . 'assets/extra/bootstrap_date_time/js/bootstrap-datetimepicker.min.js';
        $this->data['js_files'][] = base_url() . 'assets/extra/bootstrap_date_time/js/locales/bootstrap-datetimepicker.id.js';

        //include seach
        $this->data['css_files'][] = base_url() . 'assets/theme_admin/css/daterangepicker/daterangepicker-bs3.css';
        $this->data['js_files'][] = base_url() . 'assets/theme_admin/js/plugins/daterangepicker/daterangepicker.js';

        $this->data['data_jns_kas'] = $this->laporanModel->get_data_jenis_kas();
        $this->data['data_akun'] = $this->laporanModel->get_data_akun_neraca();
        
        $this->data['isi'] = view('lap_neraca_list_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function cetak() {
        $data_jns_kas = $this->laporanModel->get_data_jenis_kas();
        $data_akun = $this->laporanModel->get_data_akun_neraca();

        $tgl_dari = $this->request->getVar('tgl_dari') ?? date('Y') . '-01-01';
        $tgl_samp = $this->request->getVar('tgl_samp') ?? date('Y') . '-12-31';
        
        $tgl_dari_txt = jin_date_ina($tgl_dari, 'p');
        $tgl_samp_txt = jin_date_ina($tgl_samp, 'p');
        $tgl_periode_txt = $tgl_dari_txt . ' - ' . $tgl_samp_txt;

        $pdf = new Pdf('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->set_nsi_header(TRUE);
        $pdf->AddPage('P');
        
        $html = '<style>
                    .h_tengah {text-align: center;}
                    .h_kiri {text-align: left;}
                    .h_kanan {text-align: right;}
                    .txt_judul {font-size: 12pt; font-weight: bold; padding-bottom: 15px;}
                    .header_kolom {background-color: #cccccc; text-align: center; font-weight: bold;}
                </style>
                ' . $pdf->nsi_box('<span class="txt_judul">Laporan Neraca Saldo Periode '.$tgl_periode_txt.'</span>', '100%', '1', '1', '0', 'center') . '';
        
        $html .= '
                <table width="100%" cellspacing="0" cellpadding="3" border="1" nobr="true">
                <tr class="header_kolom">
                    <th width="5%"> No. </th>
                    <th width="55%"> Nama Akun</th>
                    <th width="20%"> Debet </th>
                    <th width="20%"> Kredit </th>
                </tr>
                <tr>
                    <td width="5%" class="h_tengah"><strong>A</strong></td>
                    <td><strong>Aktiva Lancar</strong></td>
                    <td></td>
                    <td></td>
                </tr>';
                
        $jum_debet = 0;
        $jum_kredit = 0;

        //ambil data kass
        $no_kas = 1;
        foreach ($data_jns_kas as $jenis) {
            $nilai_debet = $this->laporanModel->get_jml_debet_neraca($jenis->id, $tgl_dari, $tgl_samp);
            $nilai_kredit = $this->laporanModel->get_jml_kredit_neraca($jenis->id, $tgl_dari, $tgl_samp);

            $debet_row = $nilai_debet ? ($nilai_debet->jml_total ?? 0) : 0; 
            $kredit_row = $nilai_kredit ? ($nilai_kredit->jml_total ?? 0) : 0;
            $saldo_row = $debet_row - $kredit_row;
            
            $html .= '<tr>
                <td class="h_kanan">A'.$no_kas.'</td>
                <td> '.$jenis->nama.'</td>
                <td class="h_kanan"> '.number_format(nsi_round($saldo_row)).' </td>
                <td class="h_kanan"> 0 </td>
            </tr>';
            $jum_debet += $saldo_row;
            $no_kas++;
        }
        
        foreach ($data_akun as $nama) {
            if (strlen($nama->kd_aktiva) != 1) {
                $kode = '<td class="h_kanan">'.$nama->kd_aktiva.'</td>';
                $nama_akun = '<td> '.$nama->jns_trans.'</td>';
            } else {
                $kode = '<td class="h_tengah"><strong>'.$nama->kd_aktiva.'</strong></td>';
                $nama_akun = '<td><strong>'.$nama->jns_trans.'</strong></td>';
            }

            $html.='<tr>
            '.$kode.'
            '.$nama_akun;

            $jml_akun = $this->laporanModel->get_jml_akun_neraca($nama->id, $tgl_dari, $tgl_samp);
            $akun_d = $jml_akun ? ($jml_akun->jum_debet ?? 0) : 0;
            $akun_k = $jml_akun ? ($jml_akun->jum_kredit ?? 0) : 0;

            if ($nama->akun == 'Aktiva') {
                $lancar_j = $akun_k - $akun_d;
                $html.=' <td class="h_kanan">'.number_format(abs($lancar_j)).'</td>
                <td class="h_kanan">0</td>';
                $jum_debet += $lancar_j;
            }

            if ($nama->akun == 'Pasiva') {
                $pasiva_j = $akun_d - $akun_k;
                $html.=' <td class="h_kanan">0</td>
                <td class="h_kanan">'.number_format(abs($pasiva_j)).'</td>';
                $jum_kredit += $pasiva_j;
            }

            $html .= '</tr>';    
        }
        
        $html .= '     <tr class="header_kolom">
                            <td colspan="2"> JUMLAH </td>
                            <td class="h_kanan">'.number_format(abs($jum_debet)).'</td>
                            <td class="h_kanan">'.number_format(abs($jum_kredit)).'</td>
                        </tr>
                    </table>';
                    
        $pdf->nsi_html($html);
        $pdf->Output('lap_neraca'.date('Ymd_His') . '.pdf', 'I');
        exit();
    } 
}
