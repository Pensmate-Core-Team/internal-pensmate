<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $programs = [
            'TRI C' => 'D4 Teknologi Rekayasa Internet',
            'Telkom C' => 'D4 Teknik Telekomunikasi',
            '2 D4 Elektro Industri A' => 'D4 Teknik Elektronika Industri',
            '2 D4 Teknik Elektronika B' => 'D4 Teknik Elektronika',
            '2 D4 IT B' => 'D4 Teknik Informatika',
            '2 D4 IT D' => 'D4 Teknik Informatika',
            '2 D4 TRM B' => 'D4 Teknologi Rekayasa Multimedia',
            '2 TRM A' => 'D4 Teknologi Rekayasa Multimedia',
            '2 CE C' => 'D4 Teknik Komputer',
            '2 CE B' => 'D4 Teknik Komputer',
        ];

        DB::transaction(function () use ($programs) {
            foreach ($programs as $class => $program) {
                $members = DB::table('users')->where('generation', 1)
                    ->where('import_source_key', 'like', 'pensmate-gen-1:%')->where('class_name', $class);

                (clone $members)->where(fn ($query) => $query->whereNull('study_program')->orWhere('study_program', ''))
                    ->update(['study_program' => $program]);

                $members->update(['class_name' => null]);
            }
        });
    }

    public function down(): void
    {
        // Keep corrected study programs. The original class labels can be restored from the pre-migration backup.
    }
};
