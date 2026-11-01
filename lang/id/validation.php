<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Baris Bahasa Validasi
    |--------------------------------------------------------------------------
    |
    | Baris bahasa berikut memuat pesan galat standar yang digunakan oleh
    | kelas validator. Sebagian dari aturan ini memiliki beberapa versi
    | seperti aturan ukuran.
    |
    */

    'accepted' => 'Isian :attribute harus diterima.',
    'accepted_if' => 'Isian :attribute harus diterima ketika :other bernilai :value.',
    'active_url' => 'Isian :attribute harus berupa URL yang valid.',
    'after' => 'Isian :attribute harus berupa tanggal setelah :date.',
    'after_or_equal' => 'Isian :attribute harus berupa tanggal setelah atau sama dengan :date.',
    'alpha' => 'Isian :attribute hanya boleh berisi huruf.',
    'alpha_dash' => 'Isian :attribute hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
    'alpha_num' => 'Isian :attribute hanya boleh berisi huruf dan angka.',
    'any_of' => 'Isian :attribute tidak valid.',
    'array' => 'Isian :attribute harus berupa sebuah deretan (array).',
    'array_keys' => 'Isian :attribute hanya boleh memuat kunci-kunci berikut: :values.',
    'ascii' => 'Isian :attribute hanya boleh berisi karakter alfanumerik dan simbol single-byte.',
    'base64' => 'Isian :attribute harus berupa string Base64 yang valid.',
    'before' => 'Isian :attribute harus berupa tanggal sebelum :date.',
    'before_or_equal' => 'Isian :attribute harus berupa tanggal sebelum atau sama dengan :date.',
    'between' => [
        'array' => 'Isian :attribute harus memiliki antara :min dan :max butir.',
        'file' => 'Isian :attribute harus berukuran antara :min dan :max kilobita.',
        'numeric' => 'Isian :attribute harus bernilai antara :min dan :max.',
        'string' => 'Isian :attribute harus terdiri dari :min sampai :max karakter.',
    ],
    'boolean' => 'Isian :attribute harus bernilai true atau false (benar atau salah).',
    'can' => 'Isian :attribute memuat nilai yang tidak diizinkan.',
    'confirmed' => 'Konfirmasi isian :attribute tidak cocok.',
    'contains' => 'Isian :attribute tidak memuat nilai yang diwajibkan.',
    'current_password' => 'Kata sandi saat ini salah.',
    'date' => 'Isian :attribute harus berupa tanggal yang valid.',
    'date_equals' => 'Isian :attribute harus berupa tanggal yang sama dengan :date.',
    'date_format' => 'Isian :attribute harus sesuai dengan format :format.',
    'decimal' => 'Isian :attribute harus memiliki :decimal tempat desimal.',
    'declined' => 'Isian :attribute harus ditolak.',
    'declined_if' => 'Isian :attribute harus ditolak ketika :other bernilai :value.',
    'different' => 'Isian :attribute dan :other harus berbeda.',
    'digits' => 'Isian :attribute harus terdiri dari :digits digit angka.',
    'digits_between' => 'Isian :attribute harus terdiri dari :min sampai :max digit angka.',
    'dimensions' => 'Isian :attribute memiliki dimensi gambar yang tidak valid.',
    'distinct' => 'Isian :attribute memiliki nilai duplikat.',
    'doesnt_contain' => 'Isian :attribute tidak boleh memuat salah satu dari: :values.',
    'doesnt_end_with' => 'Isian :attribute tidak boleh diakhiri dengan salah satu dari: :values.',
    'doesnt_start_with' => 'Isian :attribute tidak boleh diawali dengan salah satu dari: :values.',
    'email' => 'Isian :attribute harus berupa alamat surel (email) yang valid.',
    'encoding' => 'Isian :attribute harus menggunakan enkoding :encoding.',
    'ends_with' => 'Isian :attribute harus diakhiri dengan salah satu dari: :values.',
    'enum' => 'Isian :attribute yang dipilih tidak valid.',
    'exists' => 'Isian :attribute yang dipilih tidak valid.',
    'extensions' => 'Isian :attribute harus memiliki salah satu ekstensi berikut: :values.',
    'file' => 'Isian :attribute harus berupa berkas.',
    'filled' => 'Isian :attribute harus memiliki nilai.',
    'gt' => [
        'array' => 'Isian :attribute harus memiliki lebih dari :value butir.',
        'file' => 'Isian :attribute harus lebih besar dari :value kilobita.',
        'numeric' => 'Isian :attribute harus lebih besar dari :value.',
        'string' => 'Isian :attribute harus lebih dari :value karakter.',
    ],
    'gte' => [
        'array' => 'Isian :attribute harus memiliki :value butir atau lebih.',
        'file' => 'Isian :attribute harus lebih besar dari atau sama dengan :value kilobita.',
        'numeric' => 'Isian :attribute harus lebih besar dari atau sama dengan :value.',
        'string' => 'Isian :attribute harus lebih dari atau sama dengan :value karakter.',
    ],
    'hex_color' => 'Isian :attribute harus berupa kode warna heksadesimal yang valid.',
    'image' => 'Isian :attribute harus berupa gambar.',
    'in' => 'Isian :attribute yang dipilih tidak valid.',
    'in_array' => 'Isian :attribute harus ada di dalam :other.',
    'in_array_keys' => 'Isian :attribute harus memuat setidaknya salah satu kunci berikut: :values.',
    'integer' => 'Isian :attribute harus berupa bilangan bulat.',
    'ip' => 'Isian :attribute harus berupa alamat IP yang valid.',
    'ipv4' => 'Isian :attribute harus berupa alamat IPv4 yang valid.',
    'ipv6' => 'Isian :attribute harus berupa alamat IPv6 yang valid.',
    'json' => 'Isian :attribute harus berupa string JSON yang valid.',
    'list' => 'Isian :attribute harus berupa daftar (list).',
    'lowercase' => 'Isian :attribute harus menggunakan huruf kecil.',
    'lt' => [
        'array' => 'Isian :attribute harus memiliki kurang dari :value butir.',
        'file' => 'Isian :attribute harus lebih kecil dari :value kilobita.',
        'numeric' => 'Isian :attribute harus lebih kecil dari :value.',
        'string' => 'Isian :attribute harus kurang dari :value karakter.',
    ],
    'lte' => [
        'array' => 'Isian :attribute tidak boleh memiliki lebih dari :value butir.',
        'file' => 'Isian :attribute harus lebih kecil dari atau sama dengan :value kilobita.',
        'numeric' => 'Isian :attribute harus lebih kecil dari atau sama dengan :value.',
        'string' => 'Isian :attribute harus kurang dari atau sama dengan :value karakter.',
    ],
    'mac_address' => 'Isian :attribute harus berupa alamat MAC yang valid.',
    'max' => [
        'array' => 'Isian :attribute tidak boleh memiliki lebih dari :max butir.',
        'file' => 'Isian :attribute tidak boleh lebih besar dari :max kilobita.',
        'numeric' => 'Isian :attribute tidak boleh lebih besar dari :max.',
        'string' => 'Isian :attribute tidak boleh lebih dari :max karakter.',
    ],
    'max_digits' => 'Isian :attribute tidak boleh memiliki lebih dari :max digit.',
    'mimes' => 'Isian :attribute harus berupa berkas bertipe: :values.',
    'mimetypes' => 'Isian :attribute harus berupa berkas bertipe: :values.',
    'min' => [
        'array' => 'Isian :attribute harus memiliki minimal :min butir.',
        'file' => 'Isian :attribute minimal harus berukuran :min kilobita.',
        'numeric' => 'Isian :attribute minimal bernilai :min.',
        'string' => 'Isian :attribute minimal harus :min karakter.',
    ],
    'min_digits' => 'Isian :attribute minimal harus memiliki :min digit.',
    'missing' => 'Isian :attribute tidak boleh ada.',
    'missing_if' => 'Isian :attribute tidak boleh ada ketika :other bernilai :value.',
    'missing_unless' => 'Isian :attribute tidak boleh ada kecuali :other bernilai :value.',
    'missing_with' => 'Isian :attribute tidak boleh ada ketika :values ditemukan.',
    'missing_with_all' => 'Isian :attribute tidak boleh ada ketika seluruh :values ditemukan.',
    'multiple_of' => 'Isian :attribute harus merupakan kelipatan dari :value.',
    'not_in' => 'Isian :attribute yang dipilih tidak valid.',
    'not_regex' => 'Format isian :attribute tidak valid.',
    'numeric' => 'Isian :attribute harus berupa angka.',
    'password' => [
        'letters' => 'Isian :attribute harus memuat setidaknya satu huruf.',
        'mixed' => 'Isian :attribute harus memuat setidaknya satu huruf besar dan satu huruf kecil.',
        'numbers' => 'Isian :attribute harus memuat setidaknya satu angka.',
        'symbols' => 'Isian :attribute harus memuat setidaknya satu simbol.',
        'uncompromised' => 'Isian :attribute telah muncul dalam kebocoran data. Silakan pilih :attribute yang berbeda.',
    ],
    'present' => 'Isian :attribute harus ada.',
    'present_if' => 'Isian :attribute harus ada ketika :other bernilai :value.',
    'present_unless' => 'Isian :attribute harus ada kecuali :other bernilai :value.',
    'present_with' => 'Isian :attribute harus ada ketika :values ditemukan.',
    'present_with_all' => 'Isian :attribute harus ada ketika seluruh :values ditemukan.',
    'prohibited' => 'Isian :attribute dilarang diisi.',
    'prohibited_if' => 'Isian :attribute dilarang diisi ketika :other bernilai :value.',
    'prohibited_if_accepted' => 'Isian :attribute dilarang diisi ketika :other diterima.',
    'prohibited_if_declined' => 'Isian :attribute dilarang diisi ketika :other ditolak.',
    'prohibited_unless' => 'Isian :attribute dilarang diisi kecuali :other berada di dalam :values.',
    'prohibits' => 'Isian :attribute melarang :other untuk hadir.',
    'regex' => 'Format isian :attribute tidak valid.',
    'required' => 'Isian :attribute wajib diisi.',
    'required_array_keys' => 'Isian :attribute wajib memuat entri untuk: :values.',
    'required_if' => 'Isian :attribute wajib diisi ketika :other bernilai :value.',
    'required_if_accepted' => 'Isian :attribute wajib diisi ketika :other diterima.',
    'required_if_declined' => 'Isian :attribute wajib diisi ketika :other ditolak.',
    'required_unless' => 'Isian :attribute wajib diisi kecuali :other berada di dalam :values.',
    'required_with' => 'Isian :attribute wajib diisi ketika :values ditemukan.',
    'required_with_all' => 'Isian :attribute wajib diisi ketika seluruh :values ditemukan.',
    'required_without' => 'Isian :attribute wajib diisi ketika :values tidak ditemukan.',
    'required_without_all' => 'Isian :attribute wajib diisi ketika tidak ada satu pun :values yang ditemukan.',
    'same' => 'Isian :attribute harus sama dengan :other.',
    'size' => [
        'array' => 'Isian :attribute harus memuat :size butir.',
        'file' => 'Isian :attribute harus berukuran :size kilobita.',
        'numeric' => 'Isian :attribute harus bernilai :size.',
        'string' => 'Isian :attribute harus berukuran :size karakter.',
    ],
    'starts_with' => 'Isian :attribute harus diawali dengan salah satu dari: :values.',
    'string' => 'Isian :attribute harus berupa teks string.',
    'timezone' => 'Isian :attribute harus berupa zona waktu yang valid.',
    'unique' => 'Isian :attribute sudah digunakan sebelumnya.',
    'uploaded' => 'Berkas :attribute gagal diunggah.',
    'uppercase' => 'Isian :attribute harus menggunakan huruf kapital.',
    'url' => 'Isian :attribute harus berupa format tautan URL yang valid.',
    'ulid' => 'Isian :attribute harus berupa ULID yang valid.',
    'uuid' => 'Isian :attribute harus berupa UUID yang valid.',

    /*
    |--------------------------------------------------------------------------
    | Baris Bahasa Validasi Kustom
    |--------------------------------------------------------------------------
    |
    | Di sini Anda dapat menentukan pesan validasi kustom untuk atribut
    | menggunakan konvensi "attribute.rule" untuk menamai baris.
    |
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Atribut Validasi Kustom
    |--------------------------------------------------------------------------
    |
    | Baris bahasa berikut digunakan untuk menukar placeholder atribut dengan
    | teks yang lebih mudah dibaca pengguna seperti "Alamat Surel" daripada "email".
    |
    */

    'attributes' => [
        'name' => 'nama',
        'email' => 'alamat surel',
        'password' => 'kata sandi',
        'password_confirmation' => 'konfirmasi kata sandi',
        'role' => 'peran',
        'nip' => 'NIP',
        'full_name' => 'nama lengkap',
        'unit' => 'unit kerja',
        'position' => 'jabatan',
        'phone_number' => 'nomor telepon',
        'brand' => 'merek',
        'model' => 'tipe model',
        'color' => 'warna',
        'imei' => 'nomor IMEI',
        'photo' => 'foto pegawai',
        'notes' => 'catatan',
    ],

];
