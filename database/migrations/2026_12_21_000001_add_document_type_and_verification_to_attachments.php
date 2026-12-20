<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attachments', function (Blueprint $table) {
            // Which requirement the file answers (App\Enums\RequirementDocument), null for other uploads.
            $table->string('document_type')->nullable()->index();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
        });

        // Until now the type was only kept in the folder name: enrollments/{id}/{type}/file.pdf
        DB::table('attachments')
            ->where('file_dir', 'like', '%enrollments/%')
            ->orderBy('id')
            ->each(function ($attachment) {
                if (preg_match('#enrollments/\d+/([a-z0-9_]+)/#', $attachment->file_dir, $match)) {
                    DB::table('attachments')
                        ->where('id', $attachment->id)
                        ->update(['document_type' => $match[1]]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('attachments', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign(['verified_by']);
            }
            $table->dropIndex(['document_type']);
        });

        Schema::table('attachments', function (Blueprint $table) {
            $table->dropColumn(['document_type', 'verified_at', 'verified_by']);
        });
    }
};
