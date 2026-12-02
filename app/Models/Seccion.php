<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Seccion extends Model
{
    protected $table = 'secciones';
    protected $primaryKey = 'id_seccion';

    public const ALCANCE_TODOS_PNF = 1;
    public const ALCANCE_SOLO_PNF_ASIGNADO = 2;

    protected $fillable = [
        'id_periodo', 
        'nombre_seccion', 
        'estatus_seccion'
    ];

    public function periodoAcademico(): BelongsTo
    {
        return $this->belongsTo(PeriodoAcademico::class, 'id_periodo', 'id_periodo');
    }

    public function pnfs(): BelongsToMany
    {
        return $this->belongsToMany(Pnf::class, 'pnf_seccion', 'id_seccion', 'id_pnf')
                    ->withTimestamps();
    }

    public function profesores(): BelongsToMany
    {
        return $this->belongsToMany(Profesor::class, 'profesor_seccion', 'id_seccion', 'id_profesor')
                    ->withPivot('alcance_pnf')
                    ->withTimestamps();
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(InscripcionSeccion::class, 'id_seccion', 'id_seccion');
    }

    public function sesiones(): HasMany
    {
        return $this->hasMany(Sesion::class, 'id_seccion', 'id_seccion')
                    ->orderBy('fecha_sesion', 'desc');
    }

    /**
     * =====================================================================
     * MÉTODOS DE AYUDA Y ESTANDARIZACIÓN DE ESTATUS
     * =====================================================================
     */

    /**
     * Resuelve los IDs de PNF que un profesor tiene permitido atender en esta sección.
     * - 1 (ALCANCE_TODOS_PNF): Todos los PNF vinculados a la sección.
     * - 2 (ALCANCE_SOLO_PNF_ASIGNADO): Únicamente el PNF asignado al profesor (si pertenece a la sección).
     */
    public function pnfIdsPermitidosParaProfesor(?Profesor $profesor): array
    {
        $todosPnfs = $this->pnfs->pluck('id_pnf')->map(fn($id) => (int) $id)->toArray();

        if (!$profesor || count($todosPnfs) <= 1) {
            return $todosPnfs;
        }

        $docenteEnSeccion = $this->profesores->firstWhere('id_profesor', $profesor->id_profesor);
        $alcance = (int) ($docenteEnSeccion?->pivot?->alcance_pnf ?? self::ALCANCE_TODOS_PNF);

        if ($alcance === self::ALCANCE_SOLO_PNF_ASIGNADO) {
            if (!$profesor->id_pnf) {
                return [];
            }
            return array_values(array_intersect($todosPnfs, [(int) $profesor->id_pnf]));
        }

        return $todosPnfs;
    }

    public function estaActiva(): bool
    {
        return in_array(strtolower($this->estatus_seccion), ['activo', 'activa'], true);
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->whereIn('estatus_seccion', ['Activo', 'Activa', 'activo', 'activa']);
    }

    public function scopeActivasParaAsignacion(Builder $query): Builder
    {
        return $query->whereIn('estatus_seccion', ['Activo', 'Activa', 'activo', 'activa'])
            ->whereHas('periodoAcademico', function ($q) {
                $q->whereIn('estatus_periodo', ['Activo', 'Activa', 'activo', 'activa']);
            });
    }

    public function scopePorPnf(Builder $query, $idPnf): Builder
    {
        return $query->whereHas('pnfs', function (Builder $q) use ($idPnf) {
            $q->where('pnfs.id_pnf', $idPnf);
        });
    }

    public function admitePnf(int $idPnf): bool
    {
        return $this->pnfs()->where('pnfs.id_pnf', $idPnf)->exists();
    }

    public function scopePorProfesor($query, $idProfesor)
    {
        return $query->whereHas('profesores', function ($q) use ($idProfesor) {
            $q->where('profesor_seccion.id_profesor', $idProfesor); 
        });
    }

    public function scopePorEmpresa($query, $idEmpresa)
    {
        return $query->whereHas('inscripciones.persona.empresaPersona', function ($q) use ($idEmpresa) {
            $q->where('id_empresa', $idEmpresa);
        });
    }

    public function scopePorTitulo($query, $idTitulo)
    {
        return $query->whereHas('inscripciones.persona.titulacionPersona', function ($q) use ($idTitulo) {
            $q->where('id_titulo', $idTitulo); 
        });
    }

    public function getNombreCompletoSelectAttribute(): string
    {
        $pnfsNombres = $this->pnfs->pluck('nombre_pnf')->implode(', ');
        $pnfTexto = $pnfsNombres ?: 'Sin PNF asignado';
        
        $cohorteNum = $this->periodoAcademico->cohorte->numero_cohorte ?? 'S/C';
        $periodoFechas = '';

        if ($this->periodoAcademico) {
            $inicio = $this->periodoAcademico->fecha_inicio ? $this->periodoAcademico->fecha_inicio->format('Y') : '';
            $periodoFechas = $inicio ? "({$inicio})" : '';
        }

        return "{$this->nombre_seccion} — [PNF: {$pnfTexto} | Cohorte: {$cohorteNum} {$periodoFechas}]";
    }
}