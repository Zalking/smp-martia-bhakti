<?php

namespace Database\Seeders;

use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name'      => 'Admin SMP Martia Bhakti',
            'email'     => 'admin@smp-martia.sch.id',
            'password'  => Hash::make('admin123'),
            'role'      => 'admin',
            'is_active' => true,
        ]);

        $teacherUser = User::create([
            'name'      => 'Budi Santoso, S.Pd',
            'email'     => 'budi.santoso@smp-martia.sch.id',
            'password'  => Hash::make('teacher123'),
            'role'      => 'teacher',
            'is_active' => true,
        ]);

        Teacher::create([
            'user_id'        => $teacherUser->id,
            'nip'            => '198501012010011001',
            'gender'         => 'male',
            'specialization' => 'Matematika',
            'phone'          => '081234567890',
        ]);

        $studentUser = User::create([
            'name'      => 'Andi Pratama',
            'email'     => 'andi.pratama@siswa.smp-martia.sch.id',
            'password'  => Hash::make('siswa123'),
            'role'      => 'student',
            'is_active' => true,
        ]);

        Student::create([
            'user_id'      => $studentUser->id,
            'classroom_id' => null, // nanti diisi oleh ClassroomSeeder
            'nis'          => '2024001',
            'nisn'         => '0012345678',
            'gender'       => 'male',
            'birth_date'   => '2010-05-15',
            'parent_name'  => 'Bapak Pratama',
            'parent_phone' => '081298765432',
            'qr_code'      => $this->generateStudentQR('2024001'),
        ]);
    }

    private function generateStudentQR(string $nis): string
    {
        return 'SISWA-' . $nis . '-' . strtoupper(Str::random(6));
    }
}