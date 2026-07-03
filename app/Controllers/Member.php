<?php

namespace App\Controllers;

use App\Models\MemberModel;
use App\Models\BungaModel;
use App\Models\LapKasAnggotaModel;
use App\Models\PinjamanModel;

class Member extends BaseController {
    protected $memberModel;
    protected $bungaModel;
    protected $lapKasAnggotaModel;
    protected $pinjamanModel;

    protected array $data = ['pesan' => ''];

    public function __construct() {
        $this->memberModel = new MemberModel();
        $this->bungaModel = new BungaModel();
        $this->lapKasAnggotaModel = new LapKasAnggotaModel();
        $this->pinjamanModel = new PinjamanModel();
        helper(['form', 'fungsi_helper']);
    }

    protected function _cek_login() {
        if (session()->get('login') == FALSE) {
            header('Location: ' . site_url('member'));
            exit();
        }
    }

    public function index() {
        // status user login = BENAR, pindah ke halaman home
        if (session()->get('login') == TRUE && session()->get('level') == 'member') {
            return redirect()->to(site_url('member/view'));
        } else {
            // status login salah, tampilkan form login
            // validasi sukses
            if ($this->memberModel->validasi($this->request)) {
                // cek di database sukses
                if ($this->memberModel->cek_user($this->request)) {
                    return redirect()->to(site_url('member/view'));
                } else {
                    // cek database gagal
                    $this->data['pesan'] = 'Username atau Password salah.';
                }
            }
            $this->data['jenis'] = 'member';
            return view('themes/login_form_v', $this->data);
        }
    }

    public function simulasi() {
        $jenis = $this->request->getPost('jenis');
        if($jenis == 'Darurat') {
            $lama_ags = 1;
        } else {
            $lama_ags = intval($this->request->getPost('lama_ags') ?? 1);
        }
        $nominal = $this->request->getPost('nominal');
        $nominal = preg_replace("/[^0-9]/", "", $nominal);
        $nominal = floatval($nominal);

        $out = array();
        $conf_bunga = $this->bungaModel->get_key_val();
        $denda_hari = sprintf('%02d', ($conf_bunga['denda_hari'] ?? 0));
        $biaya_admin = $conf_bunga['biaya_adm'] ?? 0;
        $persen_bunga = $conf_bunga['bg_pinjam'] ?? 0;
        $angsuran_pokok = $lama_ags > 0 ? ($nominal / $lama_ags) : 0;
        $tgl_pinjam = date('Y-m-d');
        
        for ($i=1; $i <= $lama_ags; $i++) { 
            $odat = array();
            $odat['angsuran_pokok'] = number_format($angsuran_pokok);
            $odat['tgl_pinjam'] = $tgl_pinjam;
            
            if(($conf_bunga['pinjaman_bunga_tipe'] ?? 'B') == 'A') {
                $biaya_bunga = ($angsuran_pokok * $persen_bunga) / 100;
            } else {
                $biaya_bunga = ($nominal * $persen_bunga) / 100;
            }
            $odat['biaya_adm'] = number_format($biaya_admin);
            $odat['biaya_bunga'] = number_format($biaya_bunga);
            $odat['jumlah_ags'] = number_format($angsuran_pokok + $biaya_admin + $biaya_bunga);
            $tgl_tempo_var = substr($tgl_pinjam, 0, 7) . '-01';
            $tgl_tempo = date("Y-m-d", strtotime($tgl_tempo_var . " +".$i." month"));
            $tgl_tempo = substr($tgl_tempo, 0, 7) . '-' . $denda_hari;
            $odat['tgl_tempo'] = jin_date_ina($tgl_tempo);
            $out[] = $odat;
        }

        if(!empty($out)) {
            $html = '<h3>Simulasi Pinjaman</h3>';
            $html .= '<table class="table">';
            $html .= '  <tr>';
            $html .= '      <th style="text-align: center;">Ags Ke</th>';
            $html .= '      <th style="text-align: center;">Tanggal Tempo</th>';
            $html .= '      <th style="text-align: center;">Angsuran Pokok</th>';
            $html .= '      <th style="text-align: center;">Biaya Bunga</th>';
            $html .= '      <th style="text-align: center;">Biaya Admin</th>';
            $html .= '      <th style="text-align: center;">Jumlah Tagihan</th>';
            $html .= '  </tr>';
            $no = 1;
            foreach ($out as $val) {
                $html .= '<tr>';
                $html .= '  <td style="text-align: center;">'.$no.'</td>';
                $html .= '  <td style="text-align: center;">'.$val['tgl_tempo'].'</td>';
                $html .= '  <td style="text-align: center;">'.$val['angsuran_pokok'].'</td>';
                $html .= '  <td style="text-align: center;">'.$val['biaya_bunga'].'</td>';
                $html .= '  <td style="text-align: center;">'.$val['biaya_adm'].'</td>';
                $html .= '  <td style="text-align: center;">'.$val['jumlah_ags'].'</td>';
                $html .= '</tr>';
                $no++;
            }
            $html .= '</table>';
            return $this->response->setBody($html);
        }
        return $this->response->setBody('');
    }

