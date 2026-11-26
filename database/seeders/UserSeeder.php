<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::query()->firstOrNew(['email' => 'admin@computerstore.com']);
        $admin->forceFill([
            'name' => 'ComputerStore Admin',
            'email' => 'admin@computerstore.com',
            'password' => Hash::make('admin123'),
            'phone' => '0987654321',
            'address' => 'Ha Noi, Viet Nam',
            'role' => 'admin',
            'email_verified_at' => $admin->email_verified_at ?? now(),
        ])->save();

        $customer = User::query()->firstOrNew(['email' => 'khachhang@gmail.com']);
        $customer->forceFill([
            'name' => 'Nguyen Van Khach',
            'email' => 'khachhang@gmail.com',
            'password' => Hash::make('client123'),
            'phone' => '0123456789',
            'address' => 'TP. Ho Chi Minh, Viet Nam',
            'role' => 'customer',
            'email_verified_at' => $customer->email_verified_at ?? now(),
        ])->save();
    }
}
