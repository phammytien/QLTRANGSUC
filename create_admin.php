<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// Thông tin admin
$username = 'admin';
$email = 'admin@jewelry.com';
$password = 'admin123'; // Mật khẩu bạn muốn đặt
$fullname = 'Administrator';

// Kiểm tra xem admin đã tồn tại chưa
$existingAdmin = DB::table('users')->where('username', $username)->first();

if ($existingAdmin) {
    // Cập nhật role và mật khẩu cho admin hiện tại
    DB::table('users')
        ->where('username', $username)
        ->update([
            'role' => 'admin',
            'password' => Hash::make($password),
            'updated_at' => now()
        ]);
    
    echo "✓ Đã cập nhật tài khoản admin!\n";
    echo "Username: $username\n";
    echo "Password: $password\n";
} else {
    // Tạo admin mới
    DB::table('users')->insert([
        'username' => $username,
        'email' => $email,
        'password' => Hash::make($password),
        'fullname' => $fullname,
        'role' => 'admin',
        'phone_number' => '0123456789',
        'date_of_birth' => '1990-01-01',
        'address' => 'Hà Nội',
        'is_locked' => 0,
        'created_at' => now(),
        'updated_at' => now()
    ]);
    
    echo "✓ Đã tạo tài khoản admin mới!\n";
    echo "Username: $username\n";
    echo "Email: $email\n";
    echo "Password: $password\n";
}

echo "\n=== Danh sách tất cả users ===\n";
$users = DB::table('users')->select('id', 'username', 'email', 'role')->get();
foreach ($users as $user) {
    echo "ID: {$user->id} | Username: {$user->username} | Email: {$user->email} | Role: {$user->role}\n";
}
