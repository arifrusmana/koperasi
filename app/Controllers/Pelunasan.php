<?php

namespace App\Controllers;

use App\Models\PelunasanModel;
use App\Models\GeneralModel;

class Pelunasan extends BaseController
{
    protected $pelunasanModel;
    protected $generalModel;

    public function __construct()
    {
        $this->pelunasanModel = new PelunasanModel();
        $this->generalModel = new GeneralModel();
    }

    public function index()
    {
        $this->data['judul_browser'] = 'Pinjaman';
        $this->data['judul_utama'] = 'Pinjaman';
        $this->data['judul_sub'] = 'Pelunasan Pinjaman';

        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/default/easyui.css';
        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/icon.css';
        $this->data['js_files'][] = base_url() . 'assets/easyui/jquery.easyui.min.js';

        #include tanggal
        $this->data['css_files'][] = base_url() . 'assets/extra/bootstrap_date_time/css/bootstrap-datetimepicker.min.css';
        $this->data['js_files'][] = base_url() . 'assets/extra/bootstrap_date_time/js/bootstrap-datetimepicker.min.js';
        $this->data['js_files'][] = base_url() . 'assets/extra/bootstrap_date_time/js/locales/bootstrap-datetimepicker.id.js';
        
        #include search
        $this->data['css_files'][] = base_url() . 'assets/theme_admin/css/daterangepicker/daterangepicker-bs3.css';
        $this->data['js_files'][] = base_url() . 'assets/theme_admin/js/plugins/daterangepicker/daterangepicker.js';

        $this->data['isi'] = view('pelunasan_list_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function ajaxList()
    {
        $offset = $this->request->getPost('page') ? intval($this->request->getPost('page')) : 1;
        $limit = $this->request->getPost('rows') ? intval($this->request->getPost('rows')) : 10;
        $sort = $this->request->getPost('sort') ?? 'tgl_pinjam';
        $order = $this->request->getPost('order') ?? 'desc';
        
        $kode_transaksi = $this->request->getPost('kode_transaksi') ?? '';
        $cari_nama = $this->request->getPost('cari_nama') ?? '';
        $tgl_dari = $this->request->getPost('tgl_dari') ?? '';
        $tgl_sampai = $this->request->getPost('tgl_sampai') ?? '';
        
        $search = [
            'kode_transaksi' => $kode_transaksi, 
            'cari_nama'      => $cari_nama, 
            'tgl_dari'       => $tgl_dari, 
            'tgl_sampai'     => $tgl_sampai
        ];
        
        $offset = ($offset - 1) * $limit;
        $data = $this->pelunasanModel->get_data_transaksi_ajax($offset, $limit, $search, $sort, $order);
        $i = 0;
        $rows = []; 

        foreach ($data['data'] as $r) {
            $tgl_bayar = explode(' ', $r->tgl_pinjam);
            $txt_tanggal = jin_date_ina($tgl_bayar[0], 'p');

            $tgl_tempo = explode(' ', $r->tempo);
            $tgl_tempo = jin_date_ina($tgl_tempo[0], 'p');		
            
            $anggota = $this->generalModel->get_data_anggota($r->anggota_id);   
            $jml_bayar = $this->generalModel->get_jml_bayar($r->id); 
            $jml_denda = $this->generalModel->get_jml_denda($r->id); 
            
            $total_denda = $jml_denda ? (double)($jml_denda->total_denda ?? 0) : 0;
            $total_bayar_sum = $jml_bayar ? (double)($jml_bayar->total ?? 0) : 0;
            
            $total_tagihan = $r->tagihan + $total_denda;
            $sisa_tagihan = $total_tagihan - $total_bayar_sum;

            $rows[$i]['id'] = $r->id;
            $rows[$i]['id_txt'] = 'TPJ' . sprintf('%05d', $r->id) . '';
            $rows[$i]['anggota_id_txt'] = $anggota ? ($anggota->identitas . ' - ' . $anggota->nama) : '';
            $rows[$i]['departement'] = $anggota ? $anggota->departement : '';
            $rows[$i]['tgl_pinjam_txt'] = $txt_tanggal;
            $rows[$i]['tgl_tempo_txt'] = $tgl_tempo;
            $rows[$i]['lama_angsuran_txt'] = $r->lama_angsuran . ' Bulan';
            $rows[$i]['pinjaman'] = number_format(nsi_round($r->tagihan));
            $rows[$i]['tagihan'] = number_format(nsi_round($total_tagihan));
            $rows[$i]['denda'] = number_format(nsi_round($total_denda)); 
            $rows[$i]['dibayar'] = number_format(nsi_round($total_bayar_sum)); 
            $rows[$i]['sisa'] = number_format(nsi_round($sisa_tagihan)); 
            $rows[$i]['kas_id'] = $r->kas_id;

            $rows[$i]['bayar'] = '<p></p><p><a href="' . site_url('angsuran_lunas') . '/index/' . $r->id . '" title="Detail" > <i class="fa fa-search"></i> Detail </a></p>';
            $i++;
        }

        $result = ['total' => $data['count'], 'rows' => $rows];
        return $this->response->setJSON($result);
    }
}
