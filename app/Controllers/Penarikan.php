<?php

namespace App\Controllers;

use App\Models\PenarikanModel;
use App\Models\GeneralModel;
use App\Models\LapKasAnggotaModel;

class Penarikan extends BaseController
{
    protected $penarikanModel;
    protected $generalModel;
    protected $lapKasAnggotaModel;

    public function __construct()
    {
        $this->penarikanModel = new PenarikanModel();
        $this->generalModel = new GeneralModel();
        $this->lapKasAnggotaModel = new LapKasAnggotaModel();
    }

    public function index()
    {
        $this->data['judul_browser'] = 'Transaksi';
        $this->data['judul_utama'] = 'Transaksi';
        $this->data['judul_sub'] = 'Penarikan Tunai';

        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/default/easyui.css';
        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/icon.css';
        $this->data['js_files'][] = base_url() . 'assets/easyui/jquery.easyui.min.js';

        //include tanggal
        $this->data['css_files'][] = base_url() . 'assets/extra/bootstrap_date_time/css/bootstrap-datetimepicker.min.css';
        $this->data['js_files'][] = base_url() . 'assets/extra/bootstrap_date_time/js/bootstrap-datetimepicker.min.js';
        $this->data['js_files'][] = base_url() . 'assets/extra/bootstrap_date_time/js/locales/bootstrap-datetimepicker.id.js';

        //include datarange
        $this->data['css_files'][] = base_url() . 'assets/theme_admin/css/daterangepicker/daterangepicker-bs3.css';
        $this->data['js_files'][] = base_url() . 'assets/theme_admin/js/plugins/daterangepicker/daterangepicker.js';

        //number_format
        $this->data['js_files'][] = base_url() . 'assets/extra/fungsi/number_format.js';
        
        //panggil data
        $this->data['kas_id'] = $this->penarikanModel->get_data_kas();
        $this->data['jenis_id'] = $this->generalModel->get_id_simpanan();

        $this->data['isi'] = view('penarikan_list_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function listAnggota()
    {
        $q = $this->request->getPost('q') ?? '';
        $data = $this->generalModel->get_data_anggota_ajax($q);
        $i = 0;
        $rows = []; 
        foreach ($data['data'] as $r) {
            if ($r->file_pic == '') {
                $rows[$i]['photo'] = '<img src="' . base_url() . 'assets/theme_admin/img/photo.jpg" alt="default" width="30" height="40" />';
            } else {
                $rows[$i]['photo'] = '<img src="' . base_url() . 'uploads/anggota/' . $r->file_pic . '" alt="Foto" width="30" height="40" />';
            }
            $rows[$i]['id'] = $r->id;
            $rows[$i]['kode_anggota'] = 'AG' . sprintf('%04d', $r->id) . '<br>' . $r->identitas;
            $rows[$i]['nama'] = $r->nama;
            $rows[$i]['kota'] = $r->kota . '<br>' . $r->departement;        
            $i++;
        }
        
        $result = ['total' => $data['count'], 'rows' => $rows];
        return $this->response->setJSON($result);
    }

    public function getAnggotaById()
    {
        $id = $this->request->getPost('anggota_id') ?? '';
        $r = $this->generalModel->get_data_anggota($id);
        $out = '';
        $photo_w = 3 * 30;
        $photo_h = 4 * 30;
        if ($r) {
            if ($r->file_pic == '') {
                $out = '<img src="' . base_url() . 'assets/theme_admin/img/photo.jpg" alt="default" width="' . $photo_w . '" height="' . $photo_h . '" />'
                . '<br> ID : ' . 'AG' . sprintf('%04d', $r->id) . '';
            } else {
                $out = '<img src="' . base_url() . 'uploads/anggota/' . $r->file_pic . '" alt="Foto" width="' . $photo_w . '" height="' . $photo_h . '" />'
                . '<br> ID : ' . 'AG' . sprintf('%04d', $r->id) . '';
            }
        }
        return $out;
    }

    public function getJmlTabungan()
    {
        $id = $this->request->getPost('anggota_id') ?? '';
        $jml = $this->penarikanModel->get_jml_simpanan($id);
        $jml_tabungan = $jml ? $jml->total : 0;
        return $jml_tabungan;
    }

    public function ajaxList()
    {
        $offset = $this->request->getPost('page') ? intval($this->request->getPost('page')) : 1;
        $limit = $this->request->getPost('rows') ? intval($this->request->getPost('rows')) : 10;
        $sort = $this->request->getPost('sort') ?? 'tgl_transaksi';
        $order = $this->request->getPost('order') ?? 'desc';
        
        $kode_transaksi = $this->request->getPost('kode_transaksi') ?? '';
        $cari_simpanan = $this->request->getPost('cari_simpanan') ?? '';
        $tgl_dari = $this->request->getPost('tgl_dari') ?? '';
        $tgl_sampai = $this->request->getPost('tgl_sampai') ?? '';
        
        $search = [
            'kode_transaksi' => $kode_transaksi, 
            'cari_simpanan'  => $cari_simpanan,
            'tgl_dari'       => $tgl_dari, 
            'tgl_sampai'     => $tgl_sampai
        ];
        
        $offset = ($offset - 1) * $limit;
        $data = $this->penarikanModel->get_data_transaksi_ajax($offset, $limit, $search, $sort, $order);
        $i = 0;
        $rows = []; 
        foreach ($data['data'] as $r) {
            $tgl_bayar = explode(' ', $r->tgl_transaksi);
            $txt_tanggal = jin_date_ina($tgl_bayar[0]);
            $txt_tanggal .= ' - ' . substr($tgl_bayar[1], 0, 5);        

            $anggota = $this->generalModel->get_data_anggota($r->anggota_id);  
            $nama_simpanan = $this->generalModel->get_jns_simpanan($r->jenis_id);  

            $rows[$i]['id'] = $r->id;
            $rows[$i]['id_txt'] = 'TRK' . sprintf('%05d', $r->id) . '';
            $rows[$i]['tgl_transaksi'] = $r->tgl_transaksi;
            $rows[$i]['tgl_transaksi_txt'] = $txt_tanggal;
            $rows[$i]['anggota_id'] = $r->anggota_id;
            $rows[$i]['anggota_id_txt'] = $anggota ? $anggota->identitas : '';
            $rows[$i]['nama'] = $anggota ? $anggota->nama : '';
            $rows[$i]['departement'] = $anggota ? $anggota->departement : '';
            $rows[$i]['jenis_id'] = $r->jenis_id;
            $rows[$i]['jenis_id_txt'] = $nama_simpanan ? $nama_simpanan->jns_simpan : '';
            $rows[$i]['jumlah'] = number_format($r->jumlah);
            $rows[$i]['ket'] = $r->keterangan;
            $rows[$i]['user'] = $r->user_name;
            $rows[$i]['kas_id'] = $r->kas_id;
            $rows[$i]['nama_penyetor'] = $r->nama_penyetor;
            $rows[$i]['no_identitas'] = $r->no_identitas;
            $rows[$i]['alamat'] = $r->alamat;
            $rows[$i]['nota'] = '<p></p><p><a href="' . site_url('cetak_penarikan') . '/cetak/' . $r->id . '" title="Cetak Bukti Transaksi" target="_blank"> <i class="glyphicon glyphicon-print"></i> Nota </a></p>';
            $i++;
        }
        
        $result = ['total' => $data['count'], 'rows' => $rows];
        return $this->response->setJSON($result);
    }

    public function getJenisSimpanan()
    {
        $jenis_id = $this->request->getPost('jenis_id');
        $anggota_id = $this->request->getPost('anggota_id');
        $tot_simpn = $this->lapKasAnggotaModel->get_jml_simpanan($jenis_id, $anggota_id);
        $tot_tarik = $this->lapKasAnggotaModel->get_jml_penarikan($jenis_id, $anggota_id);
        
        $simpan_total = $tot_simpn ? (double)$tot_simpn->jml_total : 0.0;
        $tarik_total = $tot_tarik ? (double)$tot_tarik->jml_total : 0.0;
        
        return number_format($simpan_total - $tarik_total);
    }

    public function create()
    {
        if ($this->penarikanModel->create()) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil disimpan </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Gagal menyimpan data, pastikan nilai lebih dari <strong>0 (NOL)</strong>. </div>']);
        }
    }

    public function update($id = null)
    {
        if ($this->penarikanModel->update_transaksi($id)) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil diubah </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Data Gagal Diubah, pastikan nilai lebih dari <strong>0 (NOL)</strong>. </div>']);
        }
    }

