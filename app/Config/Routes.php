<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// ============================================================
// PUBLIC ROUTES (No Auth Required)
// ============================================================
$routes->get('login', 'Login::index', ['filter' => 'guest']);
$routes->post('login', 'Login::index', ['filter' => 'guest']);
$routes->get('login/logout', 'Login::logout');

// Member routes (login with guest filter)
$routes->get('member', 'Member::index', ['filter' => 'guest']);
$routes->post('member', 'Member::index', ['filter' => 'guest']);
$routes->get('member/logout', 'Member::logout');

// Authenticated member routes
$routes->group('', ['filter' => 'member_auth'], static function ($routes) {
    $routes->get('member/view', 'Member::view');
    $routes->get('member/pengajuan', 'Member::pengajuan');
    $routes->get('member/pengajuanBaru', 'Member::pengajuanBaru');
    $routes->get('member/pengajuan_baru', 'Member::pengajuanBaru');
    $routes->post('member/pengajuanBaru', 'Member::pengajuanBaru');
    $routes->post('member/pengajuan_baru', 'Member::pengajuanBaru');
    $routes->get('member/pengajuanBatal/(:num)', 'Member::pengajuanBatal/$1');
    $routes->get('member/pengajuan_batal/(:num)', 'Member::pengajuanBatal/$1');
    $routes->post('member/ajaxPengajuan', 'Member::ajaxPengajuan');
    $routes->post('member/ajax_pengajuan', 'Member::ajaxPengajuan');
    $routes->get('member/lapSimpanan', 'Member::lapSimpanan');
    $routes->get('member/lap_simpanan', 'Member::lapSimpanan');
    $routes->post('member/ajaxLapSimpanan', 'Member::ajaxLapSimpanan');
    $routes->post('member/ajax_lap_simpanan', 'Member::ajaxLapSimpanan');
    $routes->get('member/lapPinjaman', 'Member::lapPinjaman');
    $routes->get('member/lap_pinjaman', 'Member::lapPinjaman');
    $routes->post('member/ajaxLapPinjaman', 'Member::ajaxLapPinjaman');
    $routes->post('member/ajax_lap_pinjaman', 'Member::ajaxLapPinjaman');
    $routes->get('member/lapBayar', 'Member::lapBayar');
    $routes->get('member/lap_bayar', 'Member::lapBayar');
    $routes->post('member/ajaxLapBayar', 'Member::ajaxLapBayar');
    $routes->post('member/ajax_lap_bayar', 'Member::ajaxLapBayar');
    $routes->get('member/pinjamanDetil/(:num)', 'Member::pinjamanDetil/$1');
    $routes->get('member/pinjaman_detil/(:num)', 'Member::pinjamanDetil/$1');
    $routes->get('member/ubahPass', 'Member::ubahPass');
    $routes->get('member/ubah_pass', 'Member::ubahPass');
    $routes->post('member/ubahPass', 'Member::ubahPass');
    $routes->post('member/ubah_pass', 'Member::ubahPass');
    $routes->get('member/ubahPic', 'Member::ubahPic');
    $routes->get('member/ubah_pic', 'Member::ubahPic');
    $routes->post('member/ubahPic', 'Member::ubahPic');
    $routes->post('member/ubah_pic', 'Member::ubahPic');
    $routes->post('member/simulasi', 'Member::simulasi');
    $routes->post('member/edit', 'Member::edit');
});

// ============================================================
// REST API SANDBOX (Swagger)
// ============================================================
$routes->post('api/loginApiKoperasi', 'ApiLoginController::loginApiKoperasi');

