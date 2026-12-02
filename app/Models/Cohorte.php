<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cohorte extends Model
{
    protected $table = 'cohortes';
    protected $primaryKey = 'id_cohortes';

    protected $fillable = [
        'id_periodo_inicio',
        'numero_cohorte',
        'descripcion_cohorte',
    ];

    /**
     * Período académico en el que inició esta cohorte (opcional).
     */
    public function periodoInicio(): BelongsTo
    {
        return $this->belongsTo(PeriodoAcademico::class, 'id_periodo_inicio', 'id_periodo');
    }

    /**
     * Estudiantes que pertenecen históricamente a esta cohorte.
     */
    public function personas(): HasMany
    {
        return $this->hasMany(Persona::class, 'id_cohortes', 'id_cohortes');
    }
}