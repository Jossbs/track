<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LegacyProjectMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migra_los_proyectos_de_la_tabla_legacy(): void
    {
        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        DB::table('projects')->insert([
            'nombre' => 'Proyecto anterior',
            'descripcion' => 'Conservado durante la migración.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path(
            'migrations/2026_08_04_000009_migrate_legacy_projects_table.php'
        );
        $migration->up();

        $this->assertFalse(Schema::hasTable('projects'));
        $this->assertDatabaseHas('proyectos', [
            'nombre' => 'Proyecto anterior',
            'usuario_id' => DB::table('usuarios')
                ->where('email', 'legacy@track.local')
                ->value('id'),
        ]);
    }
}
