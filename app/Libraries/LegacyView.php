<?php

namespace App\Libraries;

use CodeIgniter\View\View;

class LegacySessionWrapper {
    public function userdata($key) {
        return session()->get($key);
    }

    public function flashdata($key) {
        return session()->getFlashdata($key);
    }

    public function set_flashdata($key, $val) {
        session()->setFlashdata($key, $val);
    }
}

class LegacyView extends View {
    protected $instances = [];

    public function __get($name) {
        if ($name === 'session') {
            if (!isset($this->instances['session'])) {
                $this->instances['session'] = new LegacySessionWrapper();
            }
            return $this->instances['session'];
        }

        // Map legacy CI2 model names to their modern CI4 counterparts
        $legacyModels = [
            'lap_kas_anggota_m' => \App\Models\LapKasAnggotaModel::class,
            'lap_trans_kas_m'   => \App\Models\LaporanModel::class,
            'lap_simpanan_m'    => \App\Models\LaporanModel::class,
            'lap_saldo_m'       => \App\Models\LaporanModel::class,
            'lap_laba_m'        => \App\Models\LaporanModel::class,
            'lap_shu_m'         => \App\Models\LaporanModel::class,
            'lap_neraca_m'      => \App\Models\LaporanModel::class,
            'lap_buku_besar_m'  => \App\Models\LaporanModel::class,
            'general_m'         => \App\Models\GeneralModel::class,
        ];

        if (isset($legacyModels[$name])) {
            if (!isset($this->instances[$name])) {
                $className = $legacyModels[$name];
                $this->instances[$name] = new $className();
            }
            return $this->instances[$name];
        }

        return parent::__get($name);
    }
}
