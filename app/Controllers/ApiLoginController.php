<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use Firebase\JWT\JWT;
use App\Models\LoginModel;

class ApiLoginController extends ResourceController
{
    protected $format = 'json';

    public function loginApiKoperasi()
    {
        $json = $this->request->getJSON(true);
        if (!$json) {
            $json = $this->request->getPost(); // Fallback to form data
        }

        $u_name = $json['u_name'] ?? '';
        $pass_word = $json['pass_word'] ?? '';

        if (empty($u_name) || empty($pass_word)) {
            return $this->fail('Username dan password harus diisi.', 400);
        }

        $db = \Config\Database::connect();
        $row = $db->table('tbl_user')
            ->where('u_name', $u_name)
            ->where('pass_word', sha1('nsi' . $pass_word))
            ->where('aktif', 'Y')
            ->limit(1)
            ->get()
            ->getRow();

        if ($row) {
            $key = getenv('JWT_SECRET') ?: 'koperasi-secret-key-super-secure-2026';
            $issuedAt = time();
            $expirationTime = $issuedAt + (86400 * 7); // Token valid for 7 days

            $payload = [
                'iat' => $issuedAt,
                'exp' => $expirationTime,
                'data' => [
                    'u_name' => $row->u_name,
                    'level' => $row->level
                ]
            ];

            $token = JWT::encode($payload, $key, 'HS256');

            return $this->respond([
                'status' => 'success',
                'message' => 'Login berhasil',
                'token' => $token
            ]);
        } else {
            return $this->failUnauthorized('Username atau password salah.');
        }
    }
}
