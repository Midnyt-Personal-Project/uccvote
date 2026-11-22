<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who a nomination voucher is for: a student (CGPA is checked), a staff
 * member, or someone else (e.g. a PTA parent). Neither of the last two needs a CGPA.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->string('voucher_type', 10)->default('student')->after('poll_id');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn('voucher_type');
        });
    }
};
