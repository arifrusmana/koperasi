<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $origin = $request->getServer('HTTP_ORIGIN') ?? (isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '');
        $isSwagger = strpos($origin, '8081') !== false;

        $session = session();
        if (! $session->get('login')) {
            if ($isSwagger) {
                return service('response')->setStatusCode(401)->setJSON([
                    'status' => 'error',
                    'message' => 'Unauthorized. Harap login terlebih dahulu.'
                ]);
            }
            return redirect()->to(site_url('login'));
        }
        
        // Member tidak boleh akses admin panel
        if ($session->get('level') === 'member') {
            if ($isSwagger) {
                return service('response')->setStatusCode(403)->setJSON([
                    'status' => 'error',
                    'message' => 'Forbidden. Anda tidak memiliki akses ke halaman ini.'
                ]);
            }
            return redirect()->to(site_url('login'));
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing
    }
}