    public function edit() {
        $res = $this->pinjamanModel->pengajuan_edit();
        return $this->response->setBody($res);
    }

    public function view() {
        $this->_cek_login();
        $user_id = session()->get('u_name');
        $this->data['user_id'] = $user_id;
        $this->data['row'] = $this->memberModel->get_data_anggota($user_id);
        $this->data["data_jns_simpanan"] = $this->lapKasAnggotaModel->get_jenis_simpan();
        $this->data['data_pengajuan'] = $this->memberModel->get_last_pengajuan();
        return view('themes/member_v', $this->data);
    }

    public function pengajuan() {
        $this->_cek_login();
        //editable
        $this->data['css_files'][] = base_url() . 'assets/extra/bootstrap3-editable/css/bootstrap-editable.css';
        $this->data['js_files'][] = base_url() . 'assets/extra/bootstrap3-editable/js/bootstrap-editable.min.js';

        $this->data['jenis_ags'] = $this->pinjamanModel->get_data_angsuran();

        return view('themes/member_pengajuan_v', $this->data);        
    }

    public function ajaxPengajuan() {
        $out = $this->memberModel->get_pengajuan();
        return $this->response->setJSON($out);
    }

    public function pengajuanBatal($id) {
        $this->_cek_login();
        if ($this->memberModel->pengajuan_batal($id)) {
            session()->setFlashdata('ajuan_batal', 'Y');
        } else {
            session()->setFlashdata('ajuan_batal', 'N');
        }
        return redirect()->to(site_url('member/pengajuan'));
    }

    public function pengajuanBaru() {
        $this->_cek_login();

        //number_format
        $this->data['js_files'][] = base_url() . 'assets/extra/fungsi/number_format.js';

        $lama_ags = $this->pinjamanModel->get_data_angsuran();
        $lama_ags_arr = array();
        foreach ($lama_ags as $row) {
            $lama_ags_arr[$row->ket] = $row->ket . ' bln';
        }
        $this->data['lama_ags'] = $lama_ags_arr;
        $this->data['tersimpan'] = '';
        if ($this->request->getPost('submit')) {
            if ($this->memberModel->validasi_pengajuan($this->request)) {
                $pengajuan_simpan = $this->memberModel->pengajuan_simpan($this->request);
                if ($pengajuan_simpan) {
                    session()->setFlashdata('ajuan_baru', 'Y');
                    return redirect()->to(site_url('member/pengajuan'));
                } else {
                    $this->data['tersimpan'] = 'N';
                }
            }
        }
        return view('themes/member_pengajuan_baru_v', $this->data);        
    }

    public function pinjamanDetil($id) {
        $this->_cek_login();
        $this->data['simulasi_tagihan'] = $this->pinjamanModel->get_simulasi_pinjaman($id);
        return view('themes/member_pinjaman_detil_v', $this->data);
    }

    public function lapSimpanan() {
        $this->_cek_login();
        return view('themes/member_simpanan_v', $this->data);
    }

    public function ajaxLapSimpanan() {
        $out = $this->memberModel->get_simpanan();
        return $this->response->setJSON($out);
    }

    public function lapPinjaman() {
        $this->_cek_login();
        return view('themes/member_pinjaman_v', $this->data);
    }

    public function ajaxLapPinjaman() {
        $out = $this->memberModel->get_pinjaman();
        return $this->response->setJSON($out);
    }

    public function lapBayar() {
        $this->_cek_login();
        return view('themes/member_bayar_v', $this->data);
    }

    public function ajaxLapBayar() {
        $out = $this->memberModel->get_bayar();
        return $this->response->setJSON($out);
    }

    public function ubahPass() {
        $this->_cek_login();
        $this->data['tersimpan'] = '';
        if ($this->request->getPost('submit')) {
            if ($this->memberModel->validasi_ubah_pass($this->request)) {
                if ($this->request->getPost('password_baru') == $this->request->getPost('ulangi_password_baru')) {
                    if ($this->memberModel->simpan($this->request)) {
                        $this->data['tersimpan'] = 'Y';
                    } else {
                        $this->data['tersimpan'] = 'N';
                    }
                } else {
                    $this->data['pesan'] = 'Password Tidak Sama, Silahkan Ulangi';
                }
            }
        }        
        return view('themes/member_ubah_pass_v', $this->data);
    }

    public function ubahPic() {
        $this->_cek_login();
        $this->data['tersimpan'] = '';
        $this->data['error'] = '';
        if ($this->request->getPost('submit')) {
            $ubah_pic = $this->memberModel->ubah_pic($this->request);
            if ($ubah_pic['success'] == 'OK') {
                $this->data['tersimpan'] = 'Y';
            } else {
                $this->data['tersimpan'] = 'N';
                $this->data['error'] = $ubah_pic['error'];
            }
        }
        $user_id = session()->get('u_name');
        $this->data['row'] = $this->memberModel->get_data_anggota($user_id);

        return view('themes/member_ubah_pic_v', $this->data);
    }

    public function logout() {
        $this->memberModel->logout();
        return redirect()->to(site_url('member'));
    }
}
