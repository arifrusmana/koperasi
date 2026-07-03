<?php

namespace App\Controllers;

use App\Models\MemberModel;

class Anggota extends BaseController
{
    protected $memberModel;

    public function __construct()
    {
        $this->memberModel = new MemberModel();
    }

    public function index()
    {
        $this->data['judul_browser'] = 'Data';
        $this->data['judul_utama'] = 'Data';
        $this->data['judul_sub'] = 'Anggota <a href="' . site_url('anggota/import') . '" class="btn btn-sm btn-success">Import Data</a>';

        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/default/easyui.css';
        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/icon.css';
        $this->data['js_files'][] = base_url() . 'assets/easyui/jquery.easyui.min.js';

        // fetch pekerjaan
        $db = \Config\Database::connect();
        $this->data['pekerjaan'] = $db->table('pekerjaan')->get()->getResult();

        $this->data['isi'] = view('anggota_list_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function ajaxList()
    {
        $offset = $this->request->getPost('page') ? intval($this->request->getPost('page')) : 1;
        $limit = $this->request->getPost('rows') ? intval($this->request->getPost('rows')) : 10;
        $sort = $this->request->getPost('sort') ?? 'id';
        $order = $this->request->getPost('order') ?? 'asc';
        $cari_nama = $this->request->getPost('cari_nama') ?? '';
        
        $offset = ($offset - 1) * $limit;
        
        $builder = $this->memberModel;
        if ($cari_nama != '') {
            $builder = $builder->like('nama', $cari_nama)
                               ->orLike('identitas', $cari_nama)
                               ->orLike('id', str_replace('AG', '', $cari_nama));
        }
        
        $count = $builder->countAllResults(false);
        $data = $builder->orderBy($sort, $order)->findAll($limit, $offset);
        
        $rows = [];
        $i = 0;
        foreach ($data as $r) {
            $rows[$i]['id'] = $r['id'];
            if ($r['file_pic'] == '') {
                $rows[$i]['photo'] = '<div style="text-align: center;"><img src="' . base_url() . 'assets/theme_admin/img/photo.jpg" alt="default" width="30" height="40" /></div>';
            } else {
                $rows[$i]['photo'] = '<div style="text-align: center;"><a class="image-thumbnail" href="' . base_url() . 'uploads/anggota/' . $r['file_pic'] . '" target="_blank"><img src="' . base_url() . 'uploads/anggota/' . $r['file_pic'] . '" alt="Foto" width="30" height="40" /></a></div>';
            }
            $rows[$i]['id_anggota'] = 'AG' . sprintf('%04d', $r['id']);
            $rows[$i]['identitas'] = $r['identitas'];
            $rows[$i]['nama'] = $r['nama'];
            $rows[$i]['jk'] = ($r['jk'] == 'L') ? 'Laki-laki' : 'Perempuan';
            $rows[$i]['departement'] = $r['departement'];
            $rows[$i]['tgl_daftar'] = jin_date_ina($r['tgl_daftar']);
            $rows[$i]['aktif'] = ($r['aktif'] == 'Y') ? 'Aktif' : 'Non Aktif';
            
            // forms load bindings
            $rows[$i]['tmp_lahir'] = $r['tmp_lahir'];
            $rows[$i]['tgl_lahir'] = $r['tgl_lahir'];
            $rows[$i]['status'] = $r['status'];
            $rows[$i]['agama'] = $r['agama'];
            $rows[$i]['pekerjaan'] = $r['pekerjaan'];
            $rows[$i]['alamat'] = $r['alamat'];
            $rows[$i]['kota'] = $r['kota'];
            $rows[$i]['notelp'] = $r['notelp'];
            $rows[$i]['jabatan_id'] = $r['jabatan_id'];
            $i++;
        }
        
        $result = ['total' => $count, 'rows' => $rows];
        return $this->response->setJSON($result);
    }

    public function create()
    {
        $pass = $this->request->getPost('pass_word');
        $hashed = !empty($pass) ? sha1('nsi' . $pass) : sha1('nsi123456');
        
        $file = $this->request->getFile('file_pic');
        $file_name = '';
        if ($file && $file->isValid()) {
            $file_name = $file->getRandomName();
            $file->move(FCPATH . 'uploads/anggota/', $file_name);
            try {
                \Config\Services::image()
                    ->withFile(FCPATH . 'uploads/anggota/' . $file_name)
                    ->resize(250, 250, true, 'height')
                    ->save(FCPATH . 'uploads/anggota/' . $file_name);
            } catch (\Exception $e) {}
        }
        
        $data = [
            'nama'        => $this->request->getPost('nama'),
            'identitas'   => $this->request->getPost('identitas'),
            'jk'          => $this->request->getPost('jk'),
            'tmp_lahir'   => $this->request->getPost('tmp_lahir'),
            'tgl_lahir'   => $this->request->getPost('tgl_lahir'),
            'status'      => $this->request->getPost('status'),
            'departement' => $this->request->getPost('departement'),
            'pekerjaan'   => $this->request->getPost('pekerjaan'),
            'agama'       => $this->request->getPost('agama'),
            'alamat'      => $this->request->getPost('alamat'),
            'kota'        => $this->request->getPost('kota'),
            'notelp'      => $this->request->getPost('notelp'),
            'tgl_daftar'  => $this->request->getPost('tgl_daftar'),
            'jabatan_id'  => $this->request->getPost('jabatan_id') ?? 2,
            'pass_word'   => $hashed,
            'aktif'       => $this->request->getPost('aktif') ?? 'Y',
            'file_pic'    => $file_name
        ];
        
        if ($this->memberModel->insert($data)) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil disimpan </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Gagal menyimpan data. </div>']);
        }
    }

    public function update($id = null)
    {
        $row = $this->memberModel->find($id);
        if (!$row) {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Anggota tidak ditemukan.']);
        }
        
        $pass = $this->request->getPost('pass_word');
        $file = $this->request->getFile('file_pic');
        
        $file_name = $row['file_pic'];
        if ($file && $file->isValid()) {
            if ($file_name != '' && file_exists(FCPATH . 'uploads/anggota/' . $file_name)) {
                @unlink(FCPATH . 'uploads/anggota/' . $file_name);
            }
            $file_name = $file->getRandomName();
            $file->move(FCPATH . 'uploads/anggota/', $file_name);
            try {
                \Config\Services::image()
                    ->withFile(FCPATH . 'uploads/anggota/' . $file_name)
                    ->resize(250, 250, true, 'height')
                    ->save(FCPATH . 'uploads/anggota/' . $file_name);
            } catch (\Exception $e) {}
        }
        
        $data = [
            'nama'        => $this->request->getPost('nama'),
            'identitas'   => $this->request->getPost('identitas'),
            'jk'          => $this->request->getPost('jk'),
            'tmp_lahir'   => $this->request->getPost('tmp_lahir'),
            'tgl_lahir'   => $this->request->getPost('tgl_lahir'),
            'status'      => $this->request->getPost('status'),
            'departement' => $this->request->getPost('departement'),
            'pekerjaan'   => $this->request->getPost('pekerjaan'),
            'agama'       => $this->request->getPost('agama'),
            'alamat'      => $this->request->getPost('alamat'),
            'kota'        => $this->request->getPost('kota'),
            'notelp'      => $this->request->getPost('notelp'),
            'tgl_daftar'  => $this->request->getPost('tgl_daftar'),
            'jabatan_id'  => $this->request->getPost('jabatan_id'),
            'aktif'       => $this->request->getPost('aktif'),
            'file_pic'    => $file_name
        ];
        
        if (!empty($pass)) {
            $data['pass_word'] = sha1('nsi' . $pass);
        }
        
        if ($this->memberModel->update($id, $data)) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil diubah </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Gagal mengubah data. </div>']);
        }
    }

