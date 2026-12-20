<?php

return [
    'name' => 'POKJAR AL-QUDWAH',
    'institution' => 'PKBM AL-QUDWAH',
    'tagline' => 'Sistem Informasi Pendataan Siswa Paket B dan Paket C',

    // Opsional, tampil di kop laporan hanya jika diisi di .env
    'address' => env('POKJAR_ADDRESS'),
    'head_name' => env('POKJAR_HEAD_NAME'),
    'head_title' => env('POKJAR_HEAD_TITLE', 'Kepala / Pengelola'),
    'city' => env('POKJAR_CITY'),

    'logo' => 'images/logo_PKBM-removebg-preview.png',

    // Biaya per siswa aktif berusia di bawah batas maksimal (Rupiah)
    'fees' => [
        'B' => 50000,
        'C' => 75000,
    ],

    // Batas usia (eksklusif) untuk perhitungan total pendapatan: hanya usia < 25 tahun yang masuk pendapatan
    'revenue_max_age' => 25,

    // Kelas per paket
    'packages' => [
        'B' => [7, 8, 9],
        'C' => [10, 11, 12],
    ],

    // Jenis dokumen. required = dihitung pada kelengkapan dokumen.
    'documents' => [
        'kk' => ['label' => 'Kartu Keluarga (KK)', 'required' => true],
        'ijazah' => ['label' => 'Ijazah', 'required' => true],
        'ktp' => ['label' => 'KTP', 'required' => true],
        'akta' => ['label' => 'Akta Kelahiran', 'required' => true],
        'kip' => ['label' => 'KIP', 'required' => false],
        'pkh' => ['label' => 'PKH', 'required' => false],
    ],

    'upload' => [
        'max_kb' => 5120,
        'extensions' => ['pdf', 'jpg', 'jpeg', 'png'],
        'mimes' => ['application/pdf', 'image/jpeg', 'image/png'],
        'disk' => 'local', // privat: storage/app/private
    ],
];
