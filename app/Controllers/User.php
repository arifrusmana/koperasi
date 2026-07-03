<?php

namespace App\Controllers;

use App\Models\UserModel;

class User extends BaseController
{
    protected $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    public function index()
    {
        $this->data['judul_browser'] = 'Data';
        $this->data['judul_utama'] = 'Data';
        $this->data['judul_sub'] = 'User';

        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/default/easyui.css';
        $this->data['css_files'][] = base_url() . 'assets/easyui/themes/icon.css';
        $this->data['js_files'][] = base_url() . 'assets/easyui/jquery.easyui.min.js';

        $this->data['isi'] = view('user_list_v', $this->data);
        return view('themes/layout_utama_v', $this->data);
    }

    public function ajaxList()
    {
        $offset = $this->request->getPost('page') ? intval($this->request->getPost('page')) : 1;
        $limit = $this->request->getPost('rows') ? intval($this->request->getPost('rows')) : 10;
        $sort = $this->request->getPost('sort') ?? 'id';
        $order = $this->request->getPost('order') ?? 'asc';
        
        $offset = ($offset - 1) * $limit;
        
        $builder = $this->userModel;
        
        $count = $builder->countAllResults(false);
        $data = $builder->orderBy($sort, $order)->findAll($limit, $offset);
        
        $rows = [];
        $i = 0;
        foreach ($data as $r) {
            $rows[$i]['id'] = $r['id'];
            $rows[$i]['u_name'] = $r['u_name'];
            $rows[$i]['level'] = ucfirst($r['level']);
            $rows[$i]['aktif'] = ($r['aktif'] == 'Y') ? 'Aktif' : 'Non Aktif';
            $i++;
        }
        
        $result = ['total' => $count, 'rows' => $rows];
        return $this->response->setJSON($result);
    }

    public function create()
    {
        $pass = $this->request->getPost('pass_word');
        $hashed = !empty($pass) ? sha1('nsi' . $pass) : sha1('nsi123456'); // default password
        
        $data = [
            'u_name'    => $this->request->getPost('u_name'),
            'level'     => $this->request->getPost('level'),
            'pass_word' => $hashed,
            'aktif'     => $this->request->getPost('aktif') ?? 'Y'
        ];
        
        if ($this->userModel->insert($data)) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil disimpan </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Gagal menyimpan data. </div>']);
        }
    }

    public function update($id = null)
    {
        $pass = $this->request->getPost('pass_word');
        
        $data = [
            'u_name' => $this->request->getPost('u_name'),
            'level'  => $this->request->getPost('level'),
            'aktif'  => $this->request->getPost('aktif')
        ];
        
        if (!empty($pass)) {
            $data['pass_word'] = sha1('nsi' . $pass);
        }
        
        if ($this->userModel->update($id, $data)) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil diubah </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Gagal mengubah data. </div>']);
        }
    }

    public function delete()
    {
        $id = intval($this->request->getPost('id'));
        if ($this->userModel->delete($id)) {
            return $this->response->setJSON(['ok' => true, 'msg' => '<div class="text-green"><i class="fa fa-check"></i> Data berhasil dihapus </div>']);
        } else {
            return $this->response->setJSON(['ok' => false, 'msg' => '<div class="text-red"><i class="fa fa-ban"></i> Gagal menghapus data. </div>']);
        }
    }
}
