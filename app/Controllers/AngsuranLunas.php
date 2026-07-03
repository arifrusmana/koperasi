<?php

namespace App\Controllers;

use App\Models\AngsuranLunasModel;
use App\Models\GeneralModel;
use App\Models\BungaModel;

class AngsuranLunas extends BaseController {
    protected $angsuranLunasModel;
    protected $generalModel;
    protected $bungaModel;

    public function __construct() {
        $this->angsuranLunasModel = new AngsuranLunasModel();
        $this->generalModel = new GeneralModel();
        $this->bungaModel = new BungaModel();
        helper(['fungsi_helper']);
    }

    public function index($master_id = NULL) {
        if($master_id == NULL) {
            return redirect()->to(site_url('angsuran'));
        }

        $this->data['judul_browser'] = 'Bayar Pelunasan';
        $this->data['judul_utama'] = 'Bayar Pelunasan';
        $this->data['judul_sub'] = 'Kode Pinjam  TPJ' . sprintf('%05d', $master_id) . '';

        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/default/easyui.css';
        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/icon.css';
        $this->data['js_files'][] = base_url() . 'assets/easyui/jquery.easyui.min.js';

        #include tanggal
        $this->data['css_files'][] = base_url() . 'assets/extra/bootstrap_date_time/css/bootstrap-datetimepicker.min.css';
        $this->data['js_files'][] = base_url() . 'assets/extra/bootstrap_date_time/js/bootstrap-datetimepicker.min.js';
        $this->data['js_files'][] = base_url() . 'assets/extra/bootstrap_date_time/js/locales/bootstrap-datetimepicker.id.js';
        
        #include serch tanggal
        $this->data['css_files'][] = base_url() . 'assets/theme_admin/css/daterangepicker/daterangepicker-bs3.css';
        $this->data['js_files'][] = base_url() . 'assets/theme_admin/js/plugins/daterangepicker/daterangepicker.js';

        //number_format
        $this->data['js_files'][] = base_url() . 'assets/extra/fungsi/number_format.js';

        $this->data['master_id'] = $master_id;
        $row_pinjam = $this->generalModel->get_data_pinjam ($master_id);
        $this->data['row_pinjam'] = $row_pinjam; 
        if ($row_pinjam) {
            $this->data['data_anggota'] = $this->generalModel->get_data_anggota ($row_pinjam->anggota_id);
        } else {
            $this->data['data_anggota'] = null;
        }
        $this->data['kas_id'] = $this->angsuranLunasModel->get_data_kas();

        $this->data['hitung_denda'] = $this->generalModel->get_jml_denda($master_id);
        $this->data['hitung_dibayar'] = $this->generalModel->get_jml_bayar($master_id);
        $this->data['sisa_ags'] = $this->generalModel->get_record_bayar($master_id);

        $this->data['isi'] = view('angsuran_lunas_list_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function ajaxList($id = NULL) {
        if($id == NULL) {
            return redirect()->to(site_url('angsuran'));
        }
        
        $offset = $this->request->getPost('page') ? intval($this->request->getPost('page')) : 1;
        $limit = $this->request->getPost('rows') ? intval($this->request->getPost('rows')) : 10;
        $sort = $this->request->getPost('sort') ?? 'tgl_bayar';
        $order = $this->request->getPost('order') ?? 'desc';
        
        $kode_transaksi = $this->request->getPost('kode_transaksi') ?? '';
        $tgl_dari = $this->request->getPost('tgl_dari') ?? '';
        $tgl_sampai = $this->request->getPost('tgl_sampai') ?? '';
        
        $search = array(
            'kode_transaksi' => $kode_transaksi, 
            'tgl_dari' => $tgl_dari, 
            'tgl_sampai' => $tgl_sampai,
            'pelunasan' => true
        );
        $offset = ($offset-1)*$limit;
        $data = $this->angsuranLunasModel->get_data_transaksi_ajax($offset, $limit, $search, $sort, $order, $id);
        $i = 0;
        $rows = array(); 

        foreach ($data['data'] as $r) {
            $tgl_bayar1 = explode(' ', $r->tgl_bayar);
            $txt_tanggal = jin_date_ina($tgl_bayar1[0]);
            if (isset($tgl_bayar1[1])) {
                $txt_tanggal .= ' - ' . substr($tgl_bayar1[1], 0, 5);    
            }

            $rows[$i]['id'] = $r->id;
            $rows[$i]['id_txt'] ='TBY' . sprintf('%05d', $r->id) . '';
            $rows[$i]['tgl_bayar'] = $r->tgl_bayar;
            $rows[$i]['tgl_bayar_txt'] = $txt_tanggal;
            $rows[$i]['pinjam_id'] = $r->pinjam_id;
            $rows[$i]['jumlah_bayar'] = number_format($r->jumlah_bayar);
            $rows[$i]['ket_bayar'] = $r->ket_bayar;
            $rows[$i]['kas_id'] = $r->kas_id;
            $rows[$i]['user'] = $r->user_name;
            $rows[$i]['nota'] = '<p></p><p>
            <a href="'.site_url('cetak_lunas').'/cetak/' . $r->id . '"  title="Cetak Bukti Transaksi" target="_blank"> <i class="glyphicon glyphicon-print"></i> Nota </a></p>';
            $i++;
        }
        $result = array('total'=>$data['count'],'rows'=>$rows);
        return $this->response->setJSON($result);
    }

    public function create(){
        if($this->request->getMethod() !== 'POST') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        if($this->angsuranLunasModel->create()){
            return $this->response->setJSON(array('ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil disimpan </div>'));
        }else{
            return $this->response->setJSON(array('ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Gagal menyimpan data, pastikan nilai lebih dari <strong>0 (NOL)</strong>. </div>'));
        }
    }

    public function update($id=null, $master_id=null){
        if($this->request->getMethod() !== 'POST') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        if($this->angsuranLunasModel->update($id, $master_id)) {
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
        if($this->angsuranLunasModel->delete($id, $master_id)) {
            return $this->response->setJSON(array('ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil dihapus </div>'));
        } else {
            return $this->response->setJSON(array('ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Maaf, Anda harus hapus data sebelumnya </div>'));
        }
    }
}
