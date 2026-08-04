<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const LEGACY_EMAIL = 'legacy@track.local';

    public function up(): void
    {
        if (! Schema::hasTable('projects')) {
            return;
        }

        $legacyProjects = DB::table('projects')->get();

        if ($legacyProjects->isNotEmpty()) {
            $legacyUser = DB::table('usuarios')
                ->where('email', self::LEGACY_EMAIL)
                ->first();

            $legacyUserId = $legacyUser?->id ?? DB::table('usuarios')->insertGetId([
                'nombre' => 'Migración legacy',
                'email' => self::LEGACY_EMAIL,
                'email_verified_at' => null,
                'password' => Hash::make(Str::random(64)),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($legacyProjects as $legacyProject) {
                $project = [
                    'usuario_id' => $legacyUserId,
                    'nombre' => $legacyProject->nombre,
                    'descripcion' => $legacyProject->descripcion,
                    'created_at' => $legacyProject->created_at,
                    'updated_at' => $legacyProject->updated_at,
                    'deleted_at' => $legacyProject->deleted_at,
                ];

                if (! DB::table('proyectos')->where('id', $legacyProject->id)->exists()) {
                    $project['id'] = $legacyProject->id;
                }

                DB::table('proyectos')->insert($project);
            }

            if (DB::getDriverName() === 'pgsql') {
                DB::statement(
                    "SELECT setval(pg_get_serial_sequence('proyectos', 'id'), ".
                    'COALESCE((SELECT MAX(id) FROM proyectos), 1), true)'
                );
            }
        }

        Schema::dropIfExists('projects');
    }

    public function down(): void
    {
        if (! Schema::hasTable('projects')) {
            Schema::create('projects', function (Blueprint $table) {
                $table->id();
                $table->string('nombre');
                $table->text('descripcion')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('proyectos') || ! Schema::hasTable('usuarios')) {
            return;
        }

        $legacyUser = DB::table('usuarios')
            ->where('email', self::LEGACY_EMAIL)
            ->first();

        if (! $legacyUser) {
            return;
        }

        DB::table('proyectos')
            ->where('usuario_id', $legacyUser->id)
            ->get()
            ->each(function (object $project): void {
                DB::table('projects')->insert([
                    'id' => $project->id,
                    'nombre' => $project->nombre,
                    'descripcion' => $project->descripcion,
                    'created_at' => $project->created_at,
                    'updated_at' => $project->updated_at,
                    'deleted_at' => $project->deleted_at,
                ]);
            });

        DB::table('proyectos')->where('usuario_id', $legacyUser->id)->delete();
        DB::table('usuarios')->where('id', $legacyUser->id)->delete();
    }
};
