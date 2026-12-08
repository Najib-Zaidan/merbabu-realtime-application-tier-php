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
