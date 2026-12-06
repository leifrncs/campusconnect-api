<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->after('id')
                ->constrained('users')
                ->nullOnDelete();
        });

        // Backfill user_id for existing students matching by email, and sync
        // any student name/number edits that happened before two-way sync existed.
        $students = DB::table('students')->whereNull('user_id')->get();
        foreach ($students as $student) {
            $user = DB::table('users')->where('email', $student->email)->first();
            if ($user) {
                DB::table('students')
                    ->where('id', $student->id)
                    ->update(['user_id' => $user->id]);

                if ($student->updated_at && $user->updated_at && $student->updated_at > $user->updated_at) {
                    DB::table('users')
                        ->where('id', $user->id)
                        ->update([
                            'name' => $student->name,
                            'student_id' => $student->student_number,
                            'updated_at' => now(),
                        ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
