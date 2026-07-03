<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class OPPFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $origin = $request->getServer('HTTP_ORIGIN') ?? (isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '');
        $isSwagger = strpos($origin, '8081') !== false;

        $session = session();
        $level = $session->get('level');
        if ($level !== 'admin' && $level !== 'operator' && $level !== 'pinjaman') {
            if ($isSwagger) {
                return service('response')->setStatusCode(403)->setJSON([
                    'status' => 'error',
                    'message' => 'Forbidden. Anda tidak memiliki akses ke halaman ini.'
                ]);
            }
            return redirect()->to(site_url('home/noAkses'));
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
