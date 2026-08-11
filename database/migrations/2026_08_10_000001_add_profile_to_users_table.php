<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('callsign')->nullable()->after('name');
            $table->string('location')->nullable()->after('callsign');
            $table->string('group_affiliation')->nullable()->after('location');
            $table->string('role')->default('user')->after('group_affiliation');
            $table->string('status')->default('pending')->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['callsign', 'location', 'group_affiliation', 'role', 'status']);
        });
    }
};
