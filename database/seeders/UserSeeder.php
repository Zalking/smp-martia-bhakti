<?php

namespace Database\Seeders;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {

        User::updateOrCreate([
            'email' => 'admin@smp-martiabhakti.sch.id',
        ], [
            'name'      => 'Administrator',
            'username'  => 'admin',
            'password'  => 'password',
            'role'      => 'admin',
            'is_active' => true,
        ]);

        $teachers = [
            ['name' => 'Sri Wahyuni, S.Pd.', 'nip' => '198001010001', 'gender' => 'P', 'phone' => '08121111001'],
            ['name' => 'Anjani Putri Lestari, S.Pd.', 'nip' => '198001010002', 'gender' => 'P', 'phone' => '08121111002'],
            ['name' => 'Dewi Kartika Sari, S.Pd.I.', 'nip' => '198001010003', 'gender' => 'P', 'phone' => '08121111003'],
            ['name' => 'Rizki Maulana Pratama, S.Pd.', 'nip' => '198001010004', 'gender' => 'L', 'phone' => '08121111004'],
            ['name' => 'Sanjaya Adi Nugraha, S.Pd.', 'nip' => '198001010005', 'gender' => 'L', 'phone' => '08121111005'],
            ['name' => 'Astuti Wulandari, S.Hum.', 'nip' => '198001010006', 'gender' => 'P', 'phone' => '08121111006'],
            ['name' => 'Ranti Maharani, S.Sn.', 'nip' => '198001010007', 'gender' => 'P', 'phone' => '08121111007'],
            ['name' => 'Rani Permatasari, S.Pd.', 'nip' => '198001010008', 'gender' => 'P', 'phone' => '08121111008'],
            ['name' => 'Haryanto Saputra, S.Kom.', 'nip' => '198001010009', 'gender' => 'L', 'phone' => '08121111009'],
            ['name' => 'Windi Aprilia, S.Sos.', 'nip' => '198001010010', 'gender' => 'P', 'phone' => '08121111010'],
            ['name' => 'Rona Melati, S.Pd.', 'nip' => '198001010011', 'gender' => 'P', 'phone' => '08121111011'],
            ['name' => 'Cecep Suherman, S.Pd.', 'nip' => '198001010012', 'gender' => 'L', 'phone' => '08121111012'],
            ['name' => 'Norta Amelia Putri, S.Si.', 'nip' => '198001010013', 'gender' => 'P', 'phone' => '08121111013'],
        ];

        foreach ($teachers as $data) {
            $username = str($data['name'])
                ->lower()
                ->replaceMatches('/[^a-z0-9]+/', '_')
                ->trim('_')
                ->toString();

            $email = "{$username}@smp-martiabhakti.sch.id";

            $user = User::updateOrCreate([
                'email' => $email,
            ], [
                'name'      => $data['name'],
                'username'  => $username,
                'password'  => 'password',
                'role'      => 'teacher',
                'is_active' => true,
            ]);

            Teacher::updateOrCreate([
                'user_id' => $user->id,
            ], [
                'nip'     => $data['nip'],
                'gender'  => $data['gender'],
                'phone'   => $data['phone'],
                'address' => 'Bekasi, Jawa Barat',
            ]);
        }
    }
}
