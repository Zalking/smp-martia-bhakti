<?php

namespace Database\Seeders;

use App\Models\Classroom;
use App\Models\Teacher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ScheduleSeeder extends Seeder
{
    public function run(): void
    {
        $classroomMap = Classroom::query()
            ->get()
            ->mapWithKeys(fn ($classroom) => [$classroom->name => $classroom->id]);

        $teacherMap = Teacher::query()
            ->with('user')
            ->get()
            ->mapWithKeys(fn ($teacher) => [$teacher->user?->name => $teacher->id]);

        // Reset jadwal agar data selalu sinkron dengan konfigurasi terbaru seeder.
        DB::table('schedules')->delete();

        $scheduleRows = [
            // 1) Sri Wahyuni, S.Pd.
            ['classroom' => '7A', 'day' => 'Senin', 'start' => '08:00:00', 'end' => '09:30:00', 'subject' => 'Matematika', 'teacher' => 'Sri Wahyuni, S.Pd.'],
            ['classroom' => '7A', 'day' => 'Jumat', 'start' => '10:00:00', 'end' => '11:30:00', 'subject' => 'Bahasa Inggris', 'teacher' => 'Sri Wahyuni, S.Pd.'],
            ['classroom' => '9B', 'day' => 'Rabu', 'start' => '08:00:00', 'end' => '09:30:00', 'subject' => 'Matematika', 'teacher' => 'Sri Wahyuni, S.Pd.'],

            // 2) Anjani Putri Lestari, S.Pd.
            ['classroom' => '7A', 'day' => 'Senin', 'start' => '10:00:00', 'end' => '12:00:00', 'subject' => 'IPA', 'teacher' => 'Anjani Putri Lestari, S.Pd.'],
            ['classroom' => '9B', 'day' => 'Kamis', 'start' => '14:00:00', 'end' => '15:30:00', 'subject' => 'Bimbingan Konseling', 'teacher' => 'Anjani Putri Lestari, S.Pd.'],

            // 3) Dewi Kartika Sari, S.Pd.I.
            ['classroom' => '7A', 'day' => 'Senin', 'start' => '12:30:00', 'end' => '14:00:00', 'subject' => 'Agama', 'teacher' => 'Dewi Kartika Sari, S.Pd.I.'],
            ['classroom' => '9B', 'day' => 'Selasa', 'start' => '08:00:00', 'end' => '09:30:00', 'subject' => 'Ekonomi', 'teacher' => 'Dewi Kartika Sari, S.Pd.I.'],

            // 4) Rizki Maulana Pratama, S.Pd.
            ['classroom' => '7A', 'day' => 'Senin', 'start' => '14:00:00', 'end' => '15:30:00', 'subject' => 'PJOK', 'teacher' => 'Rizki Maulana Pratama, S.Pd.'],
            ['classroom' => '9B', 'day' => 'Selasa', 'start' => '08:00:00', 'end' => '09:30:00', 'subject' => 'PJOK', 'teacher' => 'Rizki Maulana Pratama, S.Pd.'],

            // Guru lain dari UserSeeder agar tetap punya ruang kelas/jadwal di UI.
            ['classroom' => '8A', 'day' => 'Selasa', 'start' => '10:00:00', 'end' => '11:30:00', 'subject' => 'Bahasa Indonesia', 'teacher' => 'Sanjaya Adi Nugraha, S.Pd.'],
            ['classroom' => '8B', 'day' => 'Rabu', 'start' => '08:00:00', 'end' => '09:30:00', 'subject' => 'Sejarah Indonesia', 'teacher' => 'Astuti Wulandari, S.Hum.'],
            ['classroom' => '9A', 'day' => 'Rabu', 'start' => '10:00:00', 'end' => '11:30:00', 'subject' => 'Seni Budaya', 'teacher' => 'Ranti Maharani, S.Sn.'],
            ['classroom' => '8A', 'day' => 'Kamis', 'start' => '08:00:00', 'end' => '09:30:00', 'subject' => 'IPS', 'teacher' => 'Rani Permatasari, S.Pd.'],
            ['classroom' => '8B', 'day' => 'Kamis', 'start' => '10:00:00', 'end' => '11:30:00', 'subject' => 'TIK', 'teacher' => 'Haryanto Saputra, S.Kom.'],
            ['classroom' => '9A', 'day' => 'Kamis', 'start' => '12:30:00', 'end' => '14:00:00', 'subject' => 'Sosiologi', 'teacher' => 'Windi Aprilia, S.Sos.'],
            ['classroom' => '8A', 'day' => 'Jumat', 'start' => '08:00:00', 'end' => '09:30:00', 'subject' => 'PKN', 'teacher' => 'Rona Melati, S.Pd.'],
            ['classroom' => '8B', 'day' => 'Jumat', 'start' => '10:00:00', 'end' => '11:30:00', 'subject' => 'Bahasa Sunda', 'teacher' => 'Cecep Suherman, S.Pd.'],
            ['classroom' => '9A', 'day' => 'Jumat', 'start' => '12:30:00', 'end' => '14:00:00', 'subject' => 'Kimia', 'teacher' => 'Norta Amelia Putri, S.Si.'],
        ];

        foreach ($scheduleRows as $row) {
            $classroomId = $classroomMap[$row['classroom']] ?? null;
            $teacherId = $teacherMap[$row['teacher']] ?? null;

            if (! $classroomId || ! $teacherId) {
                continue;
            }

            DB::table('schedules')->updateOrInsert(
                [
                    'classroom_id' => $classroomId,
                    'day' => $row['day'],
                    'start_time' => $row['start'],
                ],
                [
                    'teacher_id' => $teacherId,
                    'subject_name' => $row['subject'],
                    'end_time' => $row['end'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}
