<?php

namespace App\Models;

use App\Enums\NivelAcademico;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use App\Traits\CalculaMetricasAsistencia;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class InscripcionSeccion extends Model
{
    use CalculaMetricasAsistencia;
    use SoftDeletes;

    protected $table = 'inscripciones_secciones';
    protected $primaryKey = 'id_inscripcion_seccion';

    protected $fillable = [
        'id_personas',
        'id_seccion',
        'fecha_inscripcion',
        'estatus_inscripcion'
    ];

    protected $casts = [
        'fecha_inscripcion' => 'date',
    ];

    /**
     * ==========================================================
     * HOOK DE ARQUITECTURA - BLINDAJE DE NEGOCIO MULTI-PNF
     * ==========================================================
     */
    protected static function booted()
    {
        static::creating(function ($inscripcion) {
            static::validarIntegridadAcademica($inscripcion);
            static::validarInscripcionActivaUnica($inscripcion);
        });

        static::updating(function ($inscripcion) {
            if ($inscripcion->isDirty('id_seccion') || $inscripcion->isDirty('id_personas') || $inscripcion->isDirty('estatus_inscripcion')) {
                static::validarIntegridadAcademica($inscripcion);
                static::validarInscripcionActivaUnica($inscripcion);
            }
        });
    }

    /**
     * REGLA 1: Valida que al menos un PNF del estudiante figure entre los permitidos por la sección
     */
    protected static function validarIntegridadAcademica($inscripcion)
    {
        $pnfsEstudiante = TitulacionPersona::where('id_personas', $inscripcion->id_personas)
            ->pluck('id_pnf')
            ->filter()
            ->unique();

        $seccion = Seccion::with('pnfs')->find($inscripcion->id_seccion);

        if ($pnfsEstudiante->isEmpty()) {
            throw ValidationException::withMessages([
                'seguridad_nucleo' => 'Violación de Dominio: Imposible registrar la inscripción. El estudiante no posee un Expediente Académico (PNF) definido.'
            ]);
        }

        if ($seccion && $seccion->pnfs->pluck('id_pnf')->intersect($pnfsEstudiante)->isEmpty()) {
            throw ValidationException::withMessages([
                'seguridad_nucleo' => sprintf(
                    'Violación de Dominio: Inconsistencia grave. La sección asignada no admite los PNF [%s] del estudiante.',
                    $pnfsEstudiante->implode(', ')
                )
            ]);
        }
    }

    /**
     * REGLA 2: Bloquea si la persona intenta tener 2 o más inscripciones "Activas"
     */
    protected static function validarInscripcionActivaUnica($inscripcion)
    {
        if ($inscripcion->estatus_inscripcion === 'Activo') {
            $existeOtraActiva = static::where('id_personas', $inscripcion->id_personas)
                ->where('estatus_inscripcion', 'Activo')
                ->whereNull('deleted_at')
                ->when($inscripcion->id_inscripcion_seccion, function ($query, $id) {
                    $query->where('id_inscripcion_seccion', '!=', $id);
                })
                ->exists();

            if ($existeOtraActiva) {
                throw ValidationException::withMessages([
                    'id_personas' => 'Bloqueo a nivel de Modelo: El estudiante ya se encuentra activo en otra sección. Violación de restricción única de matrícula.'
                ]);
            }
        }
    }

    /**
     * ==========================================================
     * LOCAL SCOPES DE SEGMENTACIÓN ACADÉMICA
     * ==========================================================
     */

    /**
     * Filtra las inscripciones visibles y operables según el alcance del docente:
     * - Si $profesor es null (Directivo): ve toda la sección.
     * - Si $profesor es TSU, Ingeniería o Mixto: filtra por titulos_pnf.nivel_tramo
     *   restringido estrictamente a los PNF permitidos para ese docente ($idsPnfPermitidos).
     */
    public function scopeParaProfesor(Builder $query, ?Profesor $profesor, array $idsPnfPermitidos = []): Builder
    {
        // Si es directivo (sin perfil de profesor operativo)
        if (!$profesor) {
            return $query;
        }

        $nivel = $profesor->nivel_asignado instanceof NivelAcademico
            ? $profesor->nivel_asignado
            : ($profesor->nivel_asignado ? NivelAcademico::tryFrom($profesor->nivel_asignado) : null);

        // Si el profesor aún no tiene nivel configurado, bloquear acceso preventivo
        if (!$nivel) {
            return $query->whereRaw('1 = 0');
        }

        // Si no tiene ningún PNF permitido en la sección, bloquear por seguridad
        if (empty($idsPnfPermitidos)) {
            return $query->whereRaw('1 = 0');
        }

        $tramosPermitidos = $nivel->tramosPermitidos();

        // Evaluamos contra todos los expedientes activos del estudiante dentro de los PNF permitidos
        return $query->whereHas('persona.titulacionPersonas', function (Builder $qTitulacion) use ($idsPnfPermitidos, $tramosPermitidos) {
            $qTitulacion->whereIn('titulacion_personas.id_pnf', $idsPnfPermitidos)
                ->whereHas('tituloPnf', function (Builder $qTituloPnf) use ($tramosPermitidos) {
                    $qTituloPnf->whereIn('titulos_pnf.nivel_tramo', $tramosPermitidos);
                });
        });
    }

    /**
     * ==========================================================
     * RELACIONES
     * ==========================================================
     */
    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'id_personas', 'id_personas');
    }

    public function seccion(): BelongsTo
    {
        return $this->belongsTo(Seccion::class, 'id_seccion', 'id_seccion');
    }

    public function asistencias(): HasMany
    {
        return $this->hasMany(Asistencia::class, 'id_inscripcion_seccion', 'id_inscripcion_seccion');
    }
}