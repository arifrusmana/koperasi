<?php

namespace App\Controllers;

use App\Models\GeneralModel;
use App\Models\LaporanModel;
use App\Libraries\Pdf;

class LapShuAnggota extends BaseController {
    protected $generalModel;
    protected $laporanModel;

    public function __construct() {
        $this->generalModel = new GeneralModel();
        $this->laporanModel = new LaporanModel();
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

        $this->data['isi'] = view('lap_shu_anggota_list_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function list_anggota() {
        $q = $this->request->getPost('q') ?? $this->request->getGet('q') ?? '';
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
            $rows[$i]['nama'] = $r->nama . '<br>' . $r->departement;
            $rows[$i]['id_nama'] = 'AG' . sprintf('%04d', $r->id) . ' - ' . $r->nama;
            $i++;
        }
        $result = ['total' => $data['count'], 'rows' => $rows];
        return $this->response->setJSON($result);
    }

    public function cetak_laporan() {
        $anggota_id = $this->request->getVar('anggota_id') ?? '';
        $anggota = $this->laporanModel->lap_data_anggota_shu($anggota_id);
        $data_jns_simpanan = $this->laporanModel->get_jenis_simpan_shu();

        $js_usaha = $this->request->getVar('js_usaha') ?? 0;
        $tot_pendpatan = $this->request->getVar('tot_pendpatan') ?? 0;
        $js_modal = $this->request->getVar('js_modal') ?? 0;
        $tot_simpanan = $this->request->getVar('tot_simpanan') ?? 0;

        if (empty($js_usaha) && empty($js_modal) && empty($tot_pendpatan) && empty($tot_simpanan)) {
            return "Data Kosong";
        }

        $tgl_dari = $this->request->getVar('tgl_dari') ?? '';
        $tgl_samp = $this->request->getVar('tgl_samp') ?? $this->request->getVar('tgl_sampai') ?? '';

        if ($tgl_dari == '') {
            $tgl_dari = date('Y') . '-01-01';
        }
        if ($tgl_samp == '') {
            $tgl_samp = date('Y') . '-12-31';
        }

        $tgl_dari_txt = jin_date_ina($tgl_dari, 'p');
        $tgl_samp_txt = jin_date_ina($tgl_samp, 'p');
        $tgl_periode_txt = $tgl_dari_txt . ' - ' . $tgl_samp_txt;

        $pdf = new Pdf('L', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->set_nsi_header(TRUE);
        $pdf->AddPage('L');
        
        $html = '
        <style>
            .h_tengah {text-align: center;}
            .h_kiri {text-align: left;}
            .h_kanan {text-align: right;}
            .txt_judul {font-size: 12pt; font-weight: bold; padding-bottom: 12px;}
            .header_kolom {background-color: #cccccc; text-align: center; font-weight: bold;}
        </style>
        ' . $pdf->nsi_box('<span class="txt_judul">Laporan SHU Anggota <br> Periode ' . $tgl_periode_txt . ' </span>', '100%', '0', '1', '0', 'center') . '
        <table width="100%" cellspacing="0" cellpadding="3" border="1" nobr="true">
            <tr class="header_kolom">
                <th style="width:5%;" > No </th>
                <th style="width:30%;"> Identitas  </th>
                <th style="width:65%;" colspan="2"> Pembagian SHU </th>
            </tr>';

        $no = 1;
        $batas = 1;
        foreach ($anggota as $row) {
            if ($batas == 0) {
                $html .= '
                <tr class="header_kolom" pagebreak="false">
                    <th style="width:5%;" > No </th>
                    <th style="width:30%;"> Identitas  </th>
                    <th style="width:65%;" colspan="2"> Pembagian SHU </th>
                </tr>';
                $batas = 1;
            }
            $batas++;
            
            // pinjaman
            $pinjaman = $this->laporanModel->get_data_pinjam_shu($row->id);
            $pinjam_id = $pinjaman ? ($pinjaman->id ?? null) : null;
            
            // denda
            $denda_total = 0;
            if ($pinjam_id) {
                $denda_res = $this->laporanModel->get_jml_denda_shu($pinjam_id);
                $denda_total = $denda_res ? ($denda_res->total_denda ?? 0) : 0;
            }
            
            $tagihan = $pinjaman ? (($pinjaman->tagihan ?? 0) + $denda_total) : 0;
            
            // dibayar
            $dibayar_total = 0;
            if ($pinjam_id) {
                $dibayar_res = $this->laporanModel->get_jml_bayar_shu($pinjam_id);
                $dibayar_total = $dibayar_res ? ($dibayar_res->total ?? 0) : 0;
            }
            
            $laba_anggota = $pinjaman ? ($dibayar_total - ($pinjaman->jumlah ?? 0)) : 0;

            // jabatan
            $jabatan = ($row->jabatan_id == "1") ? "Pengurus" : "Anggota";

            $html .= '
            <tr nobr="true">
                <td rowspan="2" class="h_tengah" style="vertical-align: middle ">' . $no++ . ' </td>
                <td rowspan="2"> 
                    <table>
                        <tr>
                            <td>Id Anggota</td>
                            <td> : ' . $row->identitas . ' </td>
                        </tr>
                        <tr>
                            <td>Nama Anggota </td>
                            <td> : <strong>' . $row->nama . '</strong></td>
                        </tr>
                        <tr>
                            <td>Jabatan </td>
                            <td> : ' . $jabatan . ' - ' . $row->departement . ' </td>
                        </tr>
                        <tr>
                            <td>Alamat </td>
                            <td> : ' . $row->alamat . ' </td>
                        </tr>
                        <tr>
                            <td>No. HP </td>
                            <td> : ' . $row->notelp . ' </td>
                        </tr>
                    </table>
                </td>';

            $html .= '<td>';
            $simpanan_row_anggota = 0; 

            foreach ($data_jns_simpanan as $jenis) {
                $nilai_s = $this->laporanModel->get_jml_simpanan_anggota($jenis->id, $row->id);
                $nilai_p = $this->laporanModel->get_jml_penarikan_anggota($jenis->id, $row->id);
                
                $simpanan_row = ($nilai_s ? ($nilai_s->jml_total ?? 0) : 0) - ($nilai_p ? ($nilai_p->jml_total ?? 0) : 0);
                $simpanan_row_anggota += $simpanan_row;
            }

            $shu_laba = 0;
            $shu_modal = 0;

            if ($tot_pendpatan > 0) {
                $shu_laba = ($laba_anggota / $tot_pendpatan) * $js_usaha;
            }
            if ($tot_simpanan > 0) {
                $shu_modal = ($simpanan_row_anggota / $tot_simpanan) * $js_modal;
            }

            $html .= '
                <table width="100%">
                    <tr>
                        <td colspan="3"><strong>Jasa Usaha </strong></td>
                    </tr>
                    <tr>
                        <td>Laba Anggota  </td>
                        <td class="h_kanan">' . number_format(nsi_round($laba_anggota)) . '</td>
                    </tr>
                    <tr>
                        <td>Total Laba </td>
                        <td class="h_kanan">' . number_format(nsi_round($tot_pendpatan)) . '</td>
                    </tr>
                    <tr>
                        <td>Jasa Usaha  </td>
                        <td class="h_kanan">' . number_format(nsi_round($js_usaha)) . '</td>
                    </tr>
                    <tr>
                        <td>SHU Jasa Usaha </td>
                        <td colspan="3" class="h_kanan">' . number_format(nsi_round($shu_laba)) . '</td>
                    </tr>
                </table>
            </td>';
            
            $html .= '
            <td>
                <table width="100%">
                    <tr>
                        <td colspan="3"><strong>Modal Usaha </strong></td>
                    </tr>
                    <tr>
                        <td>Simpanan Anggota</td>
                        <td class="h_kanan">' . number_format($simpanan_row_anggota) . '</td>
                    </tr>
                    <tr>
                        <td>Total Simpanan </td>
                        <td class="h_kanan">' . number_format($tot_simpanan) . '</td>
                    </tr>
                    <tr>
                        <td>Jasa Simpanan</td>
                        <td class="h_kanan">' . number_format($js_modal) . '</td>
                    </tr>
                    <tr>
                        <td>SHU Jasa Modal</td>
                        <td colspan="3" class="h_kanan">' . number_format($shu_modal) . '</td>
                    </tr>
                </table>
            </td>';	
            
            $html .= '
            </tr>
            <tr>
                <td><strong>SHU Diterima </strong></td>
                <td class="h_kanan"><strong>' . number_format($shu_laba + $shu_modal) . '</strong></td>
            </tr>'; 
        }     
        $html .= '</table>';
        
        $pdf->nsi_html($html);
        $this->response->setHeader('Content-Type', 'application/pdf');
        $pdf->Output('lap_shu_anggota_' . date('Ymd_His') . '.pdf', 'I');
        exit();
    }
}
