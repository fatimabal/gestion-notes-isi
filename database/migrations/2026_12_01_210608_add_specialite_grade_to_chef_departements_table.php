<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chef_departements', function (Blueprint $table) {
            $table->string('specialite')->nullable()->after('mandat');
            $table->string('grade')->nullable()->after('specialite');
        });
    }

    public function down(): void
    {
        Schema::table('chef_departements', function (Blueprint $table) {
            $table->dropColumn(['specialite', 'grade']);
        });
    }
};