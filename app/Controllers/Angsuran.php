<?php

namespace App\Controllers;

use App\Models\AngsuranModel;
use App\Models\GeneralModel;
use App\Models\BungaModel;

class Angsuran extends BaseController {
    protected $angsuranModel;
    protected $generalModel;
    protected $bungaModel;

    public function __construct() {
        $this->angsuranModel = new AngsuranModel();
        $this->generalModel = new GeneralModel();
        $this->bungaModel = new BungaModel();
        helper(['fungsi_helper']);
    }

    public function index($master_id = NULL) {
        if($master_id == NULL) {
            return redirect()->to(site_url('bayar'));
        }

        $this->data['judul_browser'] = 'Bayar Angsuran';
        $this->data['judul_utama'] = 'Bayar Angsuran';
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

        $this->data['isi'] = view('angsuran_list_v', $this->data);

        return view('themes/layout_utama_v', $this->data);
    }

    public function ajaxList($id = NULL) {
        if($id == NULL) {
            return redirect()->to(site_url('bayar'));
        }
        
        $offset = $this->request->getPost('page') ? intval($this->request->getPost('page')) : 1;
        $limit = $this->request->getPost('rows') ? intval($this->request->getPost('rows')) : 10;
        $sort = $this->request->getPost('sort') ?? 'tgl_bayar';
        $order = $this->request->getPost('order') ?? 'desc';
        
        $kode_transaksi = $this->request->getPost('kode_transaksi') ?? '';
        $tgl_dari = $this->request->getPost('tgl_dari') ?? '';
        $tgl_sampai = $this->request->getPost('tgl_sampai') ?? '';
        
        $search = array('kode_transaksi' => $kode_transaksi, 'tgl_dari' => $tgl_dari, 'tgl_sampai' => $tgl_sampai);
        $offset = ($offset-1)*$limit;
        
        $data = $this->angsuranModel->get_data_transaksi_ajax($offset, $limit, $search, $sort, $order, $id);
        $i = 0;
        $rows = array(); 

        foreach ($data['data'] as $r) {
            $tgl_bayar1 = explode(' ', $r->tgl_bayar);
            $txt_tanggal = jin_date_ina($tgl_bayar1[0]);
            if (isset($tgl_bayar1[1])) {
                $txt_tanggal .= ' - ' . substr($tgl_bayar1[1], 0, 5);    
            }

            $pinjam = $this->generalModel->get_data_pinjam($r->pinjam_id);

            // HARI TELAT
            $hari_telat = 0;
            if ($pinjam) {
                $tgl_pinjam = substr($pinjam->tgl_pinjam, 0, 7) . '-01';
                $tgl_tempo = date('Y-m-d', strtotime("+".$r->angsuran_ke." months", strtotime($tgl_pinjam)));
                $tgl_bayar = substr($r->tgl_bayar, 0, 10);
                $data_bunga_arr = $this->bungaModel->get_key_val();
                $denda_hari = $data_bunga_arr['denda_hari'] ?? 0;

                $tgl_tempo_max = date('Y-m-d', strtotime("+".($denda_hari - 1)." days", strtotime($tgl_tempo)));

                $tgl_tempo_h = str_replace('-', '', $tgl_tempo_max);
                $tgl_bayar_h = str_replace('-', '', $tgl_bayar);
                $hari_telat = intval($tgl_bayar_h) - intval($tgl_tempo_h);
                if($hari_telat < 0) {
                    $hari_telat = 0;
                }
                $txt_tgl_tempo_max = jin_date_ina($tgl_tempo_max);
            } else {
                $txt_tgl_tempo_max = '-';
            }

            $rows[$i]['id'] = $r->id;
            $rows[$i]['id_txt'] ='TBY' . sprintf('%05d', $r->id) . '';
            $rows[$i]['tgl_tempo'] = $txt_tgl_tempo_max;
            $rows[$i]['tgl_bayar'] = $r->tgl_bayar;
            $rows[$i]['tgl_bayar_txt'] = $txt_tanggal;
            $rows[$i]['pinjam_id'] = $r->pinjam_id;
            $rows[$i]['angsuran_ke'] = $r->angsuran_ke;
            $rows[$i]['jumlah_bayar'] = number_format(nsi_round($r->jumlah_bayar));
            $rows[$i]['denda'] = number_format($r->denda_rp);
            $rows[$i]['terlambat'] = $hari_telat.' Hari';
            $rows[$i]['kas_id'] = $r->kas_id;
            $rows[$i]['ket'] = $r->keterangan;
            $rows[$i]['user'] = $r->user_name;
            $rows[$i]['nota'] = '<p></p><p>
            <a href="'.site_url('cetak_angsuran').'/cetak/' . $r->id . '"  title="Cetak Bukti Transaksi" target="_blank"> <i class="glyphicon glyphicon-print"></i> Nota </a></p>';
            $i++;
        }
        $result = array('total'=>$data['count'],'rows'=>$rows);
        return $this->response->setJSON($result);
    }

    public function create(){
        if($this->request->getMethod() !== 'POST') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        if($this->angsuranModel->create()){
            return $this->response->setJSON(array('ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil disimpan </div>'));
        } else {
            return $this->response->setJSON(array('ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Maaf, Data tidak dapat disimpan </div>'));
        }
    }

