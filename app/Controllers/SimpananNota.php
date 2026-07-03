<?php

namespace App\Controllers;

class SimpananNota extends BaseController {

    public function index() {
        // Functionality is covered by Simpanan::cetakLaporan()
        return redirect()->to(site_url('simpanan'));
    }
}
