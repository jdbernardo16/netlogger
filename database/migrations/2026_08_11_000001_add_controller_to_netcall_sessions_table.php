<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('netcall_sessions', function (Blueprint $table) {
            $table->string('controller_callsign')->nullable()->after('notes');
            $table->string('controller_name')->nullable()->after('controller_callsign');
        });
    }

    public function down(): void
    {
        Schema::table('netcall_sessions', function (Blueprint $table) {
            $table->dropColumn(['controller_callsign', 'controller_name']);
        });
    }
};
