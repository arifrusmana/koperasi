<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $header = $request->getHeaderLine('Authorization');
        $token = null;

        // Extract token from "Bearer <token>"
        if (!empty($header)) {
            if (preg_match('/Bearer\s(\S+)/', $header, $matches)) {
                $token = $matches[1];
            }
        }

        if (empty($token)) {
            $response = service('response');
            return $response->setJSON([
                'status' => 'error',
                'message' => 'Unauthorized. Token tidak ditemukan.'
            ])->setStatusCode(401);
        }

        try {
            $key = getenv('JWT_SECRET') ?: 'koperasi-secret-key-super-secure-2026';
            $decoded = JWT::decode($token, new Key($key, 'HS256'));

            // Inject to session so the Models (which rely on session) keep working
            $userData = [
                'login' => true,
                'u_name' => $decoded->data->u_name,
                'level' => $decoded->data->level
            ];
            session()->set($userData);

        } catch (\Exception $ex) {
            $response = service('response');
            return $response->setJSON([
                'status' => 'error',
                'message' => 'Unauthorized. Token tidak valid atau sudah kedaluwarsa.',
                'error_detail' => $ex->getMessage()
            ])->setStatusCode(401);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing
    }
}