    public function delete()
    {
        $id = intval($this->request->getPost('id'));
        if ($this->penarikanModel->delete_transaksi($id)) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil dihapus </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Maaf, Data gagal dihapus </div>']);
        }
    }

    public function cetakLaporan()
    {
        $penarikan = $this->penarikanModel->lap_data_penarikan();
        if ($penarikan == false) {
            return 'DATA KOSONG<br>Pastikan Filter Tanggal dengan benar.';
        }

        $tgl_dari = $this->request->getVar('tgl_dari'); 
        $tgl_sampai = $this->request->getVar('tgl_sampai'); 

        $pdf = new \App\Libraries\Pdf('L', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->set_nsi_header(true);
        $pdf->AddPage('L');
        
        $html = '
        <style>
            .h_tengah {text-align: center;}
            .h_kiri {text-align: left;}
            .h_kanan {text-align: right;}
            .txt_judul {font-size: 12pt; font-weight: bold; padding-bottom: 12px;}
            .header_kolom {background-color: #cccccc; text-align: center; font-weight: bold;}
            .txt_content {font-size: 10pt; font-style: arial;}
        </style>
        ' . $pdf->nsi_box('<span class="txt_judul">Laporan Data Penarikan Simpanan <br></span><span> Periode ' . jin_date_ina($tgl_dari) . ' - ' . jin_date_ina($tgl_sampai) . '</span> ', '100%', '0', '1', '0', 'center') . '
        <table width="100%" cellspacing="0" cellpadding="3" border="1" style="border-collapse: collapse;">
            <tr class="header_kolom">
                <th class="h_tengah" style="width:5%;" > No. </th>
                <th class="h_tengah" style="width:8%;"> No Transaksi</th>
                <th class="h_tengah" style="width:7%;"> Tanggal </th>
                <th class="h_tengah" style="width:25%;"> Nama Anggota </th>
                <th class="h_tengah" style="width:13%;"> Dept </th>
                <th class="h_tengah" style="width:18%;"> Jenis Simpanan </th>
                <th class="h_tengah" style="width:13%;"> Jumlah  </th>
                <th class="h_tengah" style="width:10%;"> User </th>
            </tr>';

        $no = 1;
        $jml_penarikan = 0;
        foreach ($penarikan as $row) {
            $anggota = $this->penarikanModel->get_data_anggota($row->anggota_id);
            $jns_simpan = $this->penarikanModel->get_jenis_simpan($row->jenis_id);

            $tgl_bayar = explode(' ', $row->tgl_transaksi);
            $txt_tanggal = jin_date_ina($tgl_bayar[0], 'p');
            $jml_penarikan += $row->jumlah;

            $html .= '
            <tr>
                <td class="h_tengah" >' . $no++ . '</td>
                <td class="h_tengah"> ' . 'TRK' . sprintf('%05d', $row->id) . '</td>
                <td class="h_tengah"> ' . $txt_tanggal . '</td>
                <td class="h_kiri"> ' . ($anggota ? ($anggota->identitas . ' - ' . $anggota->nama) : '') . '</td>
                <td> ' . ($anggota ? $anggota->departement : '') . '</td>
                <td> ' . ($jns_simpan ? $jns_simpan->jns_simpan : '') . '</td>
                <td class="h_kanan"> ' . number_format($row->jumlah) . '</td>
                <td> ' . $row->user_name . '</td>
            </tr>';
        }
        $html .= '
        <tr>
            <td colspan="6" class="h_tengah"><strong> Jumlah Total </strong></td>
            <td class="h_kanan"> ' . number_format($jml_penarikan) . '</td>
            <td></td>
        </tr>
        </table>';
        
        $pdf->nsi_html($html);
        $this->response->setHeader('Content-Type', 'application/pdf');
        $pdf->Output('trans_sk' . date('Ymd_His') . '.pdf', 'I');
    }
}
