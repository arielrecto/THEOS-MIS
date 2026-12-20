<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            // App\Enums\PaymentType. Null for payments made before this column existed.
            $table->string('payment_type')->nullable();
            $table->foreignId('enrollment_form_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign(['enrollment_form_id']);
            }
            $table->dropColumn(['payment_type', 'enrollment_form_id']);
        });
    }
};
