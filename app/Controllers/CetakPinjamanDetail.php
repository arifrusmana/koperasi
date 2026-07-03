<?php

namespace App\Controllers;

use App\Models\PinjamanModel;
use App\Models\GeneralModel;
use App\Models\AngsuranModel;
use App\Models\SettingModel;
use App\Libraries\Pdf;

class CetakPinjamanDetail extends BaseController {
    protected $pinjamanModel;
    protected $generalModel;
    protected $angsuranModel;
    protected $settingModel;

    public function __construct() {
        $this->pinjamanModel = new PinjamanModel();
        $this->generalModel = new GeneralModel();
        $this->angsuranModel = new AngsuranModel();
        $this->settingModel = new SettingModel();
        helper(['fungsi_helper']);
    }

    public function cetak($id) {
        $row = $this->pinjamanModel->get_data_pinjam($id);
        if (!$row) {
            return "DATA KOSONG";
        }

        $opsi_val_arr = $this->settingModel->get_key_val();
        $out = [];
        foreach ($opsi_val_arr as $key => $value){
            $out[$key] = $value;
        }

        $pdf = new Pdf('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->set_nsi_header(TRUE);
        $pdf->AddPage('P');
        
        $html = '
        <style>
            .h_tengah {text-align: center;}
            .h_kiri {text-align: left;}
            .h_kanan {text-align: right;}
            .txt_judul {font-size: 12pt; font-weight: bold; padding-bottom: 12px;}
            .header_kolom {background-color: #cccccc; text-align: center; font-weight: bold;}
            .txt_content {font-size: 10pt; font-style: arial;}
        </style>
        ' . $pdf->nsi_box('<span class="txt_judul">Detail Transaksi Pembayaran Kredit <br></span>', '100%', '0', '1', '0', 'center') . '
        <table width="100%" cellspacing="0" cellpadding="3" border="1" border-collapse="collapse">';

        $anggota = $this->generalModel->get_data_anggota($row->anggota_id);
        $angsuran = $this->angsuranModel->get_data_angsuran($row->id);

        $hitung_denda = $this->generalModel->get_jml_denda($row->id);
        $hitung_dibayar = $this->generalModel->get_jml_bayar($row->id);
        $sisa_ags = $this->generalModel->get_record_bayar($row->id);

        $tgl_bayar = explode(' ', $row->tgl_pinjam);
        $txt_tanggal = jin_date_ina($tgl_bayar[0]);   

        $tgl_tempo = explode(' ', $row->tempo);
        $tgl_tempo = jin_date_ina($tgl_tempo[0]); 

        $identitas = $anggota ? $anggota->identitas : '';
        $nama_anggota = $anggota ? strtoupper($anggota->nama) : '';
        $dept = $anggota ? $anggota->departement : '';
        $alamat = $anggota ? $anggota->alamat : '';

        $html .='<table width="100%">   
        <tr>
            <td width="18%"> ID Anggota </td>
            <td width="2%"> : </td>
            <td width="45%"> '.$identitas.'</td>

            <td> Pokok Pinjaman </td>
            <td width="5%"> : Rp. </td>
            <td width="10%" class="h_kanan"> '.number_format($row->jumlah).'</td>
        </tr>
        <tr>
            <td> Nama Anggota </td>
            <td> : </td>
            <td> <strong>'.$nama_anggota.'</strong></td>

            <td> Angsuran Pokok </td>
            <td> : Rp. </td>
            <td class="h_kanan"> '.number_format($row->pokok_angsuran).'</td>
        </tr>
        <tr>
            <td> Dept </td>
            <td> : </td>
            <td> '.$dept.'</td>

            <td> Biaya Admin </td>
            <td> : Rp. </td>
            <td class="h_kanan"> '.number_format($row->biaya_adm).'</td>
        </tr>
        <tr>
            <td> Alamat </td>
            <td> : </td>
            <td> '.$alamat.'</td>

            <td> Angsuran Bunga </td>
            <td> : Rp. </td>
            <td class="h_kanan"> '.number_format($row->bunga_pinjaman).'</td>
        </tr>
        <tr>
            <td > Nomor Pinjam </td>
            <td > :  </td>
            <td > '.'TPJ'.sprintf('%05d', $row->id).'</td>

            <td> Jumlah Angsuran </td>
            <td> : Rp. </td>
            <td class="h_kanan"> '.number_format(nsi_round($row->ags_per_bulan)).'</td>
        </tr>
        <tr>
            <td> Tanggal Pinjam </td>
            <td> : </td>
            <td> '.$txt_tanggal.'</td>
        </tr>
        <tr>
            <td> Tanggal Tempo </td>
            <td> : </td>
            <td> '.$tgl_tempo.'</td>
        </tr>

        <tr>
            <td> Lama Pinjam </td>
            <td> : </td>
            <td> '.$row->lama_angsuran.' Bulan</td>
        </tr>';
        $html .= '</table>';

        $tagihan = $row->ags_per_bulan * $row->lama_angsuran;
        $dibayar = $hitung_dibayar->total ?? 0;
        $jml_denda = $hitung_denda->total_denda ?? 0;
        $sisa_bayar = $tagihan - $dibayar;
        $total_bayar = $sisa_bayar + $jml_denda;

        $html .= '<br><br><strong> Detail Pembayaran </strong><br><br>';
        $html .= '<table width="80%">
        <tr>
            <td> Total Pinjman</td><td class="h_kanan">'.number_format(nsi_round($tagihan)).'</td>
            <td class="h_kanan"> Status Lunas </td> 
            <td class="h_kiri"> : '.$row->lunas.'</td>
        </tr>
        <tr>
            <td> Total Denda</td>
            <td class="h_kanan"> '.number_format(nsi_round($jml_denda)).'</td>
        </tr>
        <tr>
            <td> Total Tagihan</td>
            <td class="h_kanan">'.number_format(nsi_round($tagihan + $jml_denda)).'</td>
        </tr>
        <tr>
            <td> Sudah Dibayar </td>
            <td class="h_kanan"> '.number_format(nsi_round($dibayar)).'</td>
        </tr>
        <tr>
            <td> Sisa Tagihan </td>
            <td class="h_kanan"> '.number_format(nsi_round($total_bayar)).'</td>
        </tr>
        </table> <br><br>';

        $simulasi_tagihan = $this->pinjamanModel->get_simulasi_pinjaman($id);

        $html .= '<br><br><strong> Simulasi Tagihan </strong><br><br>';
        $html .= '<table width="100%" cellspacing="0" cellpadding="3" border="1" border-collapse="collapse">
            <tr class="header_kolom">
                <th style="width:10%;"> Bln ke</th>
                <th style="width:20%;"> Angsuran Pokok</th>
                <th style="width:20%;"> Angsuran Bunga</th>
                <th style="width:10%;"> Biaya Adm</th>
                <th style="width:20%;"> Jumlah Angsuran</th>
                <th style="width:20%;"> Tanggal Tempo</th>
            </tr>';

        if(!empty($simulasi_tagihan)) {
            $no = 1;
            $jml_pokok = 0;
            $jml_bunga = 0;
            $jml_ags = 0;
            $jml_adm = 0;
            foreach ($simulasi_tagihan as $s_row) {
                $txt_tanggal_t = jin_date_ina($s_row['tgl_tempo']);
                $jml_pokok += $s_row['angsuran_pokok'];
                $jml_bunga += $s_row['bunga_pinjaman'];
                $jml_adm += $s_row['biaya_adm'];
                $jml_ags += $s_row['jumlah_ags'];

                $html .= '
                    <tr>
                        <td class="h_tengah">'.$no.'</td>
                        <td class="h_kanan">'.number_format(nsi_round($s_row['angsuran_pokok'])).'</td>
                        <td class="h_kanan">'.number_format(nsi_round($s_row['bunga_pinjaman'])).'</td>
                        <td class="h_kanan">'.number_format(nsi_round($s_row['biaya_adm'])).'</td>
                        <td class="h_kanan">'.number_format(nsi_round($s_row['jumlah_ags'])).'</td>
                        <td class="h_kanan">'.$txt_tanggal_t.'</td>
                    </tr>';
                $no++;
            }
            $html .= '<tr bgcolor="#eee">
                        <td class="h_tengah"><strong>Jumlah</strong></td>
                        <td class="h_kanan"><strong>'.number_format(nsi_round($jml_pokok)).'</strong></td>
                        <td class="h_kanan"><strong>'.number_format(nsi_round($jml_bunga)).'</strong></td>
                        <td class="h_kanan"><strong>'.number_format(nsi_round($jml_adm)).'</strong></td>
                        <td class="h_kanan"><strong>'.number_format(nsi_round($jml_ags)).'</strong></td>
                        <td></td>
                    </tr>
                </table>';
        }
        
        $html .= '<br><br><strong> Data Pembayaran </strong><br><br>';
        if(!empty($angsuran)) {
            $html .='<br><br><table width="100%" cellspacing="0" cellpadding="3" border="1" border-collapse="collapse">
            <tr class="header_kolom">
                <th style="width:5%;"> No. </th>
                <th style="width:15%;"> Kode Bayar</th>
                <th style="width:15%;"> Tanggal Bayar</th>
                <th style="width:10%;"> Angsuran Ke </th>
                <th style="width:15%;"> Jenis Pembayaran </th>
                <th style="width:20%;"> Jumlah Bayar</th>
                <th style="width:20%;"> Denda  </th>
            </tr>';

            $no=1;
            $jml_tot = 0;
            $jml_denda_rp = 0;

            foreach ($angsuran as $rows) {
                $tgl_bayar = explode(' ', $rows->tgl_bayar);
                $txt_tanggal = jin_date_ina($tgl_bayar[0],'p');
                $jml_tot += $rows->jumlah_bayar;
                $jml_denda_rp += $rows->denda_rp;

                $html.= '<tr>
                <td class="h_tengah"> '.$no++.'</td>
                <td class="h_tengah"> '.'TBY'.sprintf('%05d',$rows->id).'</td>
                <td class="h_tengah"> '.$txt_tanggal.'</td>
                <td class="h_tengah"> '.$rows->angsuran_ke.'</td>
                <td class="tengah"> '.$rows->ket_bayar.'</td>
                <td class="h_kanan"> '.number_format(nsi_round($rows->jumlah_bayar)).'</td>
                <td class="h_kanan"> '.number_format(nsi_round($rows->denda_rp)).'</td>
            </tr>';
            }
            $html.='
            <tr class="header_kolom">
                <td class="h_tengah" colspan="5"><strong>Jumlah</strong></td>
                <td class="h_kanan"><strong>'.number_format(nsi_round($jml_tot)).'</strong></td>
                <td class="h_kanan"><strong>'.number_format(nsi_round($jml_denda_rp)).'</strong></td>
            </tr>
            </table>';
        } else {
            $html.='Tidak Ada Data Transaksi';
        }
        
        $pdf->nsi_html($html);
        $pdf->Output('detail'.date('Ymd_His') . '.pdf', 'I');
        exit();
    }
}
