<?php

namespace App\Controllers;

use App\Models\BayarModel;
use App\Models\GeneralModel;
use App\Models\BungaModel;

class Bayar extends BaseController
{
    protected $bayarModel;
    protected $generalModel;
    protected $bungaModel;

    public function __construct()
    {
        $this->bayarModel = new BayarModel();
        $this->generalModel = new GeneralModel();
        $this->bungaModel = new BungaModel();
    }

    public function index()
    {
        $this->data['judul_browser'] = 'Pinjaman';
        $this->data['judul_utama'] = 'Transaksi';
        $this->data['judul_sub'] = 'Pembayaran Angsuran';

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

        $this->data['isi'] = view('bayar_list_v', $this->data);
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
        $data = $this->bayarModel->get_data_transaksi_ajax($offset, $limit, $search, $sort, $order);
        $i = 0;
        $rows = []; 

        $data_bunga_arr = $this->bungaModel->get_key_val();

        foreach ($data['data'] as $r) {
            $tgl_pinjam = explode(' ', $r->tgl_pinjam);
            $txt_tanggal = jin_date_ina($tgl_pinjam[0], 'p');		

            $anggota = $this->generalModel->get_data_anggota($r->anggota_id);   

            $rows[$i]['id'] = $r->id;
            $rows[$i]['id_txt'] = 'TPJ' . sprintf('%05d', $r->id) . '';
            $rows[$i]['tgl_pinjam_txt'] = $txt_tanggal;
            $rows[$i]['anggota_id'] = $anggota ? $anggota->identitas : '';
            $rows[$i]['anggota_id_txt'] = $anggota ? ($anggota->nama . ' - ' . $anggota->departement) : '';
            $rows[$i]['lama_angsuran_txt'] = $r->lama_angsuran . ' Bulan';
            $rows[$i]['jumlah'] = number_format($r->jumlah);
            $rows[$i]['ags_pokok'] = number_format($r->pokok_angsuran);
            $rows[$i]['bunga'] = number_format($r->bunga_pinjaman);
            $rows[$i]['biaya_adm'] = number_format($r->biaya_adm);
            $rows[$i]['angsuran_bln'] = number_format(nsi_round($r->ags_per_bulan));
            
            // Jatuh Tempo
            $sdh_ags_ke = $r->bln_sudah_angsur;
            $ags_ke = $r->bln_sudah_angsur + 1;

            $denda_hari = $data_bunga_arr['denda_hari'];
            $tgl_pinjam_base = substr($r->tgl_pinjam, 0, 7) . '-01';
            $tgl_tempo = date('Y-m-d', strtotime("+" . $ags_ke . " months", strtotime($tgl_pinjam_base)));
            $tgl_tempo = substr($tgl_tempo, 0, 7) . '-' . sprintf("%02d", $denda_hari);
            $txt_status = '';
            $txt_status_tip = 'Ags Ke: ' . $ags_ke . ' Tempo: ' . $tgl_tempo;
            if ($tgl_tempo < date('Y-m-d')) {
                $rows[$i]['merah'] = 1;
                $txt_status .= '<span title="' . $txt_status_tip . '" class="text-red"><i class="fa fa-warning"></i></span>';
            } else {
                $rows[$i]['merah'] = 0;
                $txt_status .= '<span title="' . $txt_status_tip . '" class="text-green"><i class="fa fa-check-circle"></i></span>';
            }

            $rows[$i]['bayar'] = '<br><p>' . $txt_status . ' <a href="' . site_url('angsuran') . '/index/' . $r->id . '" title="Bayar Angsuran"> <i class="fa fa-money"></i> Bayar </a></p>';
            $i++;
        }
        
        $result = ['total' => $data['count'], 'rows' => $rows];
        return $this->response->setJSON($result);
    }
}
