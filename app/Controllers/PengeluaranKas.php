<?php

namespace App\Controllers;

use App\Models\PengeluaranModel;
use App\Models\PemasukanModel;

class PengeluaranKas extends BaseController
{
    protected $pengeluaranModel;
    protected $pemasukanModel;

    public function __construct()
    {
        $this->pengeluaranModel = new PengeluaranModel();
        $this->pemasukanModel = new PemasukanModel();
    }

    public function index()
    {
        $this->data['judul_browser'] = 'Transaksi';
        $this->data['judul_utama'] = 'Transaksi';
        $this->data['judul_sub'] = 'Pengeluaran Kas Tunai';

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

        $this->data['kas_id'] = $this->pengeluaranModel->get_data_kas();
        $this->data['akun_id'] = $this->pengeluaranModel->get_data_akun();

        $this->data['isi'] = view('pengeluaran_list_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function ajaxList()
    {
        $offset = $this->request->getPost('page') ? intval($this->request->getPost('page')) : 1;
        $limit = $this->request->getPost('rows') ? intval($this->request->getPost('rows')) : 10;
        $sort = $this->request->getPost('sort') ?? 'tgl_catat';
        $order = $this->request->getPost('order') ?? 'desc';
        
        $kode_transaksi = $this->request->getPost('kode_transaksi') ?? '';
        $tgl_dari = $this->request->getPost('tgl_dari') ?? '';
        $tgl_sampai = $this->request->getPost('tgl_sampai') ?? '';
        
        $search = [
            'kode_transaksi' => $kode_transaksi, 
            'tgl_dari'       => $tgl_dari, 
            'tgl_sampai'     => $tgl_sampai
        ];
        
        $offset = ($offset - 1) * $limit;
        $data = $this->pengeluaranModel->get_data_transaksi_ajax($offset, $limit, $search, $sort, $order);
        $i = 0;
        $rows = []; 

        foreach ($data['data'] as $r) {
            $tgl_bayar = explode(' ', $r->tgl_catat);
            $txt_tanggal = jin_date_ina($tgl_bayar[0]);
            $txt_tanggal .= ' - ' . substr($tgl_bayar[1], 0, 5);	

            $nama_kas = $this->pemasukanModel->get_jenis_kas($r->dari_kas_id);	
            $nama_akun = $this->pemasukanModel->get_jenis_akun($r->jns_trans);	

            $rows[$i]['id'] = $r->id;
            $rows[$i]['id_txt'] = 'TKK' . sprintf('%05d', $r->id) . '';
            $rows[$i]['tgl_transaksi'] = $r->tgl_catat;
            $rows[$i]['tgl_transaksi_txt'] = $txt_tanggal;	
            $rows[$i]['ket'] = $r->keterangan;
            $rows[$i]['jumlah'] = number_format($r->jumlah);
            $rows[$i]['user'] = $r->user_name;
            $rows[$i]['kas_id'] = $r->dari_kas_id;
            $rows[$i]['kas_id_txt'] = $nama_kas ? $nama_kas->nama : '';
            $rows[$i]['akun_id_txt'] = $nama_akun ? $nama_akun->jns_trans : '';
            $rows[$i]['akun_id'] = $r->jns_trans;
            $i++;
        }
        
        $result = ['total' => $data['count'], 'rows' => $rows];
        return $this->response->setJSON($result);
    }

    public function create()
    {
        if ($this->pengeluaranModel->create()) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil disimpan </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Gagal menyimpan data, pastikan nilai lebih dari <strong>0 (NOL)</strong>. </div>']);
        }
    }

    public function update($id = null)
    {
        if ($this->pengeluaranModel->update_transaksi($id)) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil diubah </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i>  Maaf, Data gagal diubah, pastikan nilai lebih dari <strong>0 (NOL)</strong>. </div>']);
        }
    }

    public function delete()
    {
        $id = intval($this->request->getPost('id'));
        if ($this->pengeluaranModel->delete_transaksi($id)) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil dihapus </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Maaf, Data gagal dihapus </div>']);
        }
    }

    public function cetakLaporan()
    {
        $pengeluaran = $this->pengeluaranModel->lap_data_pengeluaran();
        if ($pengeluaran == false) {
            return redirect()->to(site_url('pengeluaran_kas'));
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
        ' . $pdf->nsi_box('<span class="txt_judul">Laporan Data Pengeluaran Kas<br></span><span> Periode ' . jin_date_ina($tgl_dari) . ' - ' . jin_date_ina($tgl_sampai) . '</span>', '100%', '0', '1', '0', 'center') . '
        <table width="100%" cellspacing="0" cellpadding="3" border="1" style="border-collapse: collapse;">
            <tr class="header_kolom">
                <th class="h_tengah" style="width:5%;" > No. </th>
                <th class="h_tengah" style="width:10%;"> No Transaksi</th>
                <th class="h_tengah" style="width:15%;"> Tanggal </th>
                <th class="h_tengah" style="width:40%;"> Uraian  </th>
                <th class="h_tengah" style="width:20%;"> Jumlah  </th>
                <th class="h_tengah" style="width:10%;"> User </th>
            </tr>';

        $no = 1;
        $jml_tot = 0;
        foreach ($pengeluaran as $row) {
            $tgl_bayar = explode(' ', $row->tgl_catat);
            $txt_tanggal = jin_date_ina($tgl_bayar[0], 'p');

            $jml_tot += $row->jumlah;

            $html .= '
            <tr>
                <td class="h_tengah" >' . $no++ . '</td>
                <td class="h_tengah"> ' . 'TKK' . sprintf('%05d', $row->id) . '</td>
                <td class="h_tengah"> ' . $txt_tanggal . '</td>
                <td class="h_kiri"> ' . $row->keterangan . '</td>
                <td class="h_kanan"> ' . number_format($row->jumlah) . '</td>
                <td> ' . $row->user_name . '</td>
            </tr>';
        }
        $html .= '
            <tr>
                <td colspan="4" class="h_tengah"><strong> Jumlah Total </strong></td>
                <td class="h_kanan"> <strong>' . number_format($jml_tot) . '</strong></td>
                <td></td>
            </tr>
        </table>';
        
        $pdf->nsi_html($html);
        $this->response->setHeader('Content-Type', 'application/pdf');
        $pdf->Output('trans_k' . date('Ymd_His') . '.pdf', 'I');
    }
}
