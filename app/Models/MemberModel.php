<?php

namespace App\Models;

use CodeIgniter\Model;

class MemberModel extends Model
{
    protected $table = 'tbl_anggota';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'nama', 'identitas', 'jk', 'tmp_lahir', 'tgl_lahir', 'status', 
        'agama', 'pekerjaan', 'alamat', 'kota', 'notelp', 'tgl_daftar', 
        'pass_word', 'departement', 'jabatan_id', 'aktif', 'file_pic'
    ];

    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
        helper('fungsi_helper');
    }

    public function validasi()
    {
        $validation = \Config\Services::validation();
        $validation->setRules([
            'u_name'    => 'required',
            'pass_word' => 'required'
        ]);

        return $validation->withRequest(\Config\Services::request())->run();
    }

    // cek status user, login atau tidak?
    public function cek_user()
    {
        $request = \Config\Services::request();
        $u_name = $request->getPost('u_name');
        $pass_word = sha1('nsi' . $request->getPost('pass_word'));

        $builder = $this->db->table('tbl_anggota');
        $builder->where('identitas', $u_name);
        $builder->where('pass_word', $pass_word);
        $builder->where('aktif', 'Y');
        $builder->limit(1);
        $query = $builder->get();

        if ($query->getNumRows() == 1) {
            $row = $query->getRow();
            $data = [
                'login'  => true,
                'u_name' => $row->id, 
                'level'  => 'member'
            ];
            session()->set($data);
            return true;
        } else {
            return false;
        }
    }

    public function get_data_anggota($id)
    {
        $builder = $this->db->table('tbl_anggota');
        $builder->where('aktif', 'Y');
        $builder->where('id', $id);
        $query = $builder->get();
        if ($query->getNumRows() > 0) {
            return $query->getRow();
        }
        return null;
    }

    // UBAH PASS
    public function validasi_ubah_pass()
    {
        $validation = \Config\Services::validation();
        $validation->setRules([
            'password_lama'        => 'required',
            'password_baru'        => 'required',
            'ulangi_password_baru' => 'required'
        ]);

        return $validation->withRequest(\Config\Services::request())->run();
    }

    public function cek_pass_lama($user_id)
    {
        $request = \Config\Services::request();
        $pass_word = sha1('nsi' . $request->getPost('password_lama'));
        
        $builder = $this->db->table('tbl_anggota');
        $builder->select('id, pass_word');
        $builder->where('id', $user_id);
        $builder->where('pass_word', $pass_word);
        $builder->limit(1);
        $query = $builder->get();

        if ($query->getNumRows() > 0) {
            return $query->getResult();
        } else {
            return false;
        }
    }

    public function simpan()
    {
        $request = \Config\Services::request();
        $user_id = session()->get('u_name');
        $data_user = $this->cek_pass_lama($user_id);
        
        if ($data_user) {
            $pass_word = sha1('nsi' . $request->getPost('password_baru'));
            $data = ['pass_word' => $pass_word];
            
            return $this->db->table('tbl_anggota')->where('id', $user_id)->update($data);
        } else {
            return false;
        }
    }

    // PENGAJUAN
    public function validasi_pengajuan()
    {
        $validation = \Config\Services::validation();
        $validation->setRules([
            'nominal'    => 'required',
            'jenis'      => 'required',
            'keterangan' => 'required'
        ]);

        return $validation->withRequest(\Config\Services::request())->run();
    }

    public function pengajuan_simpan()
    {
        $request = \Config\Services::request();
        $user_id = session()->get('u_name');
        
        $jenis = $request->getPost('jenis');
        $lama_ags = $request->getPost('lama_ags');
        $nominal = preg_replace('/\D/', '', $request->getPost('nominal') ?? '0');
        
        if (date("d") >= 21) {
            $bln_1 = date("Y-m") . '-21';
            $bln_2 = date("Y-m", strtotime("+1 month")) . '-20';
        } else {
            $bln_1 = date("Y-m", strtotime("-1 month")) . '-21';
            $bln_2 = date("Y-m") . '-20';
        }

        $builder = $this->db->table('tbl_pengajuan');
        $builder->selectMax('no_ajuan');
        $builder->where('DATE(tgl_input) >=', $bln_1);
        $builder->where('DATE(tgl_input) <=', $bln_2);
        $builder->where('jenis', $jenis);
        $query = $builder->get();

        $no_ajuan = 1;
        if ($query->getNumRows() > 0) {
            $row = $query->getRow();
            if ($row && $row->no_ajuan) {
                $no_ajuan = $row->no_ajuan + 1;
            }
        }

        $ajuan_id = '';
        if ($jenis == 'Biasa') {
            $ajuan_id .= 'B';
        }
        if ($jenis == 'Darurat') {
            $lama_ags = 1;
            $ajuan_id .= 'D';
        }
        if ($jenis == 'Barang') {
            $ajuan_id .= 'BR';
        }

        if (date("d") >= 21) {
            $ajuan_id .= '.' . substr(date("Y", strtotime("+1 month")), 2, 2);
            $ajuan_id .= '.' . date("m", strtotime("+1 month"));
        } else {
            $ajuan_id .= '.' . substr(date("Y"), 2, 2);
            $ajuan_id .= '.' . date("m");
        }
        $ajuan_id .= '.' . sprintf("%03d", $no_ajuan);

        $data = [
            'no_ajuan'   => $no_ajuan,
            'ajuan_id'   => $ajuan_id,
            'anggota_id' => $user_id,
            'nominal'    => $nominal,
            'jenis'      => $jenis,
            'lama_ags'   => $lama_ags,
            'keterangan' => $request->getPost('keterangan'),
            'tgl_input'  => date('Y-m-d H:i:s'),
            'tgl_update' => date('Y-m-d H:i:s'),
            'status'     => 0
        ];

        return $this->db->table('tbl_pengajuan')->insert($data);
    }

    public function pengajuan_batal($id)
    {
        $user_id = session()->get('u_name');
        $data = ['status' => 4];
        
        return $this->db->table('tbl_pengajuan')
            ->where('id', $id)
            ->where('status', 0)
            ->where('anggota_id', $user_id)
            ->update($data);
    }

    public function get_last_pengajuan()
    {
        $user_id = session()->get('u_name');
        $builder = $this->db->table('tbl_pengajuan');
        $builder->where('anggota_id', $user_id);
        $builder->orderBy('tgl_update', 'desc');
        $builder->limit(1);
        $query = $builder->get();
        if ($query->getNumRows() > 0) {
            return $query->getRow();
        }
        return false;
    }

    public function import_db($data)
    {
        if (is_array($data)) {
            $pair_arr = [];
            foreach ($data as $rows) {
                $pair = [];
                foreach ($rows as $key => $val) {
                    if ($key == 'A') { $pair['nama'] = $val; }
                    if ($key == 'B') { $pair['identitas'] = $val; }
                    if ($key == 'C') { $pair['jk'] = $val; }
                    if ($key == 'D') { $pair['tmp_lahir'] = $val; }
                    if ($key == 'E') { $pair['tgl_lahir'] = $val; }
                    if ($key == 'F') { $pair['status'] = $val; }
                    if ($key == 'G') { $pair['agama'] = $val; }
                    if ($key == 'H') { $pair['pekerjaan'] = $val; }
                    if ($key == 'I') { $pair['alamat'] = $val; }
                    if ($key == 'J') { $pair['kota'] = $val; }
                    if ($key == 'K') { $pair['notelp'] = $val; }
                    if ($key == 'L') { $pair['tgl_daftar'] = $val; }
                    if ($key == 'M') { $pair['pass_word'] = sha1('nsi' . $val); }
                    if ($key == 'N') { $pair['departement'] = $val; }
                }
                $pair['jabatan_id'] = 2;
                $pair_arr[] = $pair;
            }
            return $this->db->table('tbl_anggota')->insertBatch($pair_arr);
        } else {
            return false;
        }
    }

    public function ubah_pic()
    {
        $out = ['error' => '', 'success' => ''];
        $user_id = session()->get('u_name');
        
        $row = $this->db->table('tbl_anggota')
            ->select('file_pic')
            ->where('id', $user_id)
            ->get()
            ->getRow();

        $file_lama = $row ? $row->file_pic : '';

        $request = \Config\Services::request();
        $file = $request->getFile('file_pic'); // input name "file_pic"

        if (!$file || !$file->isValid()) {
            $out['error'] = 'Invalid file or no file uploaded.';
            return $out;
        }

        if ($file->getSizeByUnit('kb') > 1024) {
            $out['error'] = 'File size is too large (max 1MB).';
            return $out;
        }

        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        if (!in_array($file->getMimeType(), $allowedTypes)) {
            $out['error'] = 'Invalid file type. Only JPG, PNG, and GIF allowed.';
            return $out;
        }

        $newName = $file->getRandomName();
        $uploadDir = FCPATH . 'uploads/anggota/';
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        if ($file->move($uploadDir, $newName)) {
            // Resize image using CI4 Image manipulation
            try {
                \Config\Services::image()
                    ->withFile($uploadDir . $newName)
                    ->resize(250, 250, true, 'height')
                    ->save($uploadDir . $newName);
            } catch (\Exception $e) {
                // Ignore resize failures or set error
            }

            // Success
            $this->db->table('tbl_anggota')->where('id', $user_id)->update(['file_pic' => $newName]);

            // Hapus file lama
            if ($file_lama != '') {
                $file_lama_path = $uploadDir . $file_lama;
                if (file_exists($file_lama_path)) {
                    unlink($file_lama_path);
                }
            }
            $out['success'] = 'OK';
        } else {
            $out['error'] = 'Failed to move uploaded file.';
        }

        return $out;
    }

    public function logout()
    {
        session()->remove(['u_name', 'login', 'level']);
        session()->destroy();
    }

    public function get_pengajuan()
    {
        $request = \Config\Services::request();
        $user_id = session()->get('u_name');

        $offset = $request->getPost('offset') ?? 0;
        $limit = $request->getPost('limit') ?? 10;
        
        $where = " AND anggota_id = " . (int)$user_id;
        $order_by = " ORDER BY tgl_input DESC";
        $sql_limit = " LIMIT " . (int)$offset . "," . (int)$limit . " ";
        
        $sql_tampil = "SELECT * FROM tbl_pengajuan WHERE 1=1 " . $where . " " . $order_by . " " . $sql_limit;
        $query = $this->db->query($sql_tampil);
        $data_list = $query->getResult();

        $sql_total = "SELECT id FROM tbl_pengajuan WHERE 1=1 " . $where;
        $query_total = $this->db->query($sql_total);
        $total = $query_total->getNumRows();

        $data_list_i = [];
        foreach ($data_list as $key => $val) {
            $tgl_arr = explode(' ', $val->tgl_input);
            $tgl = $tgl_arr[0];
            $val->tgl_input_txt = jin_date_ina($tgl);
            $val->tgl_update_txt = jin_date_ina($tgl);
            $val->tgl_cair_txt = jin_date_ina($val->tgl_cair);
            $val->tgl_input = substr($val->tgl_input, 0, 16);
            $val->tgl_update = substr($val->tgl_update, 0, 16);
            $val->nominal = number_format($val->nominal);
            $data_list_i[$key] = $val;
        }

        return ['rows' => $data_list_i, 'total' => $total];
    }

    public function get_simpanan()
    {
        $request = \Config\Services::request();
        $user_id = session()->get('u_name');

        $offset = $request->getPost('offset') ?? 0;
        $limit = $request->getPost('limit') ?? 10;
        
        $where = " AND anggota_id = " . (int)$user_id;
        $order_by = " ORDER BY tgl_transaksi DESC";
        $sql_limit = " LIMIT " . (int)$offset . "," . (int)$limit . " ";
        
        $sql_tampil = "SELECT * FROM tbl_trans_sp WHERE 1=1 " . $where . " " . $order_by . " " . $sql_limit;
        $query = $this->db->query($sql_tampil);
        $data_list = $query->getResult();

        $sql_total = "SELECT id FROM tbl_trans_sp WHERE 1=1 " . $where;
        $query_total = $this->db->query($sql_total);
        $total = $query_total->getNumRows();

        $data_list_i = [];
        foreach ($data_list as $key => $val) {
            $tgl_arr = explode(' ', $val->tgl_transaksi);
            $tgl = $tgl_arr[0];
            $val->tgl_transaksi = jin_date_ina($tgl);
            $val->jumlah = number_format($val->jumlah);
            $data_list_i[$key] = $val;
        }

        return ['rows' => $data_list_i, 'total' => $total];
    }

    public function get_pinjaman()
    {
        $request = \Config\Services::request();
        $user_id = session()->get('u_name');

        $offset = $request->getPost('offset') ?? 0;
        $limit = $request->getPost('limit') ?? 10;
        
        $where = " AND anggota_id = " . (int)$user_id;
        $order_by = " ORDER BY tgl_pinjam DESC";
        $sql_limit = " LIMIT " . (int)$offset . "," . (int)$limit . " ";
        
        $sql_tampil = "SELECT * FROM v_hitung_pinjaman WHERE 1=1 " . $where . " " . $order_by . " " . $sql_limit;
        $query = $this->db->query($sql_tampil);
        $data_list = $query->getResult();

        $sql_total = "SELECT id FROM v_hitung_pinjaman WHERE 1=1 " . $where;
        $query_total = $this->db->query($sql_total);
        $total = $query_total->getNumRows();

        $data_list_i = [];
        foreach ($data_list as $key => $val) {
            $tgl_arr = explode(' ', $val->tgl_pinjam);
            $tgl = $tgl_arr[0];
            $val->tgl_pinjam = jin_date_ina($tgl, 'pendek');
            $tgl_arr = explode(' ', $val->tempo);
            $tgl = $tgl_arr[0];
            $val->tempo = jin_date_ina($tgl, 'pendek');
            $val->jumlah = number_format($val->jumlah);
            $val->biaya_adm = number_format($val->biaya_adm);
            $val->pokok_angsuran = number_format($val->pokok_angsuran);
            $val->bunga_pinjaman = number_format($val->bunga_pinjaman);
            $val->ags_per_bulan = number_format($val->ags_per_bulan);
            $val->tagihan = number_format($val->tagihan);
            $data_list_i[$key] = $val;
        }

        return ['rows' => $data_list_i, 'total' => $total];
    }

    public function get_bayar()
    {
        $request = \Config\Services::request();
        $user_id = session()->get('u_name');

        $offset = $request->getPost('offset') ?? 0;
        $limit = $request->getPost('limit') ?? 10;
        
        $where = " AND tbl_pinjaman_h.anggota_id = " . (int)$user_id;
        $order_by = " ORDER BY tbl_pinjaman_d.tgl_bayar DESC";
        $sql_limit = " LIMIT " . (int)$offset . "," . (int)$limit . " ";
        
        $sql_tampil = "SELECT 
                tbl_pinjaman_d.tgl_bayar AS tgl_bayar,
                tbl_pinjaman_d.angsuran_ke AS angsuran_ke,
                tbl_pinjaman_d.jumlah_bayar AS jumlah_bayar,
                tbl_pinjaman_d.denda_rp AS denda_rp,
                tbl_pinjaman_d.ket_bayar AS ket_bayar,
                tbl_pinjaman_d.keterangan AS keterangan
             FROM tbl_pinjaman_d 
             LEFT JOIN tbl_pinjaman_h ON tbl_pinjaman_h.id = tbl_pinjaman_d.pinjam_id
             WHERE 1=1 
             " . $where . " " . $order_by . " " . $sql_limit;
        
        $query = $this->db->query($sql_tampil);
        $data_list = $query->getResult();

        $sql_total = "SELECT tbl_pinjaman_d.id 
            FROM tbl_pinjaman_d 
            LEFT JOIN tbl_pinjaman_h ON tbl_pinjaman_h.id = tbl_pinjaman_d.pinjam_id
            WHERE 1=1 " . $where;
        $query_total = $this->db->query($sql_total);
        $total = $query_total->getNumRows();

        $data_list_i = [];
        foreach ($data_list as $key => $val) {
            $tgl_arr = explode(' ', $val->tgl_bayar);
            $tgl = $tgl_arr[0];
            $val->tgl_bayar = jin_date_ina($tgl, 'pendek');
            $val->jumlah_bayar = number_format($val->jumlah_bayar);
            $val->denda_rp = number_format($val->denda_rp);
            $data_list_i[$key] = $val;
        }

        return ['rows' => $data_list_i, 'total' => $total];
    }
}
