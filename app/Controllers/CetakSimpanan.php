<?php

namespace App\Controllers;

use App\Models\CetakSimpananModel;
use App\Models\SettingModel;
use App\Libraries\Struk;
use App\Libraries\Terbilang;

class CetakSimpanan extends BaseController {
    protected $cetakSimpananModel;
    protected $settingModel;

    public function __construct() {
        $this->cetakSimpananModel = new CetakSimpananModel();
        $this->settingModel = new SettingModel();
        helper(['fungsi_helper']);
    }

    public function cetak($id) {
        $simpanan = $this->cetakSimpananModel->lap_data_simpanan($id);
        if (!$simpanan) {
            return "Data tidak ditemukan.";
        }

        $opsi_val_arr = $this->settingModel->get_key_val();
        $out = [];
        foreach ($opsi_val_arr as $key => $value){
            $out[$key] = $value;
        }

        $pdf = new Struk('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->set_nsi_header(false);
        $resolution = array(210, 80);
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
        
        $html .= $pdf->nsi_box(' <table width="100%">
            <tr>
                <td colspan="2" class="h_kanan"><strong>'.($out['nama_lembaga'] ?? '').'</strong></td>
            </tr>
            <tr>
                <td width="20%"><strong>BUKTI SETORAN TUNAI</strong>
                    <hr width="100%">
                </td>
                <td class="h_kanan" width="80%">'.($out['alamat'] ?? '').'</td>
            </tr>
        </table>', '100%', '0', '1', '0', 'left');
        
        $terbilang = new Terbilang();
        foreach ($simpanan as $row) {
            $anggota = $this->cetakSimpananModel->get_data_anggota($row->anggota_id);
            $jns_simpan = $this->cetakSimpananModel->get_jenis_simpan($row->jenis_id);

            $tgl_bayar = explode(' ', $row->tgl_transaksi);
            $txt_tanggal = jin_date_ina($tgl_bayar[0]);
            if (isset($tgl_bayar[1])) {
                $txt_tanggal .= ' / ' . substr($tgl_bayar[1], 0, 5);
            }

            $penyetor = empty($row->nama_penyetor) ? '-' : $row->nama_penyetor;
            $alamat = empty($row->alamat) ? '-' : $row->alamat;

            $identitas = $anggota ? $anggota->identitas : '';
            $nama_anggota = $anggota ? strtoupper($anggota->nama) : '';
            $dept = $anggota ? $anggota->departement : '';
            $nm_simpan = $jns_simpan ? $jns_simpan->jns_simpan : '';

            $html .='<table width="100%">
            <tr>
                <td width="20%"> Tanggal Transaksi </td>
                <td width="2%">:</td>
                <td width="35%" class="h_kiri">'.$txt_tanggal.'</td>

                <td> Tanggal Cetak </td>
                <td width="2%">:</td>
                <td width="25%" class="h_kiri">'.jin_date_ina(date('Y-m-d')).' / '.date('H:i').'</td>
            </tr>
            <tr>
                <td> Nomor Transaksi </td>
                <td>:</td>
                <td>'.'TRD'.sprintf('%05d', $row->id).'</td>

                <td> User Akun </td>
                <td width="2%">:</td>
                <td class="h_kiri">'.$row->user_name.'</td>
            </tr>
            <tr>
                <td> ID Anggota </td>
                <td>:</td>
                <td>'.$identitas.'</td>
            
                <td> Status </td>
                <td width="2%">:</td>
                <td class="h_kiri">SUKSES</td>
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
                <td> Nama Penyetor </td>
                <td>:</td>
                <td>'.$penyetor.'</td>

                <td></td>
                <td width="2%"></td>
                <td class="h_kiri">Paraf, </td>
            </tr>
            <tr>
                <td> Alamat </td>
                <td>:</td>
                <td>'.$alamat.'</td>
            </tr>
            <tr>
                <td> Jenis Akun </td>
                <td>:</td>
                <td>'.$nm_simpan.'</td>
            </tr>
            <tr>
                <td> Jumlah Setoran </td>
                <td>:</td>
                <td>Rp. '.number_format($row->jumlah).'</td>

                <td></td>
                <td width="2%"></td>
                <td class="h_kiri">____________ </td>
            </tr>
            <tr>
                <td> Terbilang </td> 
                <td>:</td>
                <td colspan="3">'.$terbilang->eja($row->jumlah).' RUPIAH </td>
            </tr>';
        }
        $html .= '</table> 
        <p class="txt_content"></p>

        <p class="txt_content">Ref. '.date('Ymd_His').'<br> 
            Informasi Hubungi Call Center : '.($out['telepon'] ?? '').'
            <br>
            atau dapat diakses melalui : '.($out['web'] ?? '').'
        </p>';
        
        $pdf->nsi_html($html);
        $pdf->Output(date('Ymd_His') . '.pdf', 'I');
        exit();
    }
}
