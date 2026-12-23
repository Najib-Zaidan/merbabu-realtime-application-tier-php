<?php
/** @var App $app */

// Modul Pengawasan: Ketersediaan Alat (baca saja)
$app->get('/ketersediaan', 'KetersediaanController', 'index');

// Modul Pengawasan: Pemeliharaan Alat (CRUD)
$app->get('/pemeliharaan/opsi-alat', 'PemeliharaanController', 'opsiAlat');
$app->get('/pemeliharaan', 'PemeliharaanController', 'index');
$app->get('/pemeliharaan/{id}', 'PemeliharaanController', 'show');
$app->post('/pemeliharaan', 'PemeliharaanController', 'store');
$app->put('/pemeliharaan/{id}', 'PemeliharaanController', 'update');
$app->delete('/pemeliharaan/{id}', 'PemeliharaanController', 'destroy');

// Modul Master Data: Data Alat, Kategori, Data Penyewa
$app->get('/kategori', 'KategoriController', 'index');
$app->get('/alat', 'AlatController', 'index');
$app->get('/alat/{id}', 'AlatController', 'show');
$app->post('/alat', 'AlatController', 'store');
$app->put('/alat/{id}', 'AlatController', 'update');
$app->delete('/alat/{id}', 'AlatController', 'destroy');
$app->get('/penyewa', 'PenyewaController', 'index');
$app->get('/penyewa/{id}', 'PenyewaController', 'show');
$app->post('/penyewa', 'PenyewaController', 'store');
$app->put('/penyewa/{id}', 'PenyewaController', 'update');
$app->delete('/penyewa/{id}', 'PenyewaController', 'destroy');
