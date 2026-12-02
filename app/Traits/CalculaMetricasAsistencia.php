<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

trait CalculaMetricasAsistencia
{
    public function getTotalClasesEvaluadasAttribute(): int
    {
        if (array_key_exists('total_evaluadas', $this->attributes)) {
            return (int) $this->attributes['total_evaluadas'];
        }

        if (isset($this->attributes['total_presentes']) && isset($this->attributes['total_ausentes'])) {
            return (int) $this->attributes['total_presentes'] + (int) $this->attributes['total_ausentes'];
        }

        if ($this->relationLoaded('asistencias')) {
            return $this->asistencias->filter(function ($a) {
                $estado = $a->estado_asistencia instanceof \BackedEnum
                    ? strtolower($a->estado_asistencia->value)
                    : strtolower((string) $a->estado_asistencia);

                return in_array($estado, ['presente', 'ausente', 'tarde', 'justificada'], true);
            })->count();
        }

        return (int) DB::table('asistencias')
            ->join('sesiones', 'sesiones.id_sesiones', '=', 'asistencias.id_sesiones')
            ->where('asistencias.id_inscripcion_seccion', $this->id_inscripcion_seccion)
            ->whereIn(DB::raw('LOWER(asistencias.estado_asistencia)'), ['presente', 'ausente', 'tarde', 'justificada'])
            ->whereNull('asistencias.deleted_at')
            ->whereNull('sesiones.deleted_at')
            ->count();
    }

    public function getTotalInasistenciasAttribute(): int
    {
        if (array_key_exists('total_ausentes', $this->attributes)) {
            return (int) $this->attributes['total_ausentes'];
        }

        if ($this->relationLoaded('asistencias')) {
            return $this->asistencias->filter(function ($a) {
                $estado = $a->estado_asistencia instanceof \BackedEnum
                    ? strtolower($a->estado_asistencia->value)
                    : strtolower((string) $a->estado_asistencia);

                return $estado === 'ausente';
            })->count();
        }

        return (int) DB::table('asistencias')
            ->join('sesiones', 'sesiones.id_sesiones', '=', 'asistencias.id_sesiones')
            ->where('asistencias.id_inscripcion_seccion', $this->id_inscripcion_seccion)
            ->whereRaw('LOWER(asistencias.estado_asistencia) = ?', ['ausente'])
            ->whereNull('asistencias.deleted_at')
            ->whereNull('sesiones.deleted_at')
            ->count();
    }

    public function getTotalSesionesValidasAttribute(): int
    {
        $evaluadas = $this->total_clases_evaluadas;

        if (array_key_exists('total_sesiones_seccion', $this->attributes)) {
            $sesionesSeccion = (int) $this->attributes['total_sesiones_seccion'];
            $ignoradas = (int) ($this->attributes['total_ignoradas'] ?? 0);

            return max($sesionesSeccion - $ignoradas, $evaluadas);
        }

        $sesionesSeccion = ($this->relationLoaded('seccion') && $this->seccion && $this->seccion->relationLoaded('sesiones'))
            ? $this->seccion->sesiones->count()
            : (int) DB::table('sesiones')
                ->where('id_seccion', $this->id_seccion)
                ->whereNull('deleted_at')
                ->count();

        if ($this->relationLoaded('asistencias')) {
            $ignoradas = $this->asistencias->filter(function ($a) {
                $estado = $a->estado_asistencia instanceof \BackedEnum
                    ? strtolower($a->estado_asistencia->value)
                    : strtolower((string) $a->estado_asistencia);

                return $estado === 'ignorar';
            })->count();
        } else {
            $ignoradas = (int) DB::table('asistencias')
                ->join('sesiones', 'sesiones.id_sesiones', '=', 'asistencias.id_sesiones')
                ->where('asistencias.id_inscripcion_seccion', $this->id_inscripcion_seccion)
                ->whereRaw('LOWER(asistencias.estado_asistencia) = ?', ['ignorar'])
                ->whereNull('asistencias.deleted_at')
                ->whereNull('sesiones.deleted_at')
                ->count();
        }

        return max($sesionesSeccion - $ignoradas, $evaluadas);
    }

    public function getMetricasSemaforoAttribute(): array
    {
        $evaluadas = $this->total_clases_evaluadas;
        $faltas = $this->total_inasistencias;
        $totalSesiones = $this->total_sesiones_validas;

        if ($evaluadas === 0 || $totalSesiones === 0) {
            return [
                'texto'          => 'SIN REGISTROS',
                'clase_css'      => 'bg-secondary',
                'porcentaje'     => 0,
                'faltas'         => 0,
                'evaluadas'      => 0,
                'total_sesiones' => $totalSesiones,
                'sin_datos'      => true,
            ];
        }

        if ($faltas === 0) {
            return [
                'texto'          => 'SIN FALTAS',
                'clase_css'      => 'bg-success',
                'porcentaje'     => 0,
                'faltas'         => 0,
                'evaluadas'      => $evaluadas,
                'total_sesiones' => $totalSesiones,
                'sin_datos'      => false,
            ];
        }

        $porcentaje = min(100, max(0, round(($faltas / $totalSesiones) * 100, 1)));

        if ($totalSesiones < 2) {
            return [
                'texto'          => 'EN RIESGO',
                'clase_css'      => 'bg-warning',
                'porcentaje'     => $porcentaje,
                'faltas'         => $faltas,
                'evaluadas'      => $evaluadas,
                'total_sesiones' => $totalSesiones,
                'sin_datos'      => false,
            ];
        }

        if ($porcentaje >= 25) {
            $texto = 'REPROBADO';
            $clase = 'bg-danger';
        } elseif ($porcentaje >= 15) {
            $texto = 'EN RIESGO';
            $clase = 'bg-warning';
        } else {
            $texto = 'AL DÍA';
            $clase = 'bg-success';
        }

        return [
            'texto'          => $texto,
            'clase_css'      => $clase,
            'porcentaje'     => $porcentaje,
            'faltas'         => $faltas,
            'evaluadas'      => $evaluadas,
            'total_sesiones' => $totalSesiones,
            'sin_datos'      => false,
        ];
    }
}