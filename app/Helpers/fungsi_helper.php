<?php

// app/Helpers/fungsi_helper.php

if (! function_exists('jin_date_ina')) {
    function jin_date_ina($date_sql, $tipe = 'full', $time = false)
    {
        $date = '';
        if ($tipe == 'full') {
            $nama_bulan = [1 => "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
        } else {
            $nama_bulan = [1 => "Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Ags", "Sep", "Okt", "Nov", "Des"];
        }
        if ($time) {
            $exp = explode(' ', $date_sql);
            $exp = explode('-', $exp[0]);
            if (count($exp) == 3) {
                $bln  = $exp[1] * 1;
                $date = $exp[2] . ' ' . ($nama_bulan[$bln] ?? '') . ' ' . $exp[0];
            }
            $exp_time = explode(' ', $date_sql);
            $date .= ' jam ' . substr($exp_time[1] ?? '', 0, 5);
        } else {
            $exp = explode('-', $date_sql);
            if (count($exp) == 3) {
                $bln = $exp[1] * 1;
                if ($bln > 0) {
                    $date = $exp[2] . ' ' . ($nama_bulan[$bln] ?? '') . ' ' . $exp[0];
                }
            }
        }
        return $date;
    }
}

if (! function_exists('jin_nama_bulan')) {
    function jin_nama_bulan($bln, $tipe = 'full')
    {
        $bln = $bln * 1;
        if ($tipe == 'full') {
            $nama_bulan = [1 => "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
        } else {
            $nama_bulan = [1 => "Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Ags", "Sep", "Okt", "Nov", "Des"];
        }
        return $nama_bulan[$bln] ?? '';
    }
}

if (! function_exists('nsi_round')) {
    function nsi_round($x)
    {
        return $x;
    }
}

if (! function_exists('form_error')) {
    function form_error($field, $prefix = '', $suffix = '')
    {
        $validation = \Config\Services::validation();
        if ($validation->hasError($field)) {
            return $prefix . $validation->getError($field) . $suffix;
        }
        return '';
    }
}
