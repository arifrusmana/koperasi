<?php

namespace App\Controllers;

use App\Models\GeneralModel;
use App\Models\LapKasAnggotaModel;
use App\Libraries\Pdf;

class LapKasAnggota extends BaseController {
    protected $generalModel;
    protected $lapKasAnggotaModel;

    public function __construct() {
        $this->generalModel = new GeneralModel();
        $this->lapKasAnggotaModel = new LapKasAnggotaModel();
        helper(['fungsi_helper']);
    }

    public function index() {
        $this->data['judul_browser'] = 'Laporan';
        $this->data['judul_utama'] = 'Laporan';
        $this->data['judul_sub'] = 'Data Kas Anggota';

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
        $total_rows = $this->lapKasAnggotaModel->get_jml_data_anggota();
        $anggota_id = $this->request->getVar('anggota_id') ?? '';
        if($anggota_id != '') {
            $total_rows = 1;
        }

        $pager = \Config\Services::pager();
        $page = $this->request->getVar('page') ? intval($this->request->getVar('page')) : 1;
        $offset = ($page - 1) * $per_page;

        $this->data["data_anggota"] = $this->lapKasAnggotaModel->get_data_anggota($per_page, $offset) ?: [];
        $this->data["halaman"] = $pager->makeLinks($page, $per_page, $total_rows, 'default_full');
        $this->data["offset"] = $offset;

        $this->data["data_jns_simpanan"] = $this->lapKasAnggotaModel->get_jenis_simpan() ?: [];
        
        $this->data['isi'] = view('lap_kas_anggota_list_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function cetak_laporan() {
        $anggota = $this->lapKasAnggotaModel->lap_data_anggota();
        $data_jns_simpanan = $this->lapKasAnggotaModel->get_jenis_simpan();

        if(empty($anggota)) {
            return redirect()->to(site_url('lap_kas_anggota'));
        }

        $pdf = new Pdf('L', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->set_nsi_header(TRUE);
        $pdf->AddPage('L');
        
        $html = '';
        $html .= '
            <style>
                .h_tengah {text-align: center;}
                .h_kiri {text-align: left;}
                .h_kanan {text-align: right;}
                .txt_judul {font-size: 15pt; font-weight: bold; padding-bottom: 12px;}
                .header_kolom {background-color: #cccccc; text-align: center; font-weight: bold;}
            </style>
            ' . $pdf->nsi_box('<span class="txt_judul">Laporan Data Kas Anggota <br></span>', '100%', '0', '1', '0', 'center') . '
            <table width="100%" cellspacing="0" cellpadding="3" border="1" nobr="true">
            <tr class="header_kolom">
                <th style="width:3%;" > No </th>
                <th class="header_tengah" style="width:5%;"> Photo</th>
                <th style="width:32%;"> Identitas  </th>
                <th style="width:30%;"> Kas Simpanan </th>
                <th style="width:30%;"> Tagihan Pinjaman </th>
            </tr>';
            
        $no = 1;
        $batas = 1;
        foreach ($anggota as $row) {
            if($batas == 0) {
                $html .= '
                <tr class="header_kolom" pagebreak="false">
                    <th style="width:3%;" > No </th>
                    <th class="header_tengah" style="width:5%;"> Photo</th>
                    <th style="width:32%;"> Identitas  </th>
                    <th style="width:30%;"> Kas Simpanan </th>
                    <th style="width:30%;"> Tagihan Pinjaman </th>
                </tr>';
                $batas = 1;
            }
            $batas++;
            
            //pinjaman
            $pinjaman = $this->lapKasAnggotaModel->get_data_pinjam($row->id);
            $pinjam_id = $pinjaman ? $pinjaman->id : null;

            //denda
            $denda = $this->lapKasAnggotaModel->get_jml_denda($pinjam_id);
            $total_denda = $denda ? ($denda->total_denda ?? 0) : 0;
            $pinjam_tagihan = $pinjaman ? ($pinjaman->tagihan ?? 0) : 0;
            $tagihan = $pinjam_tagihan + $total_denda;
            
            //dibayar
            $dibayar = $this->lapKasAnggotaModel->get_jml_bayar($pinjam_id);
            $total_dibayar = $dibayar ? ($dibayar->total ?? 0) : 0;
            $sisa_tagihan = $tagihan - $total_dibayar;

            //photo
            $photo_w = 3 * 12;
            $photo_h = 4 * 12;
            if(empty($row->file_pic)) {
                $photo ='<img src="'.base_url().'assets/theme_admin/img/photo.jpg" alt="default" width="'.$photo_w.'" height="'.$photo_h.'" />';
            } else {
                $photo= '<img src="'.base_url().'uploads/anggota/' . $row->file_pic . '" alt="Foto" width="'.$photo_w.'" height="'.$photo_h.'" />';
            }

            //jk
            $jk = ($row->jk == "L") ? "Laki-Laki" : "Perempuan"; 

            //jabatan
            $jabatan = ($row->jabatan_id == "1") ? "Pengurus" : "Anggota"; 

            $html .= '
            <tr nobr="true">
                <td class="h_tengah" style="vertical-align: middle ">'.$no++.' </td>
                <td class="h_tengah" style="vertical-align: middle ">'.$photo.'</td>
                <td> 
                <table>
                    <tr>
                        <td><strong> '.$row->nama.'</strong></td>
                    </tr>
                    <tr>
                        <td> '.$row->identitas.' </td>
                    </tr>
                    <tr>
                        <td> '.$jk.' </td>
                    </tr>
                    <tr>
                        <td> '.$jabatan.' - '.$row->departement.'</td>
                    </tr>
                    <tr>
                        <td> '.$row->alamat.' Telp. '.$row->notelp.' </td>
                    </tr>
                </table>
                </td>
                <td> 
                    <table width="100%">';
                    $simpanan_row_total = 0; 
                    foreach ($data_jns_simpanan as $jenis) {
                        $nilai_s = $this->lapKasAnggotaModel->get_jml_simpanan($jenis->id, $row->id);
                        $nilai_p = $this->lapKasAnggotaModel->get_jml_penarikan($jenis->id, $row->id);    
                        $simpanan_row = ($nilai_s->jml_total ?? 0) - ($nilai_p->jml_total ?? 0);
                        $simpanan_row_total += $simpanan_row;
                        $html.=' <tr>
                            <td> '.$jenis->jns_simpan.'</td>
                            <td class="h_kanan"> '. number_format($simpanan_row).'</td>
                        </tr>';
                    }
                    $html.='<tr>
                        <td> <strong>Total Simpanan</strong></td>
                        <td class="h_kanan"><strong> '.number_format($simpanan_row_total).'</strong></td>
                    </tr>
                    </table>
                </td> 
                <td>
                    <table> 
                    <tr>
                        <td> Pokok Pinjaman</td>
                        <td class="h_kanan">'.number_format($pinjaman ? nsi_round($pinjaman->jumlah) : 0).'</td>
                    </tr>
                    <tr>
                        <td> Total Tagihan </td> 
                        <td class="h_kanan"> '.number_format(nsi_round($tagihan)).' </td>
                    </tr>
                    <tr>
                        <td> Dibayar </td>
                        <td class="h_kanan"> '.number_format(nsi_round($total_dibayar)).'</td></tr>
                    <tr>
                        <td> Sisa Tagihan </td>
                        <td class="h_kanan"> <strong> '.number_format(nsi_round($sisa_tagihan)).'</strong>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>'; 
        }     
        $html .= '</table>';
        $pdf->nsi_html($html);
        $pdf->Output('lap_kas_agt'.date('Ymd_His') . '.pdf', 'I');
        exit();
    } 
}
