<?php

namespace App\Controllers;

use App\Models\JenisAngsuranModel;

class JenisAngsuran extends BaseController
{
    protected $jenisAngsuranModel;

    public function __construct()
    {
        $this->jenisAngsuranModel = new JenisAngsuranModel();
    }

    public function index()
    {
        $this->data['judul_browser'] = 'Setting';
        $this->data['judul_utama'] = 'Setting';
        $this->data['judul_sub'] = 'Lama Angsuran';

        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/default/easyui.css';
        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/icon.css';
        $this->data['js_files'][] = base_url() . 'assets/easyui/jquery.easyui.min.js';

        $this->data['isi'] = view('jenis_angsuran_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function ajaxList()
    {
        $offset = $this->request->getPost('page') ? intval($this->request->getPost('page')) : 1;
        $limit = $this->request->getPost('rows') ? intval($this->request->getPost('rows')) : 10;
        $sort = $this->request->getPost('sort') ?? 'id';
        $order = $this->request->getPost('order') ?? 'asc';
        
        $offset = ($offset - 1) * $limit;
        
        $builder = $this->jenisAngsuranModel;
        
        $count = $builder->countAllResults(false);
        $data = $builder->orderBy($sort, $order)->findAll($limit, $offset);
        
        $rows = [];
        $i = 0;
        foreach ($data as $r) {
            $rows[$i]['id'] = $r['id'];
            $rows[$i]['ket'] = $r['ket'];
            $rows[$i]['aktif'] = ($r['aktif'] == 'Y') ? 'Ya' : 'Tidak';
            $i++;
        }
        
        $result = ['total' => $count, 'rows' => $rows];
        return $this->response->setJSON($result);
    }

    public function create()
    {
        $data = [
            'ket'   => $this->request->getPost('ket') ?? 0,
            'aktif' => $this->request->getPost('aktif') ?? 'Y'
        ];
        
        if ($this->jenisAngsuranModel->insert($data)) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil disimpan </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Gagal menyimpan data. </div>']);
        }
    }

    public function update($id = null)
    {
        $data = [
            'ket'   => $this->request->getPost('ket') ?? 0,
            'aktif' => $this->request->getPost('aktif')
        ];
        
        if ($this->jenisAngsuranModel->update($id, $data)) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil diubah </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Gagal mengubah data. </div>']);
        }
    }

    public function delete()
    {
        $id = intval($this->request->getPost('id'));
        if ($this->jenisAngsuranModel->delete($id)) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil dihapus </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Gagal menghapus data. </div>']);
        }
    }
}
