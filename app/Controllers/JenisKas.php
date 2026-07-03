<?php

namespace App\Controllers;

use App\Models\JenisKasModel;

class JenisKas extends BaseController
{
    protected $jenisKasModel;

    public function __construct()
    {
        $this->jenisKasModel = new JenisKasModel();
    }

    public function index()
    {
        $this->data['judul_browser'] = 'Setting';
        $this->data['judul_utama'] = 'Setting';
        $this->data['judul_sub'] = 'Data Kas';

        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/default/easyui.css';
        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/icon.css';
        $this->data['js_files'][] = base_url() . 'assets/easyui/jquery.easyui.min.js';

        $this->data['isi'] = view('jenis_kas_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function ajaxList()
    {
        $offset = $this->request->getPost('page') ? intval($this->request->getPost('page')) : 1;
        $limit = $this->request->getPost('rows') ? intval($this->request->getPost('rows')) : 10;
        $sort = $this->request->getPost('sort') ?? 'id';
        $order = $this->request->getPost('order') ?? 'asc';
        
        $offset = ($offset - 1) * $limit;
        
        $builder = $this->jenisKasModel;
        
        $count = $builder->countAllResults(false);
        $data = $builder->orderBy($sort, $order)->findAll($limit, $offset);
        
        $rows = [];
        $i = 0;
        foreach ($data as $r) {
            $rows[$i]['id'] = $r['id'];
            $rows[$i]['nama'] = $r['nama'];
            $rows[$i]['aktif'] = ($r['aktif'] == 'Y') ? 'Ya' : 'Tidak';
            $rows[$i]['tmpl_simpan'] = ($r['tmpl_simpan'] == 'Y') ? 'Ya' : 'Tidak';
            $rows[$i]['tmpl_penarikan'] = ($r['tmpl_penarikan'] == 'Y') ? 'Ya' : 'Tidak';
            $rows[$i]['tmpl_pinjaman'] = ($r['tmpl_pinjaman'] == 'Y') ? 'Ya' : 'Tidak';
            $rows[$i]['tmpl_bayar'] = ($r['tmpl_bayar'] == 'Y') ? 'Ya' : 'Tidak';
            $rows[$i]['tmpl_pemasukan'] = ($r['tmpl_pemasukan'] == 'Y') ? 'Ya' : 'Tidak';
            $rows[$i]['tmpl_pengeluaran'] = ($r['tmpl_pengeluaran'] == 'Y') ? 'Ya' : 'Tidak';
            $rows[$i]['tmpl_transfer'] = ($r['tmpl_transfer'] == 'Y') ? 'Ya' : 'Tidak';
            $i++;
        }
        
        $result = ['total' => $count, 'rows' => $rows];
        return $this->response->setJSON($result);
    }

    public function create()
    {
        $data = [
            'nama'             => $this->request->getPost('nama'),
            'aktif'            => $this->request->getPost('aktif') ?? 'Y',
            'tmpl_simpan'      => $this->request->getPost('tmpl_simpan') ?? 'Y',
            'tmpl_penarikan'   => $this->request->getPost('tmpl_penarikan') ?? 'Y',
            'tmpl_pinjaman'    => $this->request->getPost('tmpl_pinjaman') ?? 'Y',
            'tmpl_bayar'       => $this->request->getPost('tmpl_bayar') ?? 'Y',
            'tmpl_pemasukan'   => $this->request->getPost('tmpl_pemasukan') ?? 'Y',
            'tmpl_pengeluaran' => $this->request->getPost('tmpl_pengeluaran') ?? 'Y',
            'tmpl_transfer'    => $this->request->getPost('tmpl_transfer') ?? 'Y'
        ];
        
        if ($this->jenisKasModel->insert($data)) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil disimpan </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Gagal menyimpan data. </div>']);
        }
    }

    public function update($id = null)
    {
        $data = [
            'nama'             => $this->request->getPost('nama'),
            'aktif'            => $this->request->getPost('aktif'),
            'tmpl_simpan'      => $this->request->getPost('tmpl_simpan'),
            'tmpl_penarikan'   => $this->request->getPost('tmpl_penarikan'),
            'tmpl_pinjaman'    => $this->request->getPost('tmpl_pinjaman'),
            'tmpl_bayar'       => $this->request->getPost('tmpl_bayar'),
            'tmpl_pemasukan'   => $this->request->getPost('tmpl_pemasukan'),
            'tmpl_pengeluaran' => $this->request->getPost('tmpl_pengeluaran'),
            'tmpl_transfer'    => $this->request->getPost('tmpl_transfer')
        ];
        
        if ($this->jenisKasModel->update($id, $data)) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil diubah </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Gagal mengubah data. </div>']);
        }
    }

    public function delete()
    {
        $id = intval($this->request->getPost('id'));
        if ($this->jenisKasModel->delete($id)) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil dihapus </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Gagal menghapus data. </div>']);
        }
    }
}
