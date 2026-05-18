<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Tutor extends Model
{
    protected $table = 'tutor';
    protected $primaryKey = 'id_tutor';
    public $timestamps = false;

    protected $appends = [
        'id_apoderado',
        'ci',
        'nombres',
        'ap_paterno',
        'ap_materno',
        'genero',
        'fecha_nac',
        'telefono',
    ];

    protected $fillable = [
        'id_persona',
    ];

    public function persona()
    {
        return $this->belongsTo(Persona::class, 'id_persona', 'id_persona');
    }

    public function usuario()
    {
        return $this->hasOne(User::class, 'id_persona', 'id_persona');
    }

    public function usuarioConsulta(): ?User
    {
        return $this->usuario;
    }

    public function getIdApoderadoAttribute(): int
    {
        return $this->id_tutor;
    }

    public function getCiAttribute(): ?string
    {
        return $this->persona?->ci;
    }

    public function getNombresAttribute(): ?string
    {
        return $this->persona?->nombres;
    }

    public function getApPaternoAttribute(): ?string
    {
        return $this->persona?->ap_paterno;
    }

    public function getApMaternoAttribute(): ?string
    {
        return $this->persona?->ap_materno;
    }

    public function getGeneroAttribute(): ?string
    {
        return $this->persona?->genero;
    }

    public function getFechaNacAttribute()
    {
        return $this->persona?->fecha_nac;
    }

    public function getTelefonoAttribute(): ?string
    {
        return $this->persona?->telefono;
    }

    public function getAlumnosAttribute()
    {
        $ultimasMatriculas = DB::table('matricula')
            ->selectRaw('id_estudiante, MAX(id_matricula) as id_matricula')
            ->groupBy('id_estudiante');

        return Estudiante::query()
            ->with('persona')
            ->join('matricula as m', 'm.id_estudiante', '=', 'estudiante.id_estudiante')
            ->joinSub($ultimasMatriculas, 'um', function ($join) {
                $join->on('um.id_matricula', '=', 'm.id_matricula');
            })
            ->when($this->usaParentescoTutor(), function ($query) {
                $query->leftJoin('parentesco_tutor as pt', 'pt.id_parentesco_tutor', '=', 'm.id_parentesco_tutor');
            })
            ->where('m.id_tutor', $this->id_tutor)
            ->select(array_merge([
                'estudiante.*',
                'm.id_tutor',
                'm.estado as estado_matricula',
            ], $this->selectParentescoTutor()))
            ->get();
    }

    private function usaParentescoTutor(): bool
    {
        return Schema::hasTable('parentesco_tutor')
            && Schema::hasColumn('matricula', 'id_parentesco_tutor');
    }

    private function selectParentescoTutor(): array
    {
        if (! $this->usaParentescoTutor()) {
            return [];
        }

        $columnaNombre = $this->columnaNombreParentesco();

        return [
            'm.id_parentesco_tutor',
            DB::raw('pt.' . $columnaNombre . ' as parentesco_tutor'),
        ];
    }

    private function columnaNombreParentesco(): string
    {
        foreach (['descripcion', 'nombre', 'tipo'] as $columna) {
            if (Schema::hasColumn('parentesco_tutor', $columna)) {
                return $columna;
            }
        }

        return 'id_parentesco_tutor';
    }
}
