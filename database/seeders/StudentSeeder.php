<?php

namespace Database\Seeders;

use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    public function run(): void
    {
        $studentsData = [
            ['24001', 'Faizal Ramadhan', 'L', '7A', '1'],
            ['24002', 'Siti Aulia',      'P', '7A', '2'],
            ['24003', 'Rizky Ramadhan',  'L', '7A', '3'],
            ['24004', 'Nabila Putri',    'P', '7B', '1'],
            ['24005', 'Andi Pratama',    'L', '7B', '2'],
            ['24006', 'Maya Safitri',    'P', '7B', '3'],
            ['24007', 'Dimas Saputra',   'L', '8A', '1'],
            ['24008', 'Putri Amelia',    'P', '8A', '2'],
            ['24009', 'Rafi Maulana',    'L', '8A', '3'],
            ['24010', 'Nadia Khairunnisa', 'P', '8B', '1'],
            ['24011', 'Bagas Firmansyah', 'L', '8B', '2'],
            ['24012', 'Citra Anindya',   'P', '8B', '3'],
            ['24013', 'Arkan Wijaya',    'L', '9A', '1'],
            ['24014', 'Zahra Nurlaila',  'P', '9A', '2'],
            ['24015', 'Fajar Nugroho',   'L', '9A', '3'],
            ['24016', 'Aisyah Maharani', 'P', '9B', '1'],
            ['24017', 'Daffa Alfarizi',  'L', '9B', '2'],
            ['24018', 'Nayla Sabrina',   'P', '9B', '3'],
        ];

        foreach ($studentsData as $data) {
            [$nis, $name, $gender, $classroomName, $studentNumber] = $data;

            $classroom = Classroom::where('name', $classroomName)->firstOrFail();

            $user = User::updateOrCreate([
                'email' => $nis . '@smpmb.sch.id',
            ], [
                'name'      => $name,
                'username'  => $nis,
                'password'  => 'siswa' . $nis,
                'role'      => 'student',
                'is_active' => true,
            ]);

            $barcode = "SMB-{$nis}-{$studentNumber}-{$classroomName}";

            Student::updateOrCreate([
                'nis' => $nis,
            ], [
                'user_id'        => $user->id,
                'classroom_id'   => $classroom->id,
                'student_number' => $studentNumber,
                'gender'         => $gender,
                'barcode'        => $barcode,
            ]);
        }
    }
}
