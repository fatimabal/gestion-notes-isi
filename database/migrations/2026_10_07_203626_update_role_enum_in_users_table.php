<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    if (DB::getDriverName() === 'mysql') {
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM(
            'etudiant', 'enseignant', 'scolarite', 'parent',
            'comptable', 'chef_departement', 'admin'
        )");
    }
    // PostgreSQL : rien à faire, le type string gère déjà les valeurs
}

public function down(): void
{
    if (DB::getDriverName() === 'mysql') {
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM(
            'etudiant', 'enseignant', 'scolarite', 'parent'
        )");
    }
}
};
