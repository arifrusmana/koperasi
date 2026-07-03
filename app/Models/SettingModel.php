<?php

namespace App\Models;

use CodeIgniter\Model;

class SettingModel extends Model
{
    protected $table = 'tbl_setting';
    protected $primaryKey = 'id';
    protected $allowedFields = ['opsi_key', 'opsi_val'];

    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    public function get_key_val()
    {
        $builder = $this->db->table('tbl_setting');
        $builder->select('id, opsi_key, opsi_val');
        $query = $builder->get();
        if ($query->getNumRows() > 0) {
            $out = [];
            $result = $query->getResult();
            foreach ($result as $value) {
                $out[$value->opsi_key] = $value->opsi_val;
            }
            return $out;
        } else {
            return false;
        }
    }

    public function simpan()
    {
        $request = \Config\Services::request();
        $opsi_val_arr = $this->get_key_val();
        if ($opsi_val_arr) {
            foreach ($opsi_val_arr as $key => $val) {
                $postVal = $request->getPost($key);
                if ($postVal !== null || $postVal === '0' || $postVal === 0) {
                    $data = ['opsi_val' => $postVal];
                    $this->db->table('tbl_setting')
                        ->where('opsi_key', $key)
                        ->update($data);
                }
            }
            return true;
        }
        return false;
    }
}
