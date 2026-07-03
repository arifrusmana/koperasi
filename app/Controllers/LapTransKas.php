<?php

namespace App\Controllers;

use App\Models\GeneralModel;
use App\Models\LaporanModel;
use App\Libraries\Pdf;

class LapTransKas extends BaseController {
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
        $this->data['judul_sub'] = 'Transaksi Kas';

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
        
        $tgl_dari = $this->request->getVar('tgl_dari') ?? date('Y') . '-01-01';
        $tgl_sampai = $this->request->getVar('tgl_samp') ?? date('Y') . '-12-31';

        $total_rows = $this->laporanModel->get_jml_data_kas($tgl_dari, $tgl_sampai);
        
        $pager = \Config\Services::pager();
        $page = $this->request->getVar('page') ? intval($this->request->getVar('page')) : 1;
        $offset = ($page - 1) * $per_page;

        $this->data["data_kas"] = $this->laporanModel->get_data_trans_kas($per_page, $offset, $tgl_dari, $tgl_sampai) ?: [];
        $this->data["halaman"] = $pager->makeLinks($page, $per_page, $total_rows, 'default_full');
        $this->data["offset"] = $offset;

        $this->data["saldo_sblm"] = $this->laporanModel->get_saldo_sblm($tgl_dari);
        $this->data["saldo_awal"] = $this->laporanModel->get_saldo_awal($offset, $tgl_dari, $tgl_sampai);

        $this->data['isi'] = view('lap_trans_kas_list_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function cetak() {
        $tgl_dari = $this->request->getVar('tgl_dari') ?? date('Y') . '-01-01';
        $tgl_sampai = $this->request->getVar('tgl_samp') ?? date('Y') . '-12-31';

        $transaksi = $this->laporanModel->lap_trans_kas($tgl_dari, $tgl_sampai);
        if(empty($transaksi)) {
            return "DATA KOSONG";
        }

        $pdf = new Pdf('L', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->set_nsi_header(TRUE);
        $pdf->AddPage('L');
        
        $tgl_dari_txt = jin_date_ina($tgl_dari, 'p');
        $tgl_samp_txt = jin_date_ina($tgl_sampai, 'p');
        $tgl_periode_txt = $tgl_dari_txt . ' - ' . $tgl_samp_txt;

        $html = '<style>
                 .h_tengah {text-align: center;}
                 .h_kiri {text-align: left;}
                 .h_kanan {text-align: right;}
                 .txt_judul {font-size: 12pt; font-weight: bold; padding-bottom: 15px;}
                 .header_kolom {background-color: #cccccc; text-align: center; font-weight: bold;}
                </style>
                ' . $pdf->nsi_box('<span class="txt_judul">Laporan Transaksi Kas Koperasi Periode '.$tgl_periode_txt.' </span>', '100%', '1', '1', '0', 'center') . '';
        
        $html.='<table width="100%" cellspacing="0" cellpadding="3" border="1">
        <tr class="header_kolom">
            <th style="width:5%;"> No. </th>
            <th style="width:12%;"> Tanggal </th>
            <th style="width:25%;"> Keterangan </th>
            <th style="width:15%;"> Dari Kas / Untuk Akun </th>
            <th style="width:13%;"> Debet (Masuk) </th>
            <th style="width:13%;"> Kredit (Keluar) </th>
            <th style="width:17%;"> Saldo Akhir </th>
        </tr>';

        $saldo_sblm = $this->laporanModel->get_saldo_sblm($tgl_dari);
        
        $html.='<tr>
            <td class="h_tengah"> - </td>
            <td class="h_tengah"> - </td>
            <td><strong> SALDO SEBELUM PERIODE INI </strong></td>
            <td> - </td>
            <td class="h_kanan"> - </td>
            <td class="h_kanan"> - </td>
            <td class="h_kanan"><strong> '.number_format(nsi_round($saldo_sblm)).' </strong></td>
        </tr>';

        $no = 1;
        $tot_debet = 0;
        $tot_kredit = 0;
        $saldo_akhir = $saldo_sblm;

        foreach ($transaksi as $row) {
            $tgl = explode(' ', $row->tgl);
            $txt_tanggal = jin_date_ina($tgl[0], 'p');
            if (isset($tgl[1])) {
                $txt_tanggal .= ' / ' . substr($tgl[1], 0, 5);
            }

            $kas_dari = '';
            if($row->dari_kas_id > 0) {
                $kas = $this->laporanModel->get_nama_kas_id($row->dari_kas_id);
                $kas_dari = $kas ? $kas->nama : '';
            }

            $akun_ke = '';
            if($row->trans_id > 0) {
                $akun = $this->laporanModel->get_nama_akun_id($row->trans_id);
                $akun_ke = $akun ? $akun->nama : '';
            }

            $debet = $row->debet;
            $kredit = $row->kredit;
            $saldo_akhir += ($debet - $kredit);

            $tot_debet += $debet;
            $tot_kredit += $kredit;

            $html.='
                <tr>
                    <td class="h_tengah"> '.$no++.'</td>
                    <td class="h_tengah"> '.$txt_tanggal.'</td>
                    <td> '.$row->ket.'</td>
                    <td> '.$kas_dari.' / '.$akun_ke.'</td>
                    <td class="h_kanan"> '.number_format(nsi_round($debet)).'</td>
                    <td class="h_kanan"> '.number_format(nsi_round($kredit)).'</td>
                    <td class="h_kanan"> '.number_format(nsi_round($saldo_akhir)).'</td>
                </tr>
            ';
        }
        
        $html.='
            <tr class="header_kolom">
                <td colspan="4" class="h_tengah"><strong>Jumlah Total</strong></td>
                <td class="h_kanan"><strong>'.number_format(nsi_round($tot_debet)).'</strong></td>
                <td class="h_kanan"><strong>'.number_format(nsi_round($tot_kredit)).'</strong></td>
                <td class="h_kanan"><strong>'.number_format(nsi_round($saldo_akhir)).'</strong></td>
            </tr>';
        $html.='</table>';
        
        $pdf->nsi_html($html);
        $pdf->Output('lap_trans_kas'.date('Ymd_His') . '.pdf', 'I');
        exit();
    } 
}
