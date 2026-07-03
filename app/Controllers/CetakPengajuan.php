<?php

namespace App\Controllers;

use App\Models\GeneralModel;
use App\Models\PinjamanModel;
use App\Models\SettingModel;
use App\Libraries\Pdf;
use App\Libraries\Struk;
use App\Libraries\Terbilang;

class CetakPengajuan extends BaseController {
    protected $generalModel;
    protected $pinjamanModel;
    protected $settingModel;

    public function __construct() {
        $this->generalModel = new GeneralModel();
        $this->pinjamanModel = new PinjamanModel();
        $this->settingModel = new SettingModel();
        helper(['fungsi_helper']);
    }

    public function laporan() {
        $data_ajuan = $this->pinjamanModel->get_pengajuan_cetak();
        $opsi_val_arr = $this->settingModel->get_key_val();
        $out = [];
        foreach ($opsi_val_arr as $key => $value) {
            $out[$key] = $value;
        }

        if(empty($data_ajuan['rows'])) {
            return "Data Kosong";
        }
        $list = $data_ajuan['rows'];

        $fr_jenis = $this->request->getVar('fr_jenis') ? explode(',', $this->request->getVar('fr_jenis')) : array();
        $fr_status = $this->request->getVar('fr_status') ? explode(',', $this->request->getVar('fr_status')) : array();        
        
        $fr_jenis = array_diff($fr_jenis, array(NULL, false, ''));
        $fr_status = array_diff($fr_status, array(NULL, false, ''));

        $fr_bulan = $this->request->getVar('fr_bulan') ?? '';
        
        if($fr_bulan != '') {
            $bln_dari = date("Y-m-d", strtotime($fr_bulan . "-01 -1 month"));
            $tgl_dari = substr($bln_dari, 0, 7) . '-21';
            $tgl_sampai = $fr_bulan . '-20';
        } else {
            $tgl_dari = $this->request->getVar('tgl_dari') ?? ''; 
            $tgl_sampai = $this->request->getVar('tgl_sampai') ?? '';
        }    

        if(! empty($fr_jenis)) {
            $txt_jenis = implode(', ', $fr_jenis);
        } else {
            $txt_jenis = "Semua";
        }
        $status_arr = array(0 => 'Menunggu Konfirmasi', 1 => 'Disetujui', 2 => 'Ditolak', 3 => 'Sudah Terlaksana', 4 => 'Batal');
        if(! empty($fr_status)) {
            $status_rep = str_replace(
                array('0', '1', '2', '3', '4'), 
                array('Menunggu Konfirmasi', 'Disetujui', 'Ditolak', 'Sudah Terlaksana', 'Batal'), 
                $fr_status);
            $txt_status = implode(', ', $status_rep);
        } else {
            $txt_status = "Semua";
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
        ' . $pdf->nsi_box('<span class="txt_judul">Laporan Data Pengajuan <br></span> <span> Periode '.jin_date_ina($tgl_dari).' - '.jin_date_ina($tgl_sampai).' | Jenis: '.$txt_jenis.' | Status: '.$txt_status.' </span> ', '100%', '0', '1', '0', 'center') . '
        <table width="100%" cellspacing="0" cellpadding="3" border="1">
            <tr class="header_kolom" pagebreak="false">
                <th style="width:3%;" >No</th>
                <th style="width:8%;">ID Ajuan</th>
                <th style="width:10%;">NIK</th>
                <th style="width:25%;">Nama</th>
                <th style="width:11%;">Dept</th>
                <th style="width:8%;">Tanggal</th>
                <th style="width:10%;">Nominal</th>
                <th style="width:10%;">Pelunasan</th>
                <th style="width:3%;">Bln</th>
                <th style="width:12%;">Status</th>
            </tr>';
            
        $no = 1;
        $total_nominal = 0;
        $total_sisa_arr = array();
        foreach ($list as $row) {
            $sisa_tagihan = '-';
            if($row->jenis != 'Darurat') {
                $sisa_tagihan = $row->sisa_tagihan;
                $total_sisa_arr[$row->anggota_id] = str_replace(',', '', $row->sisa_tagihan);
            }
            $html .= '
            <tr nobr="true">
                <td class="h_tengah">'.$no++.' </td>
                <td class="h_tengah">'.$row->ajuan_id.'</td>
                <td class="h_tengah">'.$row->identitas.'</td>
                <td>'.$row->nama.'</td>
                <td>'.$row->departement.'</td>
                <td class="h_tengah">'.$row->tgl_input_txt.'</td>
                <td class="h_kanan">'.$row->nominal.'</td>
                <td class="h_kanan">'.$sisa_tagihan.'</td>
                <td class="h_tengah">'.$row->lama_ags.'</td>
                <td>'.($status_arr[$row->status] ?? '').'</td>
            </tr>
            ';
            $total_nominal += floatval(str_replace(',', '', $row->nominal));
        }
        $total_sisa = 0;
        foreach ($total_sisa_arr as $val) {
            $total_sisa += floatval($val);
        }

        $html .= '
        <tr>
            <td colspan="6" class="h_kanan"> <strong> Total </strong> </td>
            <td class="h_kanan"><strong> '.number_format(nsi_round($total_nominal)).' </strong></td>
            <td class="h_kanan"><strong> '.number_format(nsi_round($total_sisa)).' </strong></td>
            <td colspan="2"></td>
        </tr>';
        $html .= '</table>';

        $html .= '
        <br><br>
        <table width="97%">
        <tr>
            <td class="h_tengah" height="50px" width="40%">Dibuat oleh,</td>
            <td class="h_tengah" width="60%"> '.($out['kota'] ?? '').', '.jin_date_ina(date('Y-m-d')).'</td>
        </tr>
        <tr>
            <td class="h_tengah"> BENDAHARA </td>
            <td class="h_tengah"> KETUA </td>
        </tr>
        </table>';

        $pdf->nsi_html($html);
        $pdf->Output('pinjam'.date('Ymd_His') . '.pdf', 'I');
        exit();
    }

    public function cetak($id) {
        $row = $this->pinjamanModel->get_data_pengajuan($id);
        if (!$row) {
            return "Data tidak ditemukan.";
        }

        $opsi_val_arr = $this->settingModel->get_key_val();
        $out = [];
        foreach ($opsi_val_arr as $key => $value){
            $out[$key] = $value;
        }

        $pdf = new Struk('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->set_nsi_header(false);
        $resolution = array(210, 140);
        $pdf->AddPage('L', $resolution);

        $html = '
        <style>
            .h_tengah {text-align: center;}
            .h_kiri {text-align: left;}
            .h_kanan {text-align: right;}
            .txt_judul {font-size: 12pt; font-weight: bold; padding-bottom: 12px;}
            .header_kolom {background-color: #cccccc; text-align: center; font-weight: bold;}
            .txt_content {font-size: 7pt; text-align: center;}
        </style>';
        
        $html .= $pdf->nsi_box('
            <table width="100%">
                <tr>
                    <td colspan="2" class="h_kiri" class="txt_judul"><strong>'.($out['nama_lembaga'] ?? '').'</strong>
                    </td>
                </tr>
                <tr>
                    <td class="h_kiri" width="100%">'.($out['alamat'] ?? '').' Tel. '.($out['telepon'] ?? '').'
                        <hr width="100%"></td>
                    </tr>
                </table>
                ', '100%', '1', '1', '0', 'left');

        $anggota = $this->generalModel->get_data_anggota($row->anggota_id);
        $nama_anggota = $anggota ? strtoupper($anggota->nama) : '';
        $alamat_anggota = $anggota ? $anggota->alamat : '';

        $tgl_input = explode(' ', $row->tgl_input);
        $txt_tanggal = jin_date_ina($tgl_input[0]);

        $tgl_cair = explode(' ', $row->tgl_cair);
        $tgl_cair_txt = ($row->tgl_cair && $row->tgl_cair != '0000-00-00 00:00:00') ? jin_date_ina($tgl_cair[0]) : '-';

        $status_arr = array(0 => 'Menunggu Konfirmasi', 1 => 'Disetujui', 2 => 'Ditolak', 3 => 'Sudah Terlaksana', 4 => 'Batal');
        $terbilang = new Terbilang();

        $html .='<div class="h_tengah"><strong>BUKTI PENGAJUAN DANA KREDIT </strong> <br> Ref. '.date('Ymd_His').'</div>

        <table width="100%">
            <tr>
                <td colspan="3"><span style="font-size: 12px;"> Identitas Anggota</span> </td>
            </tr>        
            <tr>
                <td width="18%"> Nomor Kontrak </td>
                <td width="2%">:</td>
                <td width="45%">'.'TPP'.sprintf('%05d', $row->id).'</td>
            </tr>
            <tr>
                <td> Id Anggota </td>
                <td>:</td>
                <td>'.$row->identitas.'</td>
            </tr>
            <tr>
                <td> Nama Anggota </td>
                <td>:</td>
                <td>'.$nama_anggota.'</td>
            </tr>
            <tr>
                <td> Departement </td>
                <td>:</td>
                <td>'.($row->departement).'</td>
            </tr>
            <tr>
                <td> Alamat </td>
                <td>:</td>
                <td>'.$alamat_anggota.'</td>
            </tr>

            <tr>
                <td colspan="3"><br><br> <span style="font-size: 12px;">Rincian Pengajuan</span> </td>
            </tr>
            <tr>
                <td> Tanggal Pengajuan </td>
                <td>:</td>
                <td>'.$txt_tanggal.'</td>
            </tr>
            <tr>
                <td> Jumlah Pinjaman </td>
                <td>:</td>
                <td>Rp '.number_format(floatval(str_replace(',', '', $row->nominal))).',-</td>
            </tr>
            <tr>
                <td> Status Ajuan </td>
                <td>:</td>
                <td>'.($status_arr[$row->status] ?? '').'</td>
            </tr>

            <tr>
                <td> Tanggal Pencairan </td>
                <td>:</td>
                <td>'.$tgl_cair_txt.'</td>
            </tr>
            <tr>
                <td> Lama Angsuran </td>
                <td>:</td>
                <td>'.$row->lama_ags.' Bulan</td>
            </tr>
        </table>
        <br><br>
        TERBILANG = '.$terbilang->eja(nsi_round(floatval(str_replace(',', '', $row->nominal)))).' RUPIAH
        <p></p>
        <table width="90%">
            <tr>
                <td height="50px"></td>
                <td class="h_tengah">'.($out['kota'] ?? '').', '.jin_date_ina(date('Y-m-d')).'</td>
            </tr>
            <tr>
                <td class="h_tengah"> '.strtoupper(session()->get('u_name') ?? '').'</td>
                <td class="h_tengah">'.$nama_anggota.'</td>
            </tr>
        </table>';
        
        $pdf->nsi_html($html);
        $pdf->Output(date('Ymd_His') . '.pdf', 'I');
        exit();
    }
}