    public function update($id=null) {
        if($this->request->getMethod() !== 'POST') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        if($this->angsuranModel->update($id)) {
            return $this->response->setJSON(array('ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil diubah </div>'));
        } else {
            return $this->response->setJSON(array('ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i>Maaf, Data gagal diubah </div>'));
        }
    }

    public function delete() {
        if($this->request->getMethod() !== 'POST') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $id = $this->request->getPost('id');
        $master_id = $this->request->getPost('master_id');
        if($this->angsuranModel->delete($id, $master_id)) {
            return $this->response->setJSON(array('ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil dihapus </div>'));
        } else {
            return $this->response->setJSON(array('ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Maaf, Anda harus hapus data sebelumnya </div>'));
        }
    }

    public function get_ags_ke($master_id) {
        $id_bayar = intval($this->request->getPost('id_bayar'));
        if($id_bayar > 0) {
            $data_bayar = $this->generalModel->get_data_pembayaran_by_id($id_bayar);
            if($data_bayar) {
                $ags_ke = $data_bayar->angsuran_ke;
            } else {
                $ags_ke = 1;
            }
        } else {
            $ags_ke = $this->generalModel->get_record_bayar($master_id) + 1;
        }

        $row_pinjam = $this->generalModel->get_data_pinjam($master_id);
        if (!$row_pinjam) {
            return $this->response->setJSON([]);
        }
        $lama_ags = $row_pinjam->lama_angsuran;
        $status_lunas = $row_pinjam->lunas;
        $sisa_ags = $lama_ags - $ags_ke;
        $jml_pinjaman = $row_pinjam->lama_angsuran * $row_pinjam->ags_per_bulan;

        $denda = $this->generalModel->get_jml_denda($master_id);
        $jml_denda_num = ($denda->total_denda ?? 0) * 1;
        
        $dibayar = $this->generalModel->get_jml_bayar($master_id);
        $sudah_bayar = ($dibayar->total ?? 0) * 1;

        $sisa = $row_pinjam->ags_per_bulan * $sisa_ags;
        $sisa_tagihan = number_format(nsi_round($sisa));
        $sisa_pembayaran = $sisa + $jml_denda_num;

        $sisa_ags_det = $row_pinjam->lama_angsuran - ($ags_ke - 1);
        $sudah_bayar_det = number_format(nsi_round($sudah_bayar));
        $sisa_tagihan_num = ($jml_pinjaman - $sudah_bayar);
        $sisa_tagihan_det = number_format(nsi_round($sisa_tagihan_num));
        $jml_denda_det = number_format(nsi_round($jml_denda_num));
        $total_bayar_det = number_format(nsi_round($sisa_tagihan_num + $jml_denda_num));
        $total_tagihan = number_format(nsi_round($sisa_tagihan_num + $jml_denda_num));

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
            }
        }

        $data = array(
            'ags_ke' => ($ags_ke > $lama_ags) ? 0 : $ags_ke,
            'sisa_ags' => $sisa_ags,
            'sisa_tagihan' => $sisa_tagihan,
            'denda' => $denda_val,
            'sisa_pembayaran' => $sisa_pembayaran,
            'sisa_ags_det' => $sisa_ags_det,
            'sudah_bayar_det' => $sudah_bayar_det,
            'sisa_tagihan_det' => $sisa_tagihan_det,
            'jml_denda_det' => $jml_denda_det,
            'total_bayar_det' => $total_bayar_det,
            'status_lunas' => $status_lunas,
            'total_tagihan' => $total_tagihan,
            'denda_semua' => $denda_semua
        );
        return $this->response->setJSON($data);
    }

    public function cek_sebelum_update() {
        $id_bayar = $this->request->getPost('id_bayar');
        $master_id = $this->request->getPost('master_id');
        
        $db = \Config\Database::connect();
        
        $row_akhir = $db->table('tbl_pinjaman_d')
                       ->selectMax('id', 'id_akhir')
                       ->where('pinjam_id', $master_id)
                       ->get()
                       ->getRow();

        $out = array('success' => '0');

        if(!$row_akhir || $row_akhir->id_akhir != $id_bayar) {
            $out = array('success' => '0');
        } else {
            $row_header = $db->table('v_hitung_pinjaman')
                             ->select('lama_angsuran, tagihan')
                             ->where('id', $master_id)
                             ->get()
                             ->getRow();

            $row_bayar = $db->table('tbl_pinjaman_d')
                            ->selectSum('jumlah_bayar', 'jumlah_bayar')
                            ->where('pinjam_id', $master_id)
                            ->get()
                            ->getRow();

            $num_row_bayar = $db->table('tbl_pinjaman_d')
                                ->where('pinjam_id', $master_id)
                                ->countAllResults();            

            $sisa_tagihan_val = ($row_header->tagihan ?? 0) - ($row_bayar->jumlah_bayar ?? 0);
            $sisa_tagihan = number_format($sisa_tagihan_val);
            if($sisa_tagihan_val <= 0 ) {
                $sisa_tagihan = 0;
            }
            $out = array('success' => '1', 'sisa_ags' => (($row_header->lama_angsuran ?? 0) - $num_row_bayar), 'sisa_tagihan' => $sisa_tagihan);
        }
        return $this->response->setJSON($out);
    }
}