    public function delete()
    {
        $id = intval($this->request->getPost('id'));
        $row = $this->memberModel->find($id);
        if ($row) {
            if ($row['file_pic'] != '' && file_exists(FCPATH . 'uploads/anggota/' . $row['file_pic'])) {
                @unlink(FCPATH . 'uploads/anggota/' . $row['file_pic']);
            }
            if ($this->memberModel->delete($id)) {
                return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil dihapus </div>']);
            }
        }
        return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Gagal menghapus data. </div>']);
    }

    public function import()
    {
        $this->data['judul_browser'] = 'Import Data';
        $this->data['judul_utama'] = 'Import Data';
        $this->data['judul_sub'] = 'Anggota <a href="' . site_url('anggota') . '" class="btn btn-sm btn-success">Kembali</a>';

        if ($this->request->getPost('submit')) {
            $file = $this->request->getFile('import_anggota');
            if ($file && $file->isValid()) {
                $tempName = $file->getRandomName();
                $file->move(FCPATH . 'uploads/temp/', $tempName);
                $filePath = FCPATH . 'uploads/temp/' . $tempName;
                
                try {
                    $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
                    $spreadsheet = $reader->load($filePath);
                    $worksheet = $spreadsheet->getActiveSheet();
                    $highestRow = $worksheet->getHighestRow();
                    $highestColumn = $worksheet->getHighestColumn();
                    $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);
                    
                    $header = [];
                    $data_list_x = [];
                    
                    for ($row = 1; $row <= $highestRow; ++$row) {
                        for ($col = 1; $col <= $highestColumnIndex; ++$col) {
                            $cell = $worksheet->getCellByColumnAndRow($col, $row);
                            $val = $cell->getValue();
                            $kolom = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
                            if ($row === 1) {
                                if ($kolom == 'A') {
                                    $header[$kolom] = 'Nama';
                                } else {
                                    $header[$kolom] = $val;
                                }
                            } else {
                                $data_list_x[$row][$kolom] = $val;
                            }
                        }
                    }
                    
                    $data_list = [];
                    $no = 1;
                    foreach ($data_list_x as $data_kolom) {
                        if (empty($data_kolom['A']) || trim($data_kolom['A']) == '') {
                            continue;
                        }
                        foreach ($data_kolom as $kolom => $val) {
                            if (in_array($kolom, ['E', 'K', 'L'])) {
                                $val = ltrim($val, "'");
                            }
                            $data_list[$no][$kolom] = $val;
                        }
                        $no++;
                    }
                    
                    $this->data['header'] = $header;
                    $this->data['values'] = $data_list;
                } catch (\Exception $e) {
                    $this->data['error'] = 'Gagal membaca file Excel: ' . $e->getMessage();
                }
            } else {
                $this->data['error'] = 'Gagal mengunggah file.';
            }
        }

        $this->data['isi'] = view('anggota_import_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function importDb()
    {
        if ($this->request->getPost('submit')) {
            $data_import = $this->request->getPost('val_arr');
            if ($this->memberModel->import_db($data_import)) {
                session()->setFlashdata('import', 'OK');
            } else {
                session()->setFlashdata('import', 'NO');
            }
            
            // clear temp files
            $files = glob(FCPATH . 'uploads/temp/*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }
            return redirect()->to(site_url('anggota/import'));
        } else {
            session()->setFlashdata('import', 'NO');
            return redirect()->to(site_url('anggota/import'));
        }
    }

    public function importBatal()
    {
        $files = glob(FCPATH . 'uploads/temp/*');
        foreach ($files as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        session()->setFlashdata('import', 'BATAL');
        return redirect()->to(site_url('anggota/import'));
    }
}
