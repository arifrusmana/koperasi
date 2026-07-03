<?php

namespace App\Controllers;

use App\Models\AngsuranModel;
use App\Models\GeneralModel;
use App\Models\BungaModel;
use App\Models\PinjamanModel;

class AngsuranDetail extends BaseController {
    protected $angsuranModel;
    protected $generalModel;
    protected $bungaModel;
    protected $pinjamanModel;

    public function __construct() {
        $this->angsuranModel = new AngsuranModel();
        $this->generalModel = new GeneralModel();
        $this->bungaModel = new BungaModel();
        $this->pinjamanModel = new PinjamanModel();
        helper(['fungsi_helper']);
    }

    public function index($master_id = NULL) {
        if($master_id == NULL) {
            return redirect()->to(site_url('pinjaman'));
        }

        $this->data['judul_browser'] = 'Detail Pinjaman';
        $this->data['judul_utama'] = 'Detail Pinjaman';
        $this->data['judul_sub'] = 'Kode Pinjam  TPJ' . sprintf('%05d', $master_id) . '';

        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/default/easyui.css';
        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/icon.css';
        $this->data['js_files'][] = base_url() . 'assets/easyui/jquery.easyui.min.js';

        //include tanggal
        $this->data['css_files'][] = base_url() . 'assets/extra/bootstrap_date_time/css/bootstrap-datetimepicker.min.css';
        $this->data['js_files'][] = base_url() . 'assets/extra/bootstrap_date_time/js/bootstrap-datetimepicker.min.js';
        $this->data['js_files'][] = base_url() . 'assets/extra/bootstrap_date_time/js/locales/bootstrap-datetimepicker.id.js';
        
        //include serch tanggal
        $this->data['css_files'][] = base_url() . 'assets/theme_admin/css/daterangepicker/daterangepicker-bs3.css';
        $this->data['js_files'][] = base_url() . 'assets/theme_admin/js/plugins/daterangepicker/daterangepicker.js';

        $this->data['master_id'] = $master_id;
        $row_pinjam = $this->generalModel->get_data_pinjam ($master_id);
        $this->data['row_pinjam'] = $row_pinjam; 
        if ($row_pinjam) {
            $this->data['data_anggota'] = $this->generalModel->get_data_anggota ($row_pinjam->anggota_id);
        } else {
            $this->data['data_anggota'] = null;
        }
        
        $this->data['kas_id'] = $this->angsuranModel->get_data_kas();
        $this->data['hitung_denda'] = $this->generalModel->get_jml_denda($master_id);
        $this->data['hitung_dibayar'] = $this->generalModel->get_jml_bayar($master_id);
        $this->data['sisa_ags'] = $this->generalModel->get_record_bayar($master_id);
        $this->data['angsuran'] = $this->angsuranModel->get_data_angsuran($master_id);
        $this->data['simulasi_tagihan'] = $this->pinjamanModel->get_simulasi_pinjaman($master_id);

        $this->data['isi'] = view('angsuran_detail_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function get_ags_ke($master_id) {
        $id_bayar = intval($this->request->getPost('id_bayar'));
        if($id_bayar > 0) {
            $data_bayar = $this->generalModel->get_data_pembayaran_by_id($id_bayar);
            $ags_ke = $data_bayar ? $data_bayar->angsuran_ke : 1;
        } else {
            $ags_ke = $this->generalModel->get_record_bayar($master_id) + 1;
        }
        $jml_bayar = $ags_ke;
        
        $row_pinjam = $this->generalModel->get_data_pinjam($master_id);
        if (!$row_pinjam) {
            return $this->response->setJSON([]);
        }
        $status_lunas = $row_pinjam->lunas;
        $lama_ags = $row_pinjam->lama_angsuran;
        $sisa_ags = $row_pinjam->lama_angsuran - $jml_bayar;

        $denda = $this->generalModel->get_jml_denda($master_id);
        $jml_denda_num = ($denda->total_denda ?? 0) * 1;
        $jml_denda_det = number_format($jml_denda_num);
        
        $dibayar = $this->generalModel->get_jml_bayar($master_id);
        $sudah_bayar_det = number_format($dibayar->total ?? 0);
        
        $tagihan_det = $row_pinjam->ags_per_bulan * $row_pinjam->lama_angsuran;
        $sisa_tagihan_det = number_format($tagihan_det - ($dibayar->total ?? 0));
        $sisa_tagihan_num = ($tagihan_det - ($dibayar->total ?? 0));
        $sisa_tagihan = number_format($sisa_tagihan_num);
        
        $sisa_ags_det = $row_pinjam->lama_angsuran - ($ags_ke - 1);
        $total_bayar_det = number_format($sisa_tagihan_num + $jml_denda_num);

        // DENDA
        $denda_val = 0;
        $denda_semua = 0;
        $denda_semua_num = 0;
        $tgl_pinjam = substr($row_pinjam->tgl_pinjam, 0, 7) . '-01';
        $tgl_tempo = date('Y-m-d', strtotime("+".$ags_ke." months", strtotime($tgl_pinjam)));
        $tgl_bayar = $this->request->getPost('tgl_bayar') ?? '';
        if($tgl_bayar != '') {
            $data_bunga_arr = $this->bungaModel->get_key_val();
            $denda_hari = $data_bunga_arr['denda_hari'] ?? 0;
            $tgl_tempo_h = intval(str_replace('-', '', $tgl_tempo));
            $tgl_bayar_h = intval(str_replace('-', '', $tgl_bayar));
            $tgl_toleransi = $tgl_bayar_h - ($tgl_tempo_h - 1);
            if ( $tgl_toleransi > $denda_hari ) { 
                $denda_val = $data_bunga_arr['denda'] ?? 0;
                $denda_semua_num = $denda_val * $sisa_ags_det;
                $denda_semua = number_format($denda_semua_num);
            }
        }

        $total_tagihan = number_format($sisa_tagihan_num + $jml_denda_num + $denda_semua_num);
        
        $data = array(
            'ags_ke' => ($ags_ke > $lama_ags) ? 0 : $ags_ke,
            'sisa_ags' => $sisa_ags,
            'sisa_tagihan' => $sisa_tagihan,
            'sudah_bayar_det' => $sudah_bayar_det,
            'sisa_tagihan_det' => $sisa_tagihan_det,
            'jml_denda_det' => $jml_denda_det,
            'sisa_ags_det' => $sisa_ags_det,
            'total_bayar_det' => $total_bayar_det,
            'status_lunas' => $status_lunas,
            'denda' => $denda_val,
            'denda_semua' => $denda_semua,
            'total_tagihan' => $total_tagihan
        );
        return $this->response->setJSON($data);
    }
}
