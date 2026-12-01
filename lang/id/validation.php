<?php

return [
    'array' => ':attribute tidak valid.',
    'date' => ':attribute bukan tanggal yang valid.',
    'required' => ':attribute wajib diisi.',
    'string' => ':attribute harus berupa teks.',
    'numeric' => ':attribute harus berupa angka.',
    'boolean' => ':attribute tidak valid.',
    'exists' => ':attribute tidak valid.',
    'unique' => ':attribute sudah ada.',
    'max' => [
        'string' => ':attribute maksimal :max karakter.',
        'numeric' => ':attribute maksimal :max.',
    ],
    'min' => [
        'array' => 'Pilih minimal :min :attribute.',
        'string' => ':attribute minimal :min karakter.',
        'numeric' => ':attribute minimal :min.',
    ],
    'attributes' => [
        'name' => 'Nama',
        'username' => 'Nama pengguna',
        'password' => 'Kata sandi',
        'category_id' => 'Kategori',
        'default_qty' => 'Jumlah default',
        'unit' => 'Satuan',
        'shopped_on' => 'Tanggal belanja',
        'user_id' => 'Pencatat',
        'lines' => 'barang',
        'lines.*.qty' => 'Jumlah',
        'lines.*.price' => 'Harga satuan',
    ],
];
