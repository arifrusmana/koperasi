<?php

namespace App\Controllers;

use App\Models\GeneralModel;
use App\Models\LaporanModel;
use App\Libraries\Pdf;

class LapMacet extends BaseController {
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
        $this->data['judul_sub'] = 'Pembayaran Kredit Macet';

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
        $total_rows = $this->laporanModel->get_jml_data_tempo();
        
        $pager = \Config\Services::pager();
        $page = $this->request->getVar('page') ? intval($this->request->getVar('page')) : 1;
        $offset = ($page - 1) * $per_page;

        $periode = $this->request->getVar('periode') ?? '';
        $this->data["data_tempo"] = $this->laporanModel->get_data_tempo($per_page, $offset, $periode, true) ?: [];
        $this->data["halaman"] = $pager->makeLinks($page, $per_page, $total_rows, 'default_full');
        $this->data["offset"] = $offset;
        
        $this->data['isi'] = view('lap_macet_list_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function cetak() {
        $periode_req = $this->request->getVar('periode') ?? '';
        $data_tempo = $this->laporanModel->lap_data_tempo($periode_req, true);
        if(empty($data_tempo)) {
            return "DATA KOSONG";
        }

        $txt_periode_arr = explode('-', $periode_req);
        if(is_array($txt_periode_arr) && count($txt_periode_arr) == 2) {
            $periode = jin_nama_bulan($txt_periode_arr[1]) . ' ' . $txt_periode_arr[0];
        } else {
            $periode = jin_nama_bulan(date('m')) . ' ' . date('Y');
        }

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
                ' . $pdf->nsi_box('<span class="txt_judul">Laporan Pembayaran Jatuh Tempo (Macet) Periode '.$periode.' </span>', '100%', '1', '1', '0', 'center') . '';
        
        $html.='<table width="100%" cellspacing="0" cellpadding="3" border="1">
        <tr class="header_kolom">
            <th style="width:5%;" > No. </th>
            <th style="width:10%;"> Kode Pinjam</th>
            <th style="width:16%;"> Anggota</th>
            <th style="width:11%;"> Tanggal Pinjam  </th>
            <th style="width:11%;"> Tanggal Tempo  </th>
            <th style="width:8%;"> Lama Pinjam </th>
            <th style="width:13%;"> Jumlah Tagihan  </th>
            <th style="width:13%;"> Sudah <br> Dibayar  </th>
            <th style="width:13%;"> Sisa Tagihan  </th>
        </tr>';

        $no = 1;
        $jml_tagihan = 0;
        $jml_dibayar = 0;
        $jml_sisa = 0;
        
        foreach ($data_tempo as $rows) {
            $anggota = $this->generalModel->get_data_anggota($rows->anggota_id);
            if (!$anggota) continue;

            $tgl_pinjam = explode(' ', $rows->tgl_pinjam);
            $tgl_pinjam = jin_date_ina($tgl_pinjam[0],'p');

            $tgl_tempo = explode(' ', $rows->tempo);
            $tgl_tempo = jin_date_ina($tgl_tempo[0],'p');

            $jml_bayar = $this->generalModel->get_jml_bayar($rows->id); 
            $jml_denda = $this->generalModel->get_jml_denda($rows->id); 
            
            $total_denda_rp = $jml_denda ? ($jml_denda->total_denda ?? 0) : 0;
            $total_bayar_rp = $jml_bayar ? ($jml_bayar->total ?? 0) : 0;

            $total_tagihan = $rows->tagihan + $total_denda_rp;
            $sisa_tagihan = $total_tagihan - $total_bayar_rp;

            $jml_tagihan += $total_tagihan;
            $jml_dibayar += $total_bayar_rp;
            $jml_sisa += $sisa_tagihan;

            $html.='
                <tr>
                    <td class="h_tengah"> '.$no++.'</td>
                    <td class="h_tengah"> '.'TPJ' . sprintf('%05d', $rows->id) . '</td>
                    <td> '.$anggota->identitas.'<br> '.$anggota->nama.'</td>
                    <td class="h_tengah"> '.$tgl_pinjam.'</td>
                    <td class="h_tengah"> '.$tgl_tempo.'</td>
                    <td class="h_tengah"> '.$rows->lama_angsuran.' bln</td>
                    <td class="h_kanan"> '.number_format(nsi_round($total_tagihan)).'</td>
                    <td class="h_kanan"> '.number_format(nsi_round($total_bayar_rp)).'</td>
                    <td class="h_kanan"> '.number_format(nsi_round($sisa_tagihan)).'</td>
                </tr>
            ';
        }
        
        $html.='
            <tr class="header_kolom">
                <td colspan="6" class="h_tengah"><strong>Jumlah Total</strong></td>
                <td class="h_kanan"><strong>'.number_format(nsi_round($jml_tagihan)).'</strong></td>
                <td class="h_kanan"><strong>'.number_format(nsi_round($jml_dibayar)).'</strong></td>
                <td class="h_kanan"><strong>'.number_format(nsi_round($jml_sisa)).'</strong></td>
            </tr>';
        $html.='</table>';
        
        $pdf->nsi_html($html);
        $pdf->Output('lap_macet'.date('Ymd_His') . '.pdf', 'I');
        exit();
    } 
}
