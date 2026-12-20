<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Parents could not tell what "Miscellaneous" paid for. The fee record owns its name, so rename
     * it there and every page shows the new one.
     */
    public function up(): void
    {
        DB::table('tuition_fees')
            ->whereIn(DB::raw('LOWER(TRIM(name))'), ['miscellaneous', 'miscellaneous fee', 'miscellaneous fees', 'misc'])
            ->update(['name' => 'Miscellaneous - Books']);
    }

    public function down(): void
    {
        DB::table('tuition_fees')
            ->where('name', 'Miscellaneous - Books')
            ->update(['name' => 'Miscellaneous']);
    }
};
