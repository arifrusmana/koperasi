<?php

namespace App\Controllers;

use App\Models\PinjamanModel;
use App\Models\GeneralModel;

class Pinjaman extends BaseController {
    protected $pinjamanModel;
    protected $generalModel;

    public function __construct() {
        $this->pinjamanModel = new PinjamanModel();
        $this->generalModel = new GeneralModel();
        helper(['fungsi_helper']);
    }

    public function index() {
        $this->data['judul_browser'] = 'Pinjaman';
        $this->data['judul_utama'] = 'Pinjaman';
        $this->data['judul_sub'] = 'Pinjaman';

        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/default/easyui.css';
        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/icon.css';
        $this->data['js_files'][] = base_url() . 'assets/easyui/jquery.easyui.min.js';

        #include tanggal
        $this->data['css_files'][] = base_url() . 'assets/extra/bootstrap_date_time/css/bootstrap-datetimepicker.min.css';
        $this->data['js_files'][] = base_url() . 'assets/extra/bootstrap_date_time/js/bootstrap-datetimepicker.min.js';
        $this->data['js_files'][] = base_url() . 'assets/extra/bootstrap_date_time/js/locales/bootstrap-datetimepicker.id.js';
        
        #include daterange
        $this->data['css_files'][] = base_url() . 'assets/theme_admin/css/daterangepicker/daterangepicker-bs3.css';
        $this->data['js_files'][] = base_url() . 'assets/theme_admin/js/plugins/daterangepicker/daterangepicker.js';

        //number_format
        $this->data['js_files'][] = base_url() . 'assets/extra/fungsi/number_format.js';

        $this->data['kas_id'] = $this->pinjamanModel->get_data_kas();
        $this->data['jenis_ags'] = $this->pinjamanModel->get_data_angsuran();
        $this->data['suku_bunga'] = $this->pinjamanModel->get_data_bunga();
        $this->data['biaya'] = $this->pinjamanModel->get_biaya_adm();

        $this->data['barang_id'] = $this->pinjamanModel->get_id_barang();

        $this->data['isi'] = view('pinjaman_list_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function listAnggota() {
        $q = $this->request->getPost('q') ?? '';
        $data = $this->generalModel->get_data_anggota_ajax($q);
        $i = 0;
        $rows = array(); 
        foreach ($data['data'] as $r) {
            if(empty($r->file_pic)) {
                $rows[$i]['photo'] = '<img src="'.base_url().'assets/theme_admin/img/photo.jpg" alt="default" width="30" height="40" />';
            } else {
                $rows[$i]['photo'] = '<img src="'.base_url().'uploads/anggota/' . $r->file_pic . '" alt="Foto" width="30" height="40" />';
            }
            $rows[$i]['id'] = $r->id;
            $rows[$i]['kode_anggota'] = 'AG'.sprintf('%04d', $r->id) . '<br>' . $r->identitas;
            $rows[$i]['nama'] = $r->nama;
            $rows[$i]['kota'] = $r->kota. '<br>' . $r->departement;        
            $i++;
        }
        $result = array('total'=>$data['count'],'rows'=>$rows);
        return $this->response->setJSON($result);
    }

    public function getAnggotaById() {
        $id = $this->request->getPost('anggota_id') ?? '';
        $r = $this->generalModel->get_data_anggota($id);
        $out = '';
        $photo_w = 3 * 30;
        $photo_h = 4 * 30;
        if(!$r || empty($r->file_pic)) {
            $out ='<img src="'.base_url().'assets/theme_admin/img/photo.jpg" alt="default" width="'.$photo_w.'" height="'.$photo_h.'" />'
            .'<br> ID : '.'AG' . sprintf('%04d', $id) . '';
        } else {
            $out = '<img src="'.base_url().'uploads/anggota/' . $r->file_pic . '" alt="Foto" width="'.$photo_w.'" height="'.$photo_h.'" />'
            .'<br> ID : '.'AG' . sprintf('%04d', $r->id) . '';
        }
        return $this->response->setBody($out);
    }

    public function ajaxList() {
        $offset = $this->request->getPost('page') ? intval($this->request->getPost('page')) : 1;
        $limit = $this->request->getPost('rows') ? intval($this->request->getPost('rows')) : 10;
        $sort = $this->request->getPost('sort') ?? 'tgl_pinjam';
        $order = $this->request->getPost('order') ?? 'desc';
        
        $kode_transaksi = $this->request->getPost('kode_transaksi') ?? '';
        $cari_status = $this->request->getPost('cari_status') ?? '';
        $cari_nama = $this->request->getPost('cari_nama') ?? '';
        $tgl_dari = $this->request->getPost('tgl_dari') ?? '';
        $tgl_sampai = $this->request->getPost('tgl_sampai') ?? '';
        
        $search = array(
            'kode_transaksi' => $kode_transaksi, 
            'cari_status' => $cari_status,
            'cari_nama' => $cari_nama,
            'tgl_dari' => $tgl_dari, 
            'tgl_sampai' => $tgl_sampai
        );
        $offset = ($offset-1)*$limit;
        $data = $this->pinjamanModel->get_data_transaksi_ajax($offset, $limit, $search, $sort, $order);
        $i = 0;
        $rows = array(); 
        foreach ($data['data'] as $r) {
            $tgl_bayar = explode(' ', $r->tgl_pinjam);
            $txt_tanggal = jin_date_ina($tgl_bayar[0],'p');
            if (isset($tgl_bayar[1])) {
                $txt_tanggal .= ' - ' . substr($tgl_bayar[1], 0, 5);        
            }

            $barang = $this->pinjamanModel->get_data_barang($r->barang_id);   
            $anggota = $this->generalModel->get_data_anggota($r->anggota_id);   
            $jml_bayar = $this->generalModel->get_jml_bayar($r->id); 
            $jml_denda = $this->generalModel->get_jml_denda($r->id); 
            $total_tagihan = $r->tagihan + ($jml_denda->total_denda ?? 0);
            $sisa_tagihan = $total_tagihan - ($jml_bayar->total ?? 0);

            $sisa_angsur = 0;
            if($r->lunas == 'Belum') {
                $sisa_angsur = $r->lama_angsuran - $r->bln_sudah_angsur;
            }

            $nm_barang = $barang ? $barang->nm_barang : '-';
            $harga_barang = $barang ? $barang->harga : 0;

            $rows[$i]['id'] = $r->id;
            $rows[$i]['id_txt'] = 'PJ' . sprintf('%05d', $r->id) . '';
            $rows[$i]['tgl_pinjam'] = $r->tgl_pinjam;
            $rows[$i]['tgl_pinjam_txt'] = $txt_tanggal;
            $rows[$i]['anggota_id'] = $r->anggota_id;
            $rows[$i]['anggota_id_txt'] = ($anggota->identitas ?? '') . ' <br>' . ($anggota->nama ?? '') . ' <br>' . ($anggota->departement ?? '');
            $rows[$i]['barang_id'] = $r->barang_id;
            $rows[$i]['lama_angsuran'] = $r->lama_angsuran;
            $rows[$i]['lama_angsuran_txt'] = $r->lama_angsuran.' Bulan';
            $rows[$i]['bunga'] = $r->bunga;
            $rows[$i]['bunga_txt'] = $r->bunga;
            $rows[$i]['biaya_adm'] = $r->biaya_adm;
            $rows[$i]['biaya_adm_txt'] = $r->biaya_adm;
            $rows[$i]['jumlah'] = number_format(nsi_round($r->jumlah));
            $rows[$i]['hitungan'] = '<table>
                        <tr>
                            <td width="100px" align="left">Nama Barang</td> 
                            <td width="10px" align="center"> : </td>
                            <td width="75px" align="left">'.$nm_barang.'</td>
                        </tr>
                        <tr>
                            <td width="100px" align="left">Harga Barang</td> 
                            <td width="10px" align="center"> : </td>
                            <td width="75px" align="right">'.number_format($r->jumlah) .'</td>
                        </tr>
                        <tr>
                            <td width="100px" align="left">Lama Angsuran</td> 
                            <td width="10px" align="center"> : </td>
                            <td width="75px" align="right">'.$r->lama_angsuran.' Bulan</td>
                        </tr>
                        <tr>
                            <td width="100px" align="left">Pokok Angsuran</td> 
                            <td width="10px" align="center"> : </td>
                            <td width="75px" align="right">'.number_format($r->pokok_angsuran) .'</td>
                        </tr>
                        <tr>
                            <td width="100px" align="left">Bunga Pinjaman</td> 
                            <td width="10px" align="center"> : </td>
                            <td width="75px" align="right">'.number_format(nsi_round($r->bunga_pinjaman)).'</td>
                        </tr>
                        <tr>
                            <td width="100px" align="left">Biaya Admin</td> 
                            <td width="10px" align="center"> : </td>
                            <td width="75px" align="right">'.number_format($r->biaya_adm) .'</td>
                        </tr>
                        </table>';
            $rows[$i]['tagihan'] = '<table>
                        <tr>
                            <td width="100px" align="left">Jumlah Angsuran</td> 
                            <td width="10px" align="center"> : </td>
                            <td width="75px" align="right">'.number_format(nsi_round($r->ags_per_bulan)).
                            '</td>
                        </tr>
                        <tr>
                            <td width="100px" align="left">Jumlah Denda</td> 
                            <td width="10px" align="center"> : </td>
                            <td width="75px" align="right">'.number_format(nsi_round($jml_denda->total_denda ?? 0)).'</td>
                        </tr>
                        <tr>
                            <td width="100px" align="left">Total Tagihan</td> 
                            <td width="10px" align="center"> : </td>
                            <td width="75px" align="right">'.number_format(nsi_round($total_tagihan)).'</td>
                        </tr>
                        <tr>
                            <td width="100px" align="left">Sudah Dibayar</td> 
                            <td width="10px" align="center"> : </td>
                            <td width="75px" align="right">'.number_format(nsi_round($jml_bayar->total ?? 0)).'</td>
                        </tr>
                        <tr>
                            <td width="100px" align="left">Sisa Angsuran</td> 
                            <td width="10px" align="center"> : </td>
                            <td width="75px" align="right">'.$sisa_angsur.
                            '</td>
                        </tr>                        
                        <tr>
                            <td width="100px" align="left">Sisa Tagihan</td> 
                            <td width="10px" align="center"> : </td>
                            <td width="75px" align="right">'.number_format(nsi_round($sisa_tagihan)).'</td>
                        </tr>
                        </table>';
            $rows[$i]['lunas'] = $r->lunas;
            $rows[$i]['user'] = $r->user_name;
            $rows[$i]['ket'] = $r->keterangan;
            $rows[$i]['kas_id'] = $r->kas_id;
            $rows[$i]['detail'] ='<a href="'.site_url('angsuran_detail').'/index/' . $r->id . '" title="Detail"> <i class="fa fa-search"></i> Detail </a>
                &nbsp;
                <a href="'.site_url('cetak_pinjaman').'/cetak/' . $r->id . '"  title="Cetak Bukti Transaksi" target="_blank"> <i class="glyphicon glyphicon-print"></i> Nota </a>';
            $i++;
        }
        $result = array('total'=>$data['count'],'rows'=>$rows);
        return $this->response->setJSON($result);
    }

    public function getJenisBarang() {
        $id = $this->request->getPost('barang_id');
        $jenis_barang = $this->pinjamanModel->get_id_barang();
        foreach ($jenis_barang as $row) {
            if($row->id == $id) {
                return $this->response->setBody(number_format($row->harga));
            }
        }
        return $this->response->setBody('0');
    }

    public function create(){
        if($this->request->getMethod() !== 'POST') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        if($this->pinjamanModel->create()){
            return $this->response->setJSON(array('ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil disimpan </div>'));
        } else {
            return $this->response->setJSON(array('ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Gagal menyimpan data, pastikan nilai lebih dari <strong>0 (NOL)</strong>. </div>'));
        }
    }

    public function update($id=null) {
        if($this->request->getMethod() !== 'POST') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        if($this->pinjamanModel->update($id)) {
            return $this->response->setJSON(array('ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil diubah </div>'));
        } else {
            return $this->response->setJSON(array('ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i>  Maaf, Data gagal diubah </div>'));
        }    
    }

    public function delete() {
        if($this->request->getMethod() !== 'POST') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $id = intval($this->request->getPost('id'));
        if($this->pinjamanModel->delete($id)) {
            return $this->response->setJSON(array('ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil dihapus </div>'));
        } else {
            return $this->response->setJSON(array('ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Maaf, Data gagal dihapus </div>'));
        }
    }
}
