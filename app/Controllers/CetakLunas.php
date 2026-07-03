<?php

namespace App\Controllers;

use App\Models\GeneralModel;
use App\Models\SettingModel;
use App\Libraries\Struk;
use App\Libraries\Terbilang;

class CetakLunas extends BaseController {
    protected $generalModel;
    protected $settingModel;

    public function __construct() {
        $this->generalModel = new GeneralModel();
        $this->settingModel = new SettingModel();
        helper(['fungsi_helper']);
    }

    public function cetak($id) {
        $row_angsuran = $this->generalModel->getDataPembayaranById($id);
        if (!$row_angsuran) {
            return "Data tidak ditemukan.";
        }
        $angsuran = [$row_angsuran];

        $opsi_val_arr = $this->settingModel->get_key_val();
        $out = [];
        foreach ($opsi_val_arr as $key => $value){
            $out[$key] = $value;
        }

        $pdf = new Struk('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->set_nsi_header(false);
        $resolution = array(210, 140);
        $pdf->AddPage('L', $resolution);
        
        $html = '<style>
                    .h_tengah {text-align: center;}
                    .h_kiri {text-align: left;}
                    .h_kanan {text-align: right;}
                    .txt_judul {font-size: 12pt; font-weight: bold; padding-bottom: 12px;}
                    .header_kolom {background-color: #cccccc; text-align: center; font-weight: bold;}
                    .txt_content {font-size: 7pt; text-align: center;}
                </style>';
                
        $html .= $pdf->nsi_box('<table width="100%">
                <tr>
                    <td colspan="2" class="h_kiri" class="txt_judul"><strong>'.($out['nama_lembaga'] ?? '').'</strong>
                    </td>
                </tr>
                <tr>
                    <td class="h_kiri" width="100%">'.($out['alamat'] ?? '').' Tel. '.($out['telepon'] ?? '').'
                    <hr width="100%">
                    </td>
                </tr>
                </table>', '100%', '0', '1', '0', 'left');

        $terbilang = new Terbilang();
        foreach ($angsuran as $row) {
            $pinjaman = $this->generalModel->getDataPinjam($row->pinjam_id);
            if (!$pinjaman) continue;

            $anggota_id = $pinjaman->anggota_id;
            $anggota = $this->generalModel->getDataAnggota($anggota_id);
            if (!$anggota) continue;

            $hitung_dibayar = $this->generalModel->getJmlBayar($row->pinjam_id);
            $dibayar = $hitung_dibayar->total ?? 0;
            $tagihan = $pinjaman->ags_per_bulan * $pinjaman->lama_angsuran;

            $hitung_denda = $this->generalModel->getJmlDenda($row->pinjam_id);
            $jml_denda = $hitung_denda->total_denda ?? 0;

            $sisa_bayar = $tagihan - $dibayar + $jml_denda ;

            $tgl_bayar = explode(' ', $row->tgl_bayar);
            $txt_tanggal = jin_date_ina($tgl_bayar[0]);

            $tgl_pinjam = explode(' ', $pinjaman->tgl_pinjam);
            $tgl_pinjam = jin_date_ina($tgl_pinjam[0]);   

            $tgl_tempo = explode(' ', $pinjaman->tempo);
            $tgl_tempo = jin_date_ina($tgl_tempo[0]); 

            $nama_anggota = strtoupper($anggota->nama);

            $html.='<table width="100%">
                    <tr>
                        <td class="h_tengah"><strong>BUKTI PELUNASAN KREDIT</strong>
                        </td>
                    </tr>
                    <tr>
                        <td class="h_tengah">No. Transaksi  '.'TRD'.sprintf('%05d', $row->id).'
                        </td>
                    </tr>
                    <tr><td></td></tr>
                    <tr>
                        <td> Telah terima dari Bapak/Ibu '.$nama_anggota.' ('.'AG'.sprintf('%04d', $anggota_id).') pada tanggal '.$txt_tanggal.' sejumlah <strong> Rp. '.number_format($row->jumlah_bayar).' ('.$terbilang->eja(nsi_round($row->jumlah_bayar)).' RUPIAH) </strong> untuk Pelunasan Pembayaran Kredit <br>
                        </td>
                    </tr>
                    </table>';
                    
            $html.='<table width="100%">   
                   <tr>
                       <td width="18%"> Nomor Pinjam </td>
                       <td width="2%"> :</td>
                       <td width="35%"> '.'TPJ'.sprintf('%05d', $pinjaman->id).'</td>
                   </tr>
                   <tr>
                       <td> Tanggal Pinjam </td>
                       <td> :</td>
                       <td> '.$tgl_pinjam.'</td>
                   </tr>
                   <tr>
                       <td> Tanggal Tempo </td>
                       <td> :</td>
                       <td> '.$tgl_tempo.'</td>
                   </tr>
                   <tr>
                       <td> Lama Pinjam </td>
                       <td> :</td>
                       <td> '.$pinjaman->lama_angsuran.' Bulan</td>
                   </tr>
                   <tr>
                       <td> Pokok Pinjaman </td>
                       <td> : </td>
                       <td> Rp. '.number_format($pinjaman->jumlah).'</td>
                   </tr>';
        }
        
        $html .= '</table>
        <br><br><strong> Detail Pembayaran</strong><br><br>';
        
        $html .='<table width="100%">
                    <tr>
                        <td width="20%"> Total Pinjman</td>
                        <td width="10%"> : Rp. </td>
                        <td width="15%" class="h_kanan"> '.number_format(nsi_round($tagihan)).'</td>

                        <td class="h_kanan"> Sisa Tagihan</td>
                        <td class="h_kiri" width="20%"> : Rp. '.number_format(nsi_round($sisa_bayar )).'</td>
                        <td class="h_kiri" width="15%"></td>
                    </tr>
                    <tr>
                        <td> Total Denda</td>
                        <td> : Rp. </td>
                        <td class="h_kanan"> '.number_format(nsi_round($jml_denda)).'</td>

                        <td class="h_kanan"> Status Pelunasan  </td> 
                        <td class="h_kiri" width="20%"> : <strong>'.strtoupper($pinjaman->lunas).'</strong></td>
                    </tr>
                    <tr>
                        <td> Total Tagihan</td>
                        <td> : Rp. </td>
                        <td class="h_kanan"> '.number_format($tagihan + $jml_denda).'</td>
                    </tr>
                    <tr>
                        <td> Sudah Dibayar</td>
                        <td> : Rp. </td>
                        <td class="h_kanan"> '.number_format(nsi_round($dibayar - $row_angsuran->jumlah_bayar)).'</td>
                    </tr>
                    <tr>
                        <td> Pelunasan</td>
                        <td> : Rp. </td>
                        <td class="h_kanan"> '.number_format($row_angsuran->jumlah_bayar).'</td>
                    </tr>
                </table>
                 <p>TERBILANG : '.$terbilang->eja(nsi_round($row_angsuran->jumlah_bayar)).' RUPIAH</p>';
                 
        $html .='<table width="90%">
                <tr>
                    <td height="50px"></td>
                    <td class="h_tengah"> '.($out['kota'] ?? '').', '.jin_date_ina(date('Y-m-d')).'</td>
                </tr>
                <tr>
                    <td class="h_tengah"> '.strtoupper($row_angsuran->user_name).'</td>
                    <td class="h_tengah"> '.$nama_anggota.'</td>
                </tr>
                </table>';
                
        $pdf->nsi_html($html);
        $pdf->Output(date('Ymd_His') . '.pdf', 'I');
        exit();
    }
}
