<?php

namespace App\Providers;

use App\Enums\Rol;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);

        Gate::before(function ($user, string $ability) {
            if ($user->rol()->isAdmin()) {
                return true;
            }

            if (! Schema::hasTable('rol_permiso') || ! Schema::hasTable('permiso')) {
                return null;
            }

            return $this->tienePermiso($user, $ability) ?: null;
        });

        Gate::define('is-admin', function ($user) {
            return $user->rol()->isAdmin();
        });

        Gate::define('is-profesor', function ($user) {
            return (int) $user->id_rol === Rol::PROFESOR->value;
        });

        Gate::define('is-apoderado', function ($user) {
            return (int) $user->id_rol === Rol::APODERADO->value;
        });

        Gate::define('fichas-medicas', function ($user) {
            return $this->tienePermiso($user, 'admin.fichas-medicas.index');
        });

        Gate::define('permiso-dinamico', function ($user, string $permiso) {
            return $this->tienePermiso($user, $permiso);
        });

        Gate::define('profesor-horario', function ($user) {
            if ($this->tienePermiso($user, 'profesor.horario')) {
                return true;
            }

            $inicio = microtime(true);

            if ((int) $user->id_rol !== Rol::PROFESOR->value) {
                Log::info('[PERF] Gate profesor-horario', [
                    'ms' => round((microtime(true) - $inicio) * 1000, 2),
                    'resultado' => false,
                    'motivo' => 'no_profesor',
                    'id_usuario' => $user->id_usuario ?? null,
                ]);

                return false;
            }

            $inicioSchema = microtime(true);
            if (!Schema::hasTable('profesor') || !Schema::hasColumn('profesor', 'id_persona')) {
                Log::info('[PERF] Gate profesor-horario schema', [
                    'ms' => round((microtime(true) - $inicioSchema) * 1000, 2),
                    'id_usuario' => $user->id_usuario ?? null,
                ]);

                Log::info('[PERF] Gate profesor-horario', [
                    'ms' => round((microtime(true) - $inicio) * 1000, 2),
                    'resultado' => true,
                    'motivo' => 'schema_incompleto',
                    'id_usuario' => $user->id_usuario ?? null,
                ]);

                return true;
            }

            Log::info('[PERF] Gate profesor-horario schema', [
                'ms' => round((microtime(true) - $inicioSchema) * 1000, 2),
                'id_usuario' => $user->id_usuario ?? null,
            ]);

            $inicioConsulta = microtime(true);
            $resultado = (bool) DB::table('profesor as p')
                ->where('p.id_persona', $user->id_persona)
                ->exists();

            Log::info('[PERF] Gate profesor-horario consulta', [
                'ms' => round((microtime(true) - $inicioConsulta) * 1000, 2),
                'resultado' => $resultado,
                'id_usuario' => $user->id_usuario ?? null,
            ]);

            Log::info('[PERF] Gate profesor-horario', [
                'ms' => round((microtime(true) - $inicio) * 1000, 2),
                'resultado' => $resultado,
                'motivo' => 'consulta_permiso',
                'id_usuario' => $user->id_usuario ?? null,
            ]);

            return $resultado;
        });
    }

    private function tienePermiso($user, string $permiso): bool
    {
        if ($user->rol()->isAdmin()) {
            return true;
        }

        if (! Schema::hasTable('rol_permiso') || ! Schema::hasTable('permiso')) {
            return false;
        }

        $nombres = $this->nombresPermiso($permiso);

        if (Schema::hasTable('usuario_permiso')) {
            $permisoUsuario = DB::table('usuario_permiso as up')
                ->join('permiso as p', 'p.id_permiso', '=', 'up.id_permiso')
                ->leftJoin('funcionalidad as f', 'f.id_funcionalidad', '=', 'p.id_funcionalidad')
                ->where('up.id_usuario', (int) $user->id_usuario)
                ->where(function ($query) use ($nombres) {
                    $query->whereIn('p.codigo', $nombres)
                        ->orWhereIn('f.nombre', $nombres);
                })
                ->orderByDesc('up.id_usuario_permiso')
                ->value('up.otorgado');

            if ($permisoUsuario !== null) {
                return (bool) $permisoUsuario;
            }
        }

        return DB::table('rol_permiso as rp')
            ->join('permiso as p', 'p.id_permiso', '=', 'rp.id_permiso')
            ->leftJoin('funcionalidad as f', 'f.id_funcionalidad', '=', 'p.id_funcionalidad')
            ->where('rp.id_rol', (int) $user->id_rol)
            ->where('rp.otorgado', true)
            ->where(function ($query) use ($nombres) {
                $query->whereIn('p.codigo', $nombres)
                    ->orWhereIn('f.nombre', $nombres);
            })
            ->exists();
    }

    private function nombresPermiso(string $permiso): array
    {
        $normalizado = preg_replace('/^admin\./', '', $permiso);

        return array_values(array_unique([
            $permiso,
            $normalizado,
            str_replace('.', '_', $normalizado),
            match ($normalizado) {
                'profesores.index' => 'ver_docentes',
                'profesor.horario' => 'ver_horarios',
                'apoderado.consulta' => 'ver_estudiantes',
                default => $normalizado,
            },
        ]));
    }
}
