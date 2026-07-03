<?php

namespace App\Controllers;

use App\Models\GeneralModel;
use App\Models\LaporanModel;
use App\Libraries\Pdf;

class LapBukuBesar extends BaseController {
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
        $this->data['judul_sub'] = 'Buku Besar';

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

        $akun_id = $this->request->getVar('akun_id') ? intval($this->request->getVar('akun_id')) : 1;
        $this->data['akun_id'] = $akun_id;

        $tgl_dari = $this->request->getVar('tgl_dari') ?? date('Y') . '-01-01';
        $tgl_sampai = $this->request->getVar('tgl_samp') ?? date('Y') . '-12-31';

        $per_page = 10;
        $total_rows = $this->laporanModel->get_jml_data_buku_besar($akun_id, $tgl_dari, $tgl_sampai);
        
        $pager = \Config\Services::pager();
        $page = $this->request->getVar('page') ? intval($this->request->getVar('page')) : 1;
        $offset = ($page - 1) * $per_page;

        $this->data["data_transaksi"] = $this->laporanModel->get_data_buku_besar($per_page, $offset, $akun_id, $tgl_dari, $tgl_sampai) ?: [];
        $this->data["halaman"] = $pager->makeLinks($page, $per_page, $total_rows, 'default_full');
        $this->data["offset"] = $offset;

        $this->data["saldo_sblm"] = $this->laporanModel->get_saldo_sblm_buku_besar($akun_id, $tgl_dari);
        $this->data["saldo_awal"] = $this->laporanModel->get_saldo_awal_buku_besar($akun_id, $offset, $tgl_dari, $tgl_sampai);

        $this->data['jenis_akun'] = $this->laporanModel->get_jenis_akun();
        $this->data['nama_kas'] = $this->laporanModel->get_nama_kas();

        $this->data['isi'] = view('lap_buku_besar_list_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function cetak() {
        $akun_id = $this->request->getVar('akun_id') ? intval($this->request->getVar('akun_id')) : 1;
        $tgl_dari = $this->request->getVar('tgl_dari') ?? date('Y') . '-01-01';
        $tgl_sampai = $this->request->getVar('tgl_samp') ?? date('Y') . '-12-31';

        $transaksi = $this->laporanModel->lap_buku_besar($akun_id, $tgl_dari, $tgl_sampai);
        if(empty($transaksi)) {
            return "DATA KOSONG";
        }

        $pdf = new Pdf('L', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->set_nsi_header(TRUE);
        $pdf->AddPage('L');
        
        $tgl_dari_txt = jin_date_ina($tgl_dari, 'p');
        $tgl_samp_txt = jin_date_ina($tgl_sampai, 'p');
        $tgl_periode_txt = $tgl_dari_txt . ' - ' . $tgl_samp_txt;

        $akun = $this->laporanModel->get_nama_akun_id($akun_id);
        $nama_akun = $akun ? $akun->nama : '';

        $html = '<style>
                 .h_tengah {text-align: center;}
                 .h_kiri {text-align: left;}
                 .h_kanan {text-align: right;}
                 .txt_judul {font-size: 12pt; font-weight: bold; padding-bottom: 15px;}
                 .header_kolom {background-color: #cccccc; text-align: center; font-weight: bold;}
                </style>
                ' . $pdf->nsi_box('<span class="txt_judul">Laporan Buku Besar Akun ['.$nama_akun.'] Periode '.$tgl_periode_txt.' </span>', '100%', '1', '1', '0', 'center') . '';
        
        $html.='<table width="100%" cellspacing="0" cellpadding="3" border="1">
        <tr class="header_kolom">
            <th style="width:5%;"> No. </th>
            <th style="width:12%;"> Tanggal </th>
            <th style="width:28%;"> Keterangan </th>
            <th style="width:15%;"> Kode / Ref </th>
            <th style="width:13%;"> Debet (Masuk) </th>
            <th style="width:13%;"> Kredit (Keluar) </th>
            <th style="width:17%;"> Saldo Akhir </th>
        </tr>';

        $saldo_sblm = $this->laporanModel->get_saldo_sblm_buku_besar($akun_id, $tgl_dari);
        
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
                    <td> '.'REF' . sprintf('%05d', $row->id) . '</td>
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
        $pdf->Output('lap_buku_besar'.date('Ymd_His') . '.pdf', 'I');
        exit();
    } 
}
