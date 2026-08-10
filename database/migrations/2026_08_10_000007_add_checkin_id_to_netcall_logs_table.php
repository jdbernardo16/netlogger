<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('netcall_logs', function (Blueprint $table) {
            $table->foreignId('checkin_id')->nullable()->after('id')->constrained('checkins')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('netcall_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('checkin_id');
        });
    }
};
