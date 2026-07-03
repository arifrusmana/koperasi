<?php

namespace App\Controllers;

use App\Models\DataBarangModel;

class DataBarang extends BaseController
{
    protected $dataBarangModel;

    public function __construct()
    {
        $this->dataBarangModel = new DataBarangModel();
    }

    public function index()
    {
        $this->data['judul_browser'] = 'Setting';
        $this->data['judul_utama'] = 'Setting';
        $this->data['judul_sub'] = 'Data Barang';

        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/default/easyui.css';
        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/icon.css';
        $this->data['js_files'][] = base_url() . 'assets/easyui/jquery.easyui.min.js';

        $this->data['isi'] = view('data_barang_list_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function ajaxList()
    {
        $offset = $this->request->getPost('page') ? intval($this->request->getPost('page')) : 1;
        $limit = $this->request->getPost('rows') ? intval($this->request->getPost('rows')) : 10;
        $sort = $this->request->getPost('sort') ?? 'id';
        $order = $this->request->getPost('order') ?? 'asc';
        
        $offset = ($offset - 1) * $limit;
        
        $builder = $this->dataBarangModel;
        
        $count = $builder->countAllResults(false);
        $data = $builder->orderBy($sort, $order)->findAll($limit, $offset);
        
        $rows = [];
        $i = 0;
        foreach ($data as $r) {
            $rows[$i]['id'] = $r['id'];
            $rows[$i]['id_txt'] = 'BRG' . sprintf('%04d', $r['id']);
            $rows[$i]['nm_barang'] = $r['nm_barang'];
            $rows[$i]['type'] = $r['type'];
            $rows[$i]['merk'] = $r['merk'];
            $rows[$i]['harga'] = number_format($r['harga']);
            $rows[$i]['jml_brg'] = $r['jml_brg'];
            $rows[$i]['ket'] = $r['ket'];
            $i++;
        }
        
        $result = ['total' => $count, 'rows' => $rows];
        return $this->response->setJSON($result);
    }

    public function create()
    {
        $data = [
            'nm_barang' => $this->request->getPost('nm_barang'),
            'type'      => $this->request->getPost('type'),
            'merk'      => $this->request->getPost('merk'),
            'harga'     => str_replace(',', '', $this->request->getPost('harga') ?? '0'),
            'jml_brg'   => $this->request->getPost('jml_brg') ?? 0,
            'ket'       => $this->request->getPost('ket')
        ];
        
        if ($this->dataBarangModel->insert($data)) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil disimpan </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Gagal menyimpan data. </div>']);
        }
    }

    public function update($id = null)
    {
        $data = [
            'nm_barang' => $this->request->getPost('nm_barang'),
            'type'      => $this->request->getPost('type'),
            'merk'      => $this->request->getPost('merk'),
            'harga'     => str_replace(',', '', $this->request->getPost('harga') ?? '0'),
            'jml_brg'   => $this->request->getPost('jml_brg') ?? 0,
            'ket'       => $this->request->getPost('ket')
        ];
        
        if ($this->dataBarangModel->update($id, $data)) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil diubah </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Gagal mengubah data. </div>']);
        }
    }

    public function delete()
    {
        $id = intval($this->request->getPost('id'));
        if ($this->dataBarangModel->delete($id)) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil dihapus </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Gagal menghapus data. </div>']);
        }
    }
}
