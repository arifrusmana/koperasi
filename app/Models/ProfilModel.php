<?php

namespace App\Models;

use CodeIgniter\Model;

class ProfilModel extends Model
{
    protected $table = 'tbl_user';
    protected $primaryKey = 'id';
    protected $allowedFields = ['u_name', 'pass_word', 'aktif', 'level'];

    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    public function get_data_user()
    {
        $request = \Config\Services::request();
        $pass_word = sha1('nsi' . $request->getPost('password_lama'));
        
        $builder = $this->db->table('tbl_user');
        $builder->select('id, u_name, pass_word');
        $builder->where('u_name', session()->get('u_name'));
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
        $data_user = $this->get_data_user();
        if ($data_user) {
            $pass_word = sha1('nsi' . $request->getPost('password_baru'));
            $data = ['pass_word' => $pass_word];
            
            return $this->db->table('tbl_user')
                ->where('u_name', session()->get('u_name'))
                ->update($data);
        } else {
            return false;
        }
    }

    public function load_form_rules()
    {
        return [
            'password_lama'        => 'required',
            'password_baru'        => 'required',
            'ulangi_password_baru' => 'required'
        ];
    }

    public function validasi()
    {
        $validation = \Config\Services::validation();
        $validation->setRules($this->load_form_rules());

        return $validation->withRequest(\Config\Services::request())->run();
    }
}
