<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;

class ApiRawQueryController extends ResourceController
{
    protected $format = 'json';

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /**
     * POST /api/raw-query
     * Mengeksekusi raw query SQL yang dikirimkan via Request Body
     */
    public function execute()
    {
        $requestData = $this->request->getJSON(true) ?? $this->request->getPost();
        
        $sqlQuery = $requestData['query'] ?? null;

        if (empty($sqlQuery)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status' => 'error',
                'message' => 'Parameter query tidak boleh kosong.'
            ]);
        }

        try {
            // Eksekusi SQL mentah
            $queryResult = $this->db->query($sqlQuery);

            if (is_bool($queryResult)) {
                $affectedRows = $this->db->affectedRows();
                return $this->response->setStatusCode(200)->setJSON([
                    'status' => 'success',
                    'message' => 'Query berhasil dieksekusi',
                    'affected_rows' => $affectedRows
                ]);
            } else if (is_object($queryResult) && method_exists($queryResult, 'getResultArray')) {
                $data = $queryResult->getResultArray();
                return $this->response->setStatusCode(200)->setJSON([
                    'status' => 'success',
                    'message' => 'Berhasil mengambil data',
                    'total_rows' => count($data),
                    'data' => $data
                ]);
            } else {
                return $this->response->setStatusCode(200)->setJSON([
                    'status' => 'success',
                    'message' => 'Query berhasil dieksekusi, tapi tidak ada data yang bisa ditampilkan.',
                    'tipe_hasil' => gettype($queryResult)
                ]);
            }
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(400)->setJSON([
                'status' => 'error',
                'message' => 'Gagal mengeksekusi query. ' . $e->getMessage(),
                'query_submitted' => $sqlQuery
            ]);
        }
    }
}
