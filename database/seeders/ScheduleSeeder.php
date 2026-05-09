<?php

namespace Database\Seeders;

use App\Models\ClassroomSubject;
use App\Models\Schedule;
use Illuminate\Database\Seeder;

class ScheduleSeeder extends Seeder
{
    public function run(): void
    {
        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'];
        $css  = ClassroomSubject::all();

        foreach ($css as $index => $cs) {
            Schedule::create([
                'classroom_subject_id' => $cs->id,
                'day'                  => $days[$index % count($days)],
                'start_time'           => '07:30:00',
                'end_time'             => '09:00:00',
                'room'                 => 'Ruang ' . ($index + 1),
                'is_active'            => true,
            ]);
        }
    }
}