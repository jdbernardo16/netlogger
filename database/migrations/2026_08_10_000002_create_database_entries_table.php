<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('database_entries', function (Blueprint $table) {
            $table->id();
            $table->string('callsign')->unique();
            $table->string('name')->nullable();
            $table->string('location')->nullable();
            $table->string('group_affiliation')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('name');
            $table->index('group_affiliation');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('database_entries');
    }
};
