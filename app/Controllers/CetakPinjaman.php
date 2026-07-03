<?php

namespace App\Controllers;

use App\Models\PinjamanModel;
use App\Models\GeneralModel;
use App\Models\SettingModel;
use App\Libraries\Struk;
use App\Libraries\Terbilang;

class CetakPinjaman extends BaseController {
    protected $pinjamanModel;
    protected $generalModel;
    protected $settingModel;

    public function __construct() {
        $this->pinjamanModel = new PinjamanModel();
        $this->generalModel = new GeneralModel();
        $this->settingModel = new SettingModel();
        helper(['fungsi_helper']);
    }

    public function cetak($id) {
        $row = $this->pinjamanModel->get_data_pinjam($id);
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
        $identitas = $anggota ? $anggota->identitas : '';
        $nama_anggota = $anggota ? strtoupper($anggota->nama) : '';
        $dept = $anggota ? $anggota->departement : '';
        $alamat = $anggota ? $anggota->alamat : '';

        $tgl_bayar = explode(' ', $row->tgl_pinjam);
        $txt_tanggal = jin_date_ina($tgl_bayar[0]);

        $tgl_tempo = explode(' ', $row->tempo);
        $tgl_tempo = jin_date_ina($tgl_tempo[0]); 

        $terbilang = new Terbilang();

        $html .='<div class="h_tengah"><strong>BUKTI PENCAIRAN DANA KREDIT </strong> <br> Ref. '.date('Ymd_His').'</div>
        <br> Telah terima dari <strong>'.($out['nama_lembaga'] ?? '').'</strong>
        <br> Pada Tanggal '.jin_date_ina(date('Y-m-d')).' untuk realisasi kredit sebessar Rp. '.number_format($row->jumlah).' ('.$terbilang->eja(nsi_round($row->jumlah)).' RUPIAH) dengan rincian :
        <br>
        <table width="100%">   
            <tr>
                <td width="18%"> Nomor Kontrak </td>
                <td width="2%">:</td>
                <td width="45%">'.'TPJ'.sprintf('%05d', $row->id).'</td>
            </tr>
            <tr>
                <td> Id Anggota </td>
                <td>:</td>
                <td>'.$identitas.'</td>
            </tr>
            <tr>
                <td> Nama Anggota </td>
                <td>:</td>
                <td>'.$nama_anggota.'</td>
            </tr>
            <tr>
                <td> Dept </td>
                <td>:</td>
                <td>'.$dept.'</td>
            </tr>
            <tr>
                <td> Alamat </td>
                <td>:</td>
                <td>'.$alamat.'</td>
            </tr>
            <tr>
                <td> Tanggal Pinjam </td>
                <td>:</td>
                <td>'.$txt_tanggal.'</td>
            </tr>
            <tr>
                <td> Tanggal Tempo </td>
                <td>:</td>
                <td>'.$tgl_tempo.'</td>
            </tr>
            <tr>
                <td> Lama Pinjam </td>
                <td>:</td>
                <td>'.$row->lama_angsuran.' Bulan</td>
            </tr>
        </table>

        <br><br>
        <table width="100%">
            <tr>
                <td width="20%"> Total Pinjaman </td>
                <td width="7%">: Rp. </td>
                <td width="20%" class="h_kanan">'.number_format(nsi_round($row->tagihan)).'</td>
            </tr>
            <tr>
                <td width="20%"> Pokok Pinjaman </td>
                <td width="7%">: Rp. </td>
                <td width="20%" class="h_kanan">'.number_format(nsi_round($row->jumlah)).'</td>
            </tr>
            <tr>
                <td> Angsuran Pokok </td>
                <td>: Rp. </td>
                <td class="h_kanan">'.number_format($row->pokok_angsuran).'</td>
            </tr>
            <tr>
                <td> Biaya Admin </td>
                <td>: Rp. </td>
                <td class="h_kanan">'.number_format($row->biaya_adm).'</td>
            </tr>
            <tr>
                <td> Angsuran Bunga </td>
                <td>: Rp. </td>
                <td class="h_kanan">'.number_format($row->bunga_pinjaman).'</td>
            </tr>
            <tr>
                <td> <strong>Jumlah Angsuran </strong></td>
                <td><strong>: Rp. </strong></td>
                <td class="h_kanan"><strong>'.number_format(nsi_round($row->ags_per_bulan)).'</strong></td>
            </tr>
        </table> 
        <p>TERBILANG : '.$terbilang->eja(nsi_round($row->ags_per_bulan)).' RUPIAH</p>
        <table width="90%">
            <tr>
                <td height="50px"></td>
                <td class="h_tengah">'.($out['kota'] ?? '').', '.jin_date_ina(date('Y-m-d')).'</td>
            </tr>
            <tr>
                <td class="h_tengah"> '.strtoupper($row->user_name).'</td>
                <td class="h_tengah">'.$nama_anggota.'</td>
            </tr>
        </table>';
        
        $pdf->nsi_html($html);
        $pdf->Output(date('Ymd_His') . '.pdf', 'I');
        exit();
    }
}
