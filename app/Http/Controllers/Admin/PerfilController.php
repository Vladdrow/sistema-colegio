<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Rol;
use App\Http\Controllers\Controller;
use App\Models\Persona;
use App\Models\Profesor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

// CU08: Controlador para gestionar el perfil del usuario autenticado.
class PerfilController extends Controller
{
    // CU08: Muestra los datos actuales del usuario logueado.
    public function show(Request $request)
    {
        $usuario = $request->user();
        $usuario->loadMissing('persona');
        $perfil = $this->resolverPerfil($usuario);
        $puedeEditarUsername = $this->puedeEditarUsername($usuario, $perfil);

        return view('admin.perfil.index', compact('usuario', 'perfil', 'puedeEditarUsername'));
    }

    // CU08: Actualiza datos personales permitidos y datos de acceso editables.
    public function update(Request $request)
    {
        $usuario = $request->user();
        $usuario->loadMissing('persona');
        $perfil = $this->resolverPerfil($usuario);

        $data = $request->validate($this->reglasPerfil($usuario, $perfil));

        DB::transaction(function () use ($usuario, $perfil, $data) {
            if ($this->puedeEditarUsername($usuario, $perfil) && array_key_exists('username', $data)) {
                $usuario->username = $data['username'];
                $usuario->save();
            }

            $persona = $this->personaDelPerfil($usuario, $perfil);

            if ($persona) {
                $persona->fill($this->datosPersonaPermitidos($data, $perfil['tipo']))->save();
            }

            if (array_key_exists('correo', $data)) {
                $usuario->email = $data['correo'];
                $usuario->save();
            }
        });

        return redirect()->route('profile')
            ->with('mensaje', 'Perfil actualizado exitosamente')
            ->with('icono', 'success');
    }

    // CU08: Cambia la contrasena verificando la contrasena actual.
    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'new_password' => [
                'required',
                'confirmed',
                Password::min(8)->letters()->mixedCase()->numbers()->symbols(),
            ],
        ], [
            'current_password.current_password' => 'Contrasena actual incorrecta',
            'new_password.confirmed' => 'Las contrasenas no coinciden',
        ]);

        $usuario = $request->user();
        $usuario->password = Hash::make($data['new_password']);
        $usuario->save();

        return redirect()->route('profile')
            ->with('mensaje', 'Contrasena actualizada exitosamente')
            ->with('icono', 'success');
    }

    // CU08: Ubica el registro personal asociado al usuario segun su rol.
    private function resolverPerfil($usuario): array
    {
        $rol = Rol::tryFrom((int) $usuario->id_rol);

        return match ($rol) {
            Rol::PROFESOR => [
                'tipo' => 'profesor',
                'titulo' => 'Docente',
                'registro' => Profesor::with(['persona', 'usuario'])
                    ->where('id_persona', $usuario->id_persona)
                    ->first(),
            ],
            Rol::SECRETARIA => [
                'tipo' => 'secretaria',
                'titulo' => 'Personal administrativo',
                'registro' => $usuario->persona,
            ],
            Rol::ALUMNO => [
                'tipo' => 'alumno',
                'titulo' => 'Estudiante',
                'registro' => $usuario->persona,
            ],
            Rol::APODERADO => [
                'tipo' => 'apoderado',
                'titulo' => 'Tutor',
                'registro' => $usuario->persona,
            ],
            default => [
                'tipo' => 'usuario',
                'titulo' => $rol?->label() ?? 'Usuario',
                'registro' => $usuario->persona,
            ],
        };
    }

    // CU08: Define validaciones sin permitir rol, CI ni fecha de nacimiento.
    private function reglasPerfil($usuario, array $perfil): array
    {
        $reglas = [];

        if ($this->puedeEditarUsername($usuario, $perfil)) {
            $reglas['username'] = [
                'required',
                'string',
                'max:100',
                Rule::unique('usuario', 'username')->ignore($usuario->id_usuario, 'id_usuario'),
            ];
        }

        return $reglas + match ($perfil['tipo']) {
            'profesor' => [
                'direccion' => ['nullable', 'string', 'max:200'],
                'telefono' => ['nullable', 'string', 'max:15'],
                'correo' => ['nullable', 'email', 'max:100', Rule::unique('usuario', 'email')->ignore($usuario->id_usuario, 'id_usuario')],
            ],
            'secretaria' => [
                'direccion' => ['nullable', 'string', 'max:200'],
                'telefono' => ['nullable', 'string', 'max:15'],
            ],
            'apoderado' => [
                'telefono' => ['nullable', 'string', 'max:15'],
            ],
            default => [],
        };
    }

    // CU08: Evita romper perfiles que dependen de usernames tecnicos.
    private function puedeEditarUsername($usuario, array $perfil): bool
    {
        $persona = $this->personaDelPerfil($usuario, $perfil);

        return ! $persona || (int) $persona->id_persona === (int) $usuario->id_persona;
    }

    // CU08: Filtra solo campos personales permitidos por el caso de uso.
    private function datosPersonaPermitidos(array $data, string $tipo): array
    {
        $campos = match ($tipo) {
            'profesor' => ['direccion', 'telefono'],
            'secretaria' => ['direccion', 'telefono'],
            'apoderado' => ['telefono'],
            default => [],
        };

        return collect($data)->only($campos)->all();
    }

    private function personaDelPerfil($usuario, array $perfil): ?Persona
    {
        if ($perfil['registro'] instanceof Profesor) {
            return $perfil['registro']->persona;
        }

        if ($perfil['registro'] instanceof Persona) {
            return $perfil['registro'];
        }

        return $usuario->persona;
    }
}
