<?php

namespace App\Controllers;

use App\Models\GeneralModel;
use App\Models\LapAnggotaModel;
use App\Libraries\Pdf;

class LapAnggota extends BaseController {
    protected $generalModel;
    protected $lapAnggotaModel;

    public function __construct() {
        $this->generalModel = new GeneralModel();
        $this->lapAnggotaModel = new LapAnggotaModel();
        helper(['fungsi_helper']);
    }

    public function index() {
        $this->data['judul_browser'] = 'Laporan';
        $this->data['judul_utama'] = 'Laporan';
        $this->data['judul_sub'] = 'Data Anggota';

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
        $total_rows = $this->lapAnggotaModel->get_jml_data_anggota();
        $pager = \Config\Services::pager();
        $page = $this->request->getVar('page') ? intval($this->request->getVar('page')) : 1;
        $offset = ($page - 1) * $per_page;

        $this->data["data_anggota"] = $this->lapAnggotaModel->get_data_anggota($per_page, $offset) ?: [];
        
        $this->data["halaman"] = $pager->makeLinks($page, $per_page, $total_rows, 'default_full');
        $this->data["offset"] = $offset;

        $this->data["data_jns_simpanan"] = $this->lapAnggotaModel->get_jenis_simpan() ?: [];
        
        $this->data['isi'] = view('lap_anggota_list_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function cetak() {
        $anggota = $this->lapAnggotaModel->lap_data_anggota();
        if($anggota == FALSE) {
            return "DATA KOSONG";
        }

        $pdf = new Pdf('L', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->set_nsi_header(TRUE);
        $pdf->AddPage('L');
        
        $html = '
        <style>
            .h_tengah {text-align: center;}
            .h_kiri {text-align: left;}
            .h_kanan {text-align: right;}
            .txt_judul {font-size: 15pt; font-weight: bold; padding-bottom: 12px;}
            .header_kolom {background-color: #cccccc; text-align: center; font-weight: bold;}
        </style>
        ' . $pdf->nsi_box('<span class="txt_judul">Laporan Data Anggota <br></span>', '100%', '0', '1', '0', 'center') . '
            <table width="100%" cellspacing="0" cellpadding="3" border="1" nobr="true">
                <tr class="header_kolom">
                    <th style="width:4%;" > No. </th>
                    <th style="width:10%;"> ID Anggota </th>
                    <th style="width:25%;"> Nama Anggota </th>
                    <th style="width:3%;"> L/P  </th>
                    <th style="width:8%;"> Jabatan  </th>
                    <th style="width:23%;"> Alamat </th>
                    <th style="width:10%;"> Status Anggota </th>
                    <th style="width:10%;"> Tgl Registrasi </th>
                    <th style="width:7%;"> Photo</th>
                </tr>';
        $no = 1;
        $batas = 1;
        foreach ($anggota as $row) {
            if($batas == 0) {
                $html .= '
                <tr class="header_kolom" pagebreak="true">
                    <th style="width:4%;" > No. </th>
                    <th style="width:10%;"> ID Anggota </th>
                    <th style="width:25%;"> Nama Anggota </th>
                    <th style="width:3%;"> L/P  </th>
                    <th style="width:8%;"> Jabatan  </th>
                    <th style="width:23%;"> Alamat </th>
                    <th style="width:10%;"> Status Anggota </th>
                    <th style="width:10%;"> Tgl Registrasi </th>
                    <th style="width:7%;"> Photo</th>
            </tr>';
            $batas = 1;
            }
            $batas++;

            //photo
            $photo_w = 3 * 7;
            $photo_h = 4 * 7;
            if(empty($row->file_pic)) {
                $photo ='<img src="'.base_url().'assets/theme_admin/img/photo.jpg" alt="default" width="'.$photo_w.'" height="'.$photo_h.'" />';
            } else {
                $photo= '<img src="'.base_url().'uploads/anggota/' . $row->file_pic . '" alt="Foto" width="'.$photo_w.'" height="'.$photo_h.'" />';
            }
            
            //jabatan
            if ($row->jabatan_id == "1") {
                $jabatan = "Pengurus";
            } else {
                $jabatan = "Anggota"; 
            }

            //status
            if ($row->aktif == "Y"){
                $status = "Aktif"; 
            } else {
                $status = "Non-Aktif";
            }

            $tgl_reg  = explode(' ', $row->tgl_daftar);
            $txt_tanggal = jin_date_ina($tgl_reg[0],'p');

            $tgl_lahir = explode(' ', $row->tgl_lahir);
            $txt_lahir = jin_date_ina($tgl_lahir[0],'full');
            
            $html .= '
            <tr nobr="true">
                <td class="h_tengah">'.$no++.' </td>
                <td class="h_tengah">'.$row->identitas.'</td>
                <td class="h_kiri"><b>'.strtoupper($row->nama).'</b><br>'.$row->tmp_lahir.', '.$txt_lahir.'</td>
                <td class="h_tengah">'.$row->jk.'</td>
                <td class="h_tengah">'.$jabatan.'<br>'.$row->departement.'</td>
                <td class="h_left">'.$row->alamat.'<br>Telp. '.$row->notelp.'  </td>
                <td class="h_tengah">'.$status.'</td>
                <td class="h_tengah">'.$txt_tanggal.'</td>
                <td class="h_tengah">'.$photo.'</td>
            </tr>'; 
        }
        $html .= '</table>';
        $pdf->nsi_html($html);
        $pdf->Output('lap_anggota'.date('Ymd_His') . '.pdf', 'I');
        exit();
    } 
}