$routes->group('api/koperasi', ['filter' => 'jwt'], static function ($routes) {
    // API LAMA (Demo)


    // API KAS
    $routes->get('kas/pemasukan', 'ApiKasController::getPemasukan');
    $routes->post('kas/pemasukan', 'ApiKasController::createPemasukan');
    $routes->get('kas/pengeluaran', 'ApiKasController::getPengeluaran');
    $routes->post('kas/pengeluaran', 'ApiKasController::createPengeluaran');
    $routes->get('kas/transfer', 'ApiKasController::getTransfer');
    $routes->post('kas/transfer', 'ApiKasController::createTransfer');

    // API SIMPANAN
    $routes->get('simpanan/setor', 'ApiSimpananController::getSetor');
    $routes->post('simpanan/setor', 'ApiSimpananController::createSetor');
    $routes->get('simpanan/tarik', 'ApiSimpananController::getTarik');
    $routes->post('simpanan/tarik', 'ApiSimpananController::createTarik');

    // API PINJAMAN
    $routes->get('pinjaman/pengajuan', 'ApiPinjamanController::getPengajuan');
    $routes->post('pinjaman/pengajuan', 'ApiPinjamanController::createPengajuan');
    $routes->get('pinjaman/data', 'ApiPinjamanController::getData');
    $routes->post('pinjaman/data', 'ApiPinjamanController::createData');
    $routes->get('pinjaman/angsuran', 'ApiPinjamanController::getAngsuran');
    $routes->post('pinjaman/angsuran', 'ApiPinjamanController::createAngsuran');
    $routes->get('pinjaman/lunas', 'ApiPinjamanController::getLunas');
    $routes->post('pinjaman/lunas', 'ApiPinjamanController::createLunas');

    // API LAPORAN
    $routes->get('laporan/anggota', 'ApiLaporanController::getAnggota');
    $routes->get('laporan/kas-anggota', 'ApiLaporanController::getKasAnggota');
    $routes->get('laporan/jatuh-tempo', 'ApiLaporanController::getJatuhTempo');
    $routes->get('laporan/kredit-macet', 'ApiLaporanController::getKreditMacet');
    $routes->get('laporan/transaksi-kas', 'ApiLaporanController::getTransaksiKas');
    $routes->get('laporan/buku-besar', 'ApiLaporanController::getBukuBesar');
    $routes->get('laporan/neraca-saldo', 'ApiLaporanController::getNeracaSaldo');
    $routes->get('laporan/kas-simpanan', 'ApiLaporanController::getKasSimpanan');
    $routes->get('laporan/kas-pinjaman', 'ApiLaporanController::getKasPinjaman');
    $routes->get('laporan/saldo-kas', 'ApiLaporanController::getSaldoKas');
    $routes->get('laporan/laba-rugi', 'ApiLaporanController::getLabaRugi');
    $routes->get('laporan/shu', 'ApiLaporanController::getShu');
});

// ============================================================
// CORS PREFLIGHT OPTIONS CATCH-ALL
// ============================================================
$routes->options('(:any)', static function () {
    return service('response')->setStatusCode(200)->setContentType('text/plain');
});

