<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Classroom;
use App\Models\Material;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ElearningSeeder extends Seeder
{
    public function run(): void
    {
        Storage::disk('public')->put('materials/dummy-matematika-pecahan.pdf', 'Materi dummy Matematika - Pecahan');
        Storage::disk('public')->put('materials/dummy-ipa-ekosistem.pdf', 'Materi dummy IPA - Ekosistem');
        Storage::disk('public')->put('materials/dummy-bahasa-indonesia.docx', 'Materi dummy Bahasa Indonesia');
        Storage::disk('public')->put('assignments/dummy-latihan-pecahan.pdf', 'Lampiran tugas dummy Latihan Pecahan');
        Storage::disk('public')->put('assignments/dummy-laporan-ekosistem.pdf', 'Lampiran tugas dummy Laporan Ekosistem');
        Storage::disk('public')->put('submissions/dummy-jawaban.pdf', 'Jawaban dummy siswa');

        $classrooms = Classroom::with(['homeroomTeacher', 'students'])->orderBy('name')->get();

        foreach ($classrooms as $classroom) {
            $teacher = $classroom->homeroomTeacher;

            if (! $teacher) {
                continue;
            }

            $materials = [
                [
                    'title'       => "Materi Pecahan {$classroom->name}",
                    'description' => 'Pengenalan pecahan, operasi dasar, dan contoh soal.',
                    'file_path'   => 'materials/dummy-matematika-pecahan.pdf',
                ],
                [
                    'title'       => "Materi Ekosistem {$classroom->name}",
                    'description' => 'Komponen biotik, abiotik, rantai makanan, dan jaring makanan.',
                    'file_path'   => 'materials/dummy-ipa-ekosistem.pdf',
                ],
                [
                    'title'       => "Materi Teks Deskripsi {$classroom->name}",
                    'description' => 'Struktur teks deskripsi dan latihan menulis paragraf.',
                    'file_path'   => 'materials/dummy-bahasa-indonesia.docx',
                ],
            ];

            foreach ($materials as $material) {
                Material::updateOrCreate([
                    'classroom_id' => $classroom->id,
                    'title'        => $material['title'],
                ], [
                    'teacher_id'   => $teacher->id,
                    'description'  => $material['description'],
                    'file_path'    => $material['file_path'],
                ]);
            }

            $assignmentData = [
                [
                    'title'        => "Latihan Pecahan {$classroom->name}",
                    'instructions' => 'Kerjakan soal pecahan pada lampiran, lalu unggah jawaban dalam format PDF.',
                    'file_path'    => 'assignments/dummy-latihan-pecahan.pdf',
                    'due_date'     => Carbon::now('Asia/Jakarta')->addDays(7),
                ],
                [
                    'title'        => "Laporan Ekosistem {$classroom->name}",
                    'instructions' => 'Buat laporan pengamatan ekosistem sekitar rumah atau sekolah.',
                    'file_path'    => 'assignments/dummy-laporan-ekosistem.pdf',
                    'due_date'     => Carbon::now('Asia/Jakarta')->addDays(14),
                ],
            ];

            foreach ($assignmentData as $data) {
                $assignment = Assignment::updateOrCreate([
                    'classroom_id' => $classroom->id,
                    'title'        => $data['title'],
                ], [
                    'teacher_id'   => $teacher->id,
                    'instructions' => $data['instructions'],
                    'file_path'    => $data['file_path'],
                    'due_date'     => $data['due_date'],
                ]);

                foreach ($classroom->students->take(2) as $index => $student) {
                    AssignmentSubmission::updateOrCreate([
                        'assignment_id' => $assignment->id,
                        'student_id'    => $student->id,
                    ], [
                        'file_path'        => 'submissions/dummy-jawaban.pdf',
                        'status'           => $index === 0 ? 'graded' : 'submitted',
                        'student_note'     => 'Jawaban dummy untuk testing.',
                        'submitted_at'     => Carbon::now('Asia/Jakarta')->subDays($index + 1),
                        'grade'            => $index === 0 ? 88 : null,
                        'teacher_feedback' => $index === 0 ? 'Bagus, pertahankan.' : null,
                    ]);
                }
            }
        }
    }
}
