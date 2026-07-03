<?php

namespace App\Controllers;

use App\Models\JenisAkunModel;

class JenisAkun extends BaseController
{
    protected $jenisAkunModel;

    public function __construct()
    {
        $this->jenisAkunModel = new JenisAkunModel();
    }

    public function index()
    {
        $this->data['judul_browser'] = 'Setting';
        $this->data['judul_utama'] = 'Setting';
        $this->data['judul_sub'] = 'Jenis Akun';

        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/default/easyui.css';
        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/icon.css';
        $this->data['js_files'][] = base_url() . 'assets/easyui/jquery.easyui.min.js';

        $this->data['isi'] = view('jenis_akun_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function ajaxList()
    {
        $offset = $this->request->getPost('page') ? intval($this->request->getPost('page')) : 1;
        $limit = $this->request->getPost('rows') ? intval($this->request->getPost('rows')) : 10;
        $sort = $this->request->getPost('sort') ?? 'id';
        $order = $this->request->getPost('order') ?? 'asc';
        
        $offset = ($offset - 1) * $limit;
        
        $builder = $this->jenisAkunModel;
        
        $count = $builder->countAllResults(false);
        $data = $builder->orderBy($sort, $order)->findAll($limit, $offset);
        
        $rows = [];
        $i = 0;
        foreach ($data as $r) {
            $rows[$i]['id'] = $r['id'];
            $rows[$i]['kd_aktiva'] = $r['kd_aktiva'];
            $rows[$i]['jns_trans'] = $r['jns_trans'];
            $rows[$i]['akun'] = $r['akun'];
            $rows[$i]['laba_rugi'] = !empty($r['laba_rugi']) ? $r['laba_rugi'] : '-';
            $rows[$i]['pemasukan'] = ($r['pemasukan'] == 'Y') ? 'Ya' : 'Tidak';
            $rows[$i]['pengeluaran'] = ($r['pengeluaran'] == 'Y') ? 'Ya' : 'Tidak';
            $rows[$i]['aktif'] = ($r['aktif'] == 'Y') ? 'Ya' : 'Tidak';
            $i++;
        }
        
        $result = ['total' => $count, 'rows' => $rows];
        return $this->response->setJSON($result);
    }

    public function create()
    {
        $data = [
            'kd_aktiva'   => $this->request->getPost('kd_aktiva'),
            'jns_trans'   => $this->request->getPost('jns_trans'),
            'akun'        => $this->request->getPost('akun'),
            'laba_rugi'   => $this->request->getPost('laba_rugi'),
            'pemasukan'   => $this->request->getPost('pemasukan') ?? 'N',
            'pengeluaran' => $this->request->getPost('pengeluaran') ?? 'N',
            'aktif'       => $this->request->getPost('aktif') ?? 'Y'
        ];
        
        if ($this->jenisAkunModel->insert($data)) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil disimpan </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Gagal menyimpan data. </div>']);
        }
    }

    public function update($id = null)
    {
        $data = [
            'kd_aktiva'   => $this->request->getPost('kd_aktiva'),
            'jns_trans'   => $this->request->getPost('jns_trans'),
            'akun'        => $this->request->getPost('akun'),
            'laba_rugi'   => $this->request->getPost('laba_rugi'),
            'pemasukan'   => $this->request->getPost('pemasukan') ?? 'N',
            'pengeluaran' => $this->request->getPost('pengeluaran') ?? 'N',
            'aktif'       => $this->request->getPost('aktif')
        ];
        
        if ($this->jenisAkunModel->update($id, $data)) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil diubah </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Gagal mengubah data. </div>']);
        }
    }

    public function delete()
    {
        $id = intval($this->request->getPost('id'));
        if ($this->jenisAkunModel->delete($id)) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil dihapus </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Gagal menghapus data. </div>']);
        }
    }
}
