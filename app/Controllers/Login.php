<?php

namespace App\Controllers;

use App\Models\LoginModel;

class Login extends BaseController
{
    protected $loginModel;

    public function __construct()
    {
        $this->loginModel = new LoginModel();
    }

    public function index()
    {
        $session = session();
        $data    = ['pesan' => ''];

        // Sudah login? redirect ke home
        if ($session->get('login') == true &&
            ($session->get('level') == 'admin' || $session->get('level') == 'operator')) {
            return redirect()->to(base_url());
        }

        $origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
        $isApi = $this->request->isAJAX() || strpos($origin, '8081') !== false;
        
        // Validasi form login
        if ($this->loginModel->validasi()) {
            if ($this->loginModel->cekUser()) {
                if ($isApi) {
                    return $this->response->setJSON(['status' => 'success', 'redirect' => base_url()]);
                }
                return redirect()->to(base_url());
            } else {
                if ($isApi) {
                    return $this->response->setStatusCode(401)->setJSON(['status' => 'error', 'message' => 'Username atau Password salah.']);
                }
                $data['pesan'] = 'Username atau Password salah.';
            }
        }

        if ($isApi) {
            return $this->response->setStatusCode(400)->setJSON([
                'status' => 'error', 
                'message' => 'Validasi gagal. Pastikan username dan password diisi.',
                'origin' => isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : 'none',
            ]);
        }

        $data['jenis'] = 'admin';
        return view('themes/login_form_v', $data);
    }

    public function logout()
    {
        $this->loginModel->logout();
        return redirect()->to(site_url('login'));
    }
}