// ============================================================
// AUTHENTICATED ROUTES (Auth Filter)
// ============================================================
$routes->group('', ['filter' => 'auth'], static function ($routes) {

    // Dashboard
    $routes->get('/', 'Home::index');
    $routes->get('home', 'Home::index');
    $routes->get('home/noAkses', 'Home::noAkses');

    // ============================================================
    // OPERATOR LEVEL (admin + operator)
    // ============================================================
    $routes->group('', ['filter' => 'operator'], static function ($routes) {
        // Anggota
        $routes->get('anggota', 'Anggota::index');
        $routes->post('anggota/ajaxList', 'Anggota::ajaxList');
        $routes->post('anggota/create', 'Anggota::create');
        $routes->post('anggota/update/(:num)', 'Anggota::update/$1');
        $routes->post('anggota/delete', 'Anggota::delete');
        $routes->get('anggota/import', 'Anggota::import');
        $routes->post('anggota/import', 'Anggota::import');
        $routes->post('anggota/importDb', 'Anggota::importDb');
        $routes->post('anggota/import_db', 'Anggota::importDb');
        $routes->get('anggota/importBatal', 'Anggota::importBatal');
        $routes->get('anggota/import_batal', 'Anggota::importBatal');

        // Simpanan
        $routes->get('simpanan', 'Simpanan::index');
        $routes->post('simpanan/ajaxList', 'Simpanan::ajaxList');
        $routes->post('simpanan/listAnggota', 'Simpanan::listAnggota');
        $routes->post('simpanan/getAnggotaById', 'Simpanan::getAnggotaById');
        $routes->post('simpanan/getJenisSimpanan', 'Simpanan::getJenisSimpanan');
        $routes->post('simpanan/create', 'Simpanan::create');
        $routes->post('simpanan/update/(:num)', 'Simpanan::update/$1');
        $routes->post('simpanan/delete', 'Simpanan::delete');
        $routes->get('simpanan/cetakLaporan', 'Simpanan::cetakLaporan');
        // snake_case aliases for views
        $routes->post('simpanan/ajax_list', 'Simpanan::ajaxList');
        $routes->post('simpanan/list_anggota', 'Simpanan::listAnggota');
        $routes->get('simpanan/cetak_laporan', 'Simpanan::cetakLaporan');

        // Simpanan Nota
        $routes->get('simpanan_nota', 'SimpananNota::index');

        // Penarikan
        $routes->get('penarikan', 'Penarikan::index');
        $routes->post('penarikan/ajaxList', 'Penarikan::ajaxList');
        $routes->post('penarikan/listAnggota', 'Penarikan::listAnggota');
        $routes->post('penarikan/getAnggotaById', 'Penarikan::getAnggotaById');
        $routes->post('penarikan/getJenisSimpanan', 'Penarikan::getJenisSimpanan');
        $routes->post('penarikan/create', 'Penarikan::create');
        $routes->post('penarikan/update/(:num)', 'Penarikan::update/$1');
        $routes->post('penarikan/delete', 'Penarikan::delete');
        $routes->get('penarikan/cetakLaporan', 'Penarikan::cetakLaporan');
        // snake_case aliases for views
        $routes->post('penarikan/ajax_list', 'Penarikan::ajaxList');
        $routes->post('penarikan/list_anggota', 'Penarikan::listAnggota');
        $routes->get('penarikan/cetak_laporan', 'Penarikan::cetakLaporan');

        // Pinjaman
        $routes->get('pinjaman', 'Pinjaman::index');
        $routes->post('pinjaman/ajaxList', 'Pinjaman::ajaxList');
        $routes->post('pinjaman/listAnggota', 'Pinjaman::listAnggota');
        $routes->post('pinjaman/getAnggotaById', 'Pinjaman::getAnggotaById');
        $routes->post('pinjaman/getJenisBarang', 'Pinjaman::getJenisBarang');
        $routes->post('pinjaman/create', 'Pinjaman::create');
        $routes->post('pinjaman/update/(:num)', 'Pinjaman::update/$1');
        $routes->post('pinjaman/delete', 'Pinjaman::delete');
        // snake_case aliases for views
        $routes->post('pinjaman/ajax_list', 'Pinjaman::ajaxList');
        $routes->post('pinjaman/list_anggota', 'Pinjaman::listAnggota');

        // Bayar Angsuran
        $routes->get('bayar', 'Bayar::index');
        $routes->post('bayar/ajaxList', 'Bayar::ajaxList');
        $routes->post('bayar/ajax_list', 'Bayar::ajaxList');

        // Transaksi Kas - Pemasukan
        $routes->get('pemasukan_kas', 'PemasukanKas::index');
        $routes->post('pemasukan_kas/ajaxList', 'PemasukanKas::ajaxList');
        $routes->post('pemasukan_kas/create', 'PemasukanKas::create');
        $routes->post('pemasukan_kas/update/(:num)', 'PemasukanKas::update/$1');
        $routes->post('pemasukan_kas/delete', 'PemasukanKas::delete');
        $routes->get('pemasukan_kas/cetakLaporan', 'PemasukanKas::cetakLaporan');
        // snake_case aliases for views
        $routes->post('pemasukan_kas/ajax_list', 'PemasukanKas::ajaxList');
        $routes->get('pemasukan_kas/cetak_laporan', 'PemasukanKas::cetakLaporan');

        // Transaksi Kas - Pengeluaran
        $routes->get('pengeluaran_kas', 'PengeluaranKas::index');
        $routes->post('pengeluaran_kas/ajaxList', 'PengeluaranKas::ajaxList');
        $routes->post('pengeluaran_kas/create', 'PengeluaranKas::create');
        $routes->post('pengeluaran_kas/update/(:num)', 'PengeluaranKas::update/$1');
        $routes->post('pengeluaran_kas/delete', 'PengeluaranKas::delete');
        $routes->get('pengeluaran_kas/cetakLaporan', 'PengeluaranKas::cetakLaporan');
        // snake_case aliases for views
        $routes->post('pengeluaran_kas/ajax_list', 'PengeluaranKas::ajaxList');
        $routes->get('pengeluaran_kas/cetak_laporan', 'PengeluaranKas::cetakLaporan');

        // Transaksi Kas - Transfer
        $routes->get('transfer_kas', 'TransferKas::index');
        $routes->post('transfer_kas/ajaxList', 'TransferKas::ajaxList');
        $routes->post('transfer_kas/create', 'TransferKas::create');
        $routes->post('transfer_kas/update/(:num)', 'TransferKas::update/$1');
        $routes->post('transfer_kas/delete', 'TransferKas::delete');
        $routes->get('transfer_kas/cetakLaporan', 'TransferKas::cetakLaporan');
        // snake_case aliases for views
        $routes->post('transfer_kas/ajax_list', 'TransferKas::ajaxList');
        $routes->get('transfer_kas/cetak_laporan', 'TransferKas::cetakLaporan');
    });

    // ============================================================
    // OPP LEVEL (admin + operator + pinjaman)
    // ============================================================
    $routes->group('', ['filter' => 'opp'], static function ($routes) {
        // Angsuran Detail
        $routes->get('angsuran_detail/index/(:num)', 'AngsuranDetail::index/$1');
        $routes->post('angsuran_detail/get_ags_ke/(:num)', 'AngsuranDetail::get_ags_ke/$1');

        // Angsuran (list)
        $routes->get('angsuran', 'Angsuran::index');
        $routes->get('angsuran/index/(:num)', 'Angsuran::index/$1');
        $routes->post('angsuran/ajaxList', 'Angsuran::ajaxList');
        $routes->post('angsuran/ajax_list', 'Angsuran::ajaxList');
        $routes->post('angsuran/get_ags_ke', 'Angsuran::get_ags_ke');

        // Angsuran Lunas
        $routes->get('angsuran_lunas', 'AngsuranLunas::index');
        $routes->post('angsuran_lunas/ajaxList', 'AngsuranLunas::ajaxList');
        $routes->post('angsuran_lunas/ajax_list', 'AngsuranLunas::ajaxList');
        $routes->post('angsuran_lunas/create', 'AngsuranLunas::create');
        $routes->post('angsuran_lunas/delete', 'AngsuranLunas::delete');

        // Pelunasan
        $routes->get('pelunasan', 'Pelunasan::index');
        $routes->post('pelunasan/ajaxList', 'Pelunasan::ajaxList');
        $routes->post('pelunasan/ajax_list', 'Pelunasan::ajaxList');

        // Pengajuan
        $routes->get('pengajuan', 'Pengajuan::index');
        $routes->post('pengajuan/ajax_pengajuan', 'Pengajuan::ajax_pengajuan');
        $routes->post('pengajuan/aksi', 'Pengajuan::aksi');
        $routes->post('pengajuan/edit', 'Pengajuan::edit');
    });

    // ============================================================
    // LAPORAN (auth only - all authenticated levels)
    // ============================================================
    $routes->get('lap_anggota', 'LapAnggota::index');
    $routes->get('lap_anggota/cetak', 'LapAnggota::cetak');
    $routes->get('lap_kas_anggota', 'LapKasAnggota::index');
    $routes->get('lap_kas_anggota/cetak_laporan', 'LapKasAnggota::cetak_laporan');
    $routes->get('lap_simpanan', 'LapSimpanan::index');
    $routes->get('lap_simpanan/cetak', 'LapSimpanan::cetak');
    $routes->get('lap_kas_pinjaman', 'LapKasPinjaman::index');
    $routes->get('lap_kas_pinjaman/cetak', 'LapKasPinjaman::cetak');
    $routes->get('lap_pinjaman', 'LapPinjaman::index');
    $routes->get('lap_pinjaman/cetak_laporan', 'LapPinjaman::cetak_laporan');
    $routes->get('lap_tempo', 'LapTempo::index');
    $routes->get('lap_tempo/cetak', 'LapTempo::cetak');
    $routes->get('lap_macet', 'LapMacet::index');
    $routes->get('lap_macet/cetak', 'LapMacet::cetak');
    $routes->get('lap_trans_kas', 'LapTransKas::index');
    $routes->get('lap_trans_kas/cetak', 'LapTransKas::cetak');
    $routes->get('lap_buku_besar', 'LapBukuBesar::index');
    $routes->get('lap_buku_besar/cetak', 'LapBukuBesar::cetak');
    $routes->get('lap_neraca', 'LapNeraca::index');
    $routes->get('lap_neraca/cetak', 'LapNeraca::cetak');
    $routes->get('lap_saldo', 'LapSaldo::index');
    $routes->get('lap_saldo/cetak', 'LapSaldo::cetak');
    $routes->get('lap_laba', 'LapLaba::index');
    $routes->get('lap_laba/cetak', 'LapLaba::cetak');
    $routes->get('lap_shu', 'LapShu::index');
    $routes->get('lap_shu_anggota', 'LapShuAnggota::index');
    $routes->post('lap_shu_anggota/list_anggota', 'LapShuAnggota::list_anggota');
    $routes->get('lap_shu_anggota/list_anggota', 'LapShuAnggota::list_anggota');
    $routes->get('lap_shu_anggota/cetak_laporan', 'LapShuAnggota::cetak_laporan');
    $routes->get('lap_grafik', 'LapGrafik::index');
    $routes->get('lap_grafik/cetak', 'LapGrafik::cetak');

    // ============================================================
    // CETAK PDF
    // ============================================================
    $routes->get('cetak_simpanan/cetak/(:num)', 'CetakSimpanan::cetak/$1');
    $routes->get('cetak_penarikan/cetak/(:num)', 'CetakPenarikan::cetak/$1');
    $routes->get('cetak_pinjaman/cetak/(:num)', 'CetakPinjaman::cetak/$1');
    $routes->get('cetak_pinjaman_detail/cetak/(:num)', 'CetakPinjamanDetail::cetak/$1');
    $routes->get('cetak_angsuran/cetak/(:num)', 'CetakAngsuran::cetak/$1');
    $routes->get('cetak_lunas/cetak/(:num)', 'CetakLunas::cetak/$1');
    $routes->get('cetak_pengajuan/cetak/(:num)', 'CetakPengajuan::cetak/$1');
    $routes->get('cetak_pengajuan/laporan', 'CetakPengajuan::laporan');
    $routes->get('cetak/index', 'Cetak::index');

    // ============================================================
    // ADMIN ONLY
    // ============================================================
    $routes->group('', ['filter' => 'admin'], static function ($routes) {
        // Master Data
        $routes->get('jenis_simpanan', 'JenisSimpanan::index');
        $routes->post('jenis_simpanan/ajaxList', 'JenisSimpanan::ajaxList');
        $routes->post('jenis_simpanan/create', 'JenisSimpanan::create');
        $routes->post('jenis_simpanan/update/(:num)', 'JenisSimpanan::update/$1');
        $routes->post('jenis_simpanan/delete', 'JenisSimpanan::delete');

        $routes->get('jenis_akun', 'JenisAkun::index');
        $routes->post('jenis_akun/ajaxList', 'JenisAkun::ajaxList');
        $routes->post('jenis_akun/create', 'JenisAkun::create');
        $routes->post('jenis_akun/update/(:num)', 'JenisAkun::update/$1');
        $routes->post('jenis_akun/delete', 'JenisAkun::delete');

        $routes->get('jenis_kas', 'JenisKas::index');
        $routes->post('jenis_kas/ajaxList', 'JenisKas::ajaxList');
        $routes->post('jenis_kas/create', 'JenisKas::create');
        $routes->post('jenis_kas/update/(:num)', 'JenisKas::update/$1');
        $routes->post('jenis_kas/delete', 'JenisKas::delete');

        $routes->get('jenis_angsuran', 'JenisAngsuran::index');
        $routes->post('jenis_angsuran/ajaxList', 'JenisAngsuran::ajaxList');
        $routes->post('jenis_angsuran/create', 'JenisAngsuran::create');
        $routes->post('jenis_angsuran/update/(:num)', 'JenisAngsuran::update/$1');
        $routes->post('jenis_angsuran/delete', 'JenisAngsuran::delete');

        // User management
        $routes->get('user', 'User::index');
        $routes->post('user/ajaxList', 'User::ajaxList');
        $routes->post('user/create', 'User::create');
        $routes->post('user/update/(:num)', 'User::update/$1');
        $routes->post('user/delete', 'User::delete');

        // Setting
        $routes->get('profil', 'Profil::index');
        $routes->post('profil/simpan', 'Profil::simpan');
        $routes->get('suku_bunga', 'SukuBunga::index');
        $routes->post('suku_bunga/simpan', 'SukuBunga::simpan');
    });

    // Data Barang (operator level)
    $routes->group('', ['filter' => 'operator'], static function ($routes) {
        $routes->get('data_barang', 'DataBarang::index');
        $routes->post('data_barang/ajaxList', 'DataBarang::ajaxList');
        $routes->post('data_barang/create', 'DataBarang::create');
        $routes->post('data_barang/update/(:num)', 'DataBarang::update/$1');
        $routes->post('data_barang/delete', 'DataBarang::delete');
    });

    // Ubah Password
    $routes->get('ubah_password', 'UbahPassword::index');
    $routes->post('ubah_password', 'UbahPassword::index');
});
