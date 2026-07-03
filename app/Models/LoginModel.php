<?php

namespace App\Models;

use CodeIgniter\Model;

class LoginModel extends Model
{
    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    public function loadFormRules(): array
    {
        return [
            ['field' => 'u_name',    'label' => 'username', 'rules' => 'required'],
            ['field' => 'pass_word', 'label' => 'password', 'rules' => 'required'],
        ];
    }

    public function validasi(): bool
    {
        $validation = \Config\Services::validation();
        $validation->setRules([
            'u_name'    => 'required',
            'pass_word' => 'required',
        ]);
        return $validation->withRequest(service('request'))->run();
    }

    public function cekUser(): bool
    {
        $request  = service('request');
        $u_name   = $request->getPost('u_name');
        $pass_word = sha1('nsi' . $request->getPost('pass_word'));

        $row = $this->db->table('tbl_user')
            ->where('u_name', $u_name)
            ->where('pass_word', $pass_word)
            ->where('aktif', 'Y')
            ->limit(1)
            ->get()
            ->getRow();

        if ($row) {
            $session = session();
            $session->set([
                'login'  => true,
                'u_name' => $u_name,
                'level'  => $row->level,
            ]);
            return true;
        }
        return false;
    }

    public function logout(): void
    {
        $session = session();
        $session->remove(['u_name', 'login', 'level']);
        $session->destroy();
    }
}
