<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('netcall_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->nullable()->constrained('netcall_sessions')->nullOnDelete();
            $table->foreignId('database_entry_id')->nullable()->constrained('database_entries')->nullOnDelete();
            $table->string('callsign');
            $table->string('name')->nullable();
            $table->string('location')->nullable();
            $table->string('group_affiliation')->nullable();
            $table->boolean('acknowledged')->default(false);
            $table->timestamp('checked_in_at')->useCurrent();
            $table->timestamps();

            $table->index('callsign');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('netcall_logs');
    }
};
