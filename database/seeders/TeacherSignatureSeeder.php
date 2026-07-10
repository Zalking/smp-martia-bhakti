<?php

namespace Database\Seeders;

use App\Models\Classroom;
use App\Models\TeacherSignature;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class TeacherSignatureSeeder extends Seeder
{
    public function run(): void
    {
        $date = Carbon::now('Asia/Jakarta');

        Classroom::with('homeroomTeacher')->get()->each(function (Classroom $classroom) use ($date): void {
            TeacherSignature::updateOrCreate([
                'classroom_id' => $classroom->id,
                'month'        => $date->month,
                'year'         => $date->year,
            ], [
                'teacher_id'     => $classroom->homeroom_teacher_id,
                'status'         => $classroom->homeroom_teacher_id ? 'signed' : 'pending',
                'signature_hash' => hash('sha256', "{$classroom->id}-{$date->month}-{$date->year}"),
                'summary_data'   => [
                    'hadir' => 18,
                    'terlambat' => 2,
                    'izin' => 1,
                    'sakit' => 1,
                    'alpha' => 1,
                ],
                'pdf_path'       => "reports/rekap-{$classroom->name}-{$date->month}-{$date->year}.pdf",
            ]);
        });
    }
}
