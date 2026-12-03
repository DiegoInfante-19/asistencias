<?php

namespace App\Services;

use App\Models\PeriodoReceso;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class RecesoService
{
    /**
     * Proyecta un periodo de receso al año indicado.
     * Retorna un arreglo con las nuevas fechas, o null si no se debe proyectar.
     */
    public function calcularProyeccion(PeriodoReceso $receso, int $anioDestino): ?array
    {
        // 1. Si es Único (Valor '3'), muere en su año original, no se proyecta.
        if ((string) $receso->tipo_receso === '3') {
            return null;
        }

        $fechaInicioOrig = Carbon::parse($receso->fecha_inicio_periodo_receso)->startOfDay();
        $fechaFinOrig = Carbon::parse($receso->fecha_fin_periodo_receso)->startOfDay();

        // 2. Si es Fijo (Valor '1' ej: Navidad), reemplazamos el año conservando cruces de diciembre a enero.
        if ((string) $receso->tipo_receso === '1') {
            $diferenciaAnios = max(0, $fechaFinOrig->year - $fechaInicioOrig->year);

            return [
                'inicio' => $fechaInicioOrig->copy()->year($anioDestino),
                'fin'    => $fechaFinOrig->copy()->year($anioDestino + $diferenciaAnios),
            ];
        }

        // 3. Si es Móvil (Valor '2' ej: Semana Santa / Carnaval), usamos distancia relativa al Domingo de Pascua.
        if ((string) $receso->tipo_receso === '2') {
            $anioOrigen = $fechaInicioOrig->year;

            $pascuaOrigen = $this->obtenerPascua($anioOrigen);
            $pascuaDestino = $this->obtenerPascua($anioDestino);

            $distanciaInicio = (int) $pascuaOrigen->diffInDays($fechaInicioOrig, false);
            $distanciaFin    = (int) $pascuaOrigen->diffInDays($fechaFinOrig, false);

            return [
                'inicio' => $pascuaDestino->copy()->addDays($distanciaInicio),
                'fin'    => $pascuaDestino->copy()->addDays($distanciaFin),
            ];
        }

        return null;
    }

    /**
     * Devuelve todos los intervalos de receso (incluyendo proyecciones anuales)
     * que intersectan el rango de fechas indicado.
     */
    public function obtenerIntervalosEnRango(Carbon|string $inicioRango, Carbon|string $finRango, ?Collection $recesos = null): array
    {
        $inicio = Carbon::parse($inicioRango)->startOfDay();
        $fin = Carbon::parse($finRango)->endOfDay();

        if ($inicio->gt($fin)) {
            return [];
        }

        $recesos = $recesos ?? PeriodoReceso::where('suspension_actividades', 1)->get();
        $intervalos = [];

        foreach ($recesos as $receso) {
            $tipo = (string) ($receso->tipo_receso ?? '3');

            if (!in_array($tipo, ['1', '2'], true)) {
                $iniOrig = Carbon::parse($receso->fecha_inicio_periodo_receso)->startOfDay();
                $finOrig = Carbon::parse($receso->fecha_fin_periodo_receso)->endOfDay();

                if ($iniOrig->lte($fin) && $finOrig->gte($inicio)) {
                    $intervalos[] = [
                        'id_periodo_receso' => $receso->id_periodo_receso,
                        'nombre'            => $receso->nombre_periodo_receso,
                        'tipo_receso'       => $tipo,
                        'inicio'            => $iniOrig->toDateString(),
                        'fin'               => $finOrig->toDateString(),
                    ];
                }
                continue;
            }

            // Evaluamos desde (año inicio - 1) hasta (año fin) para cubrir recesos interanuales
            for ($anio = $inicio->year - 1; $anio <= $fin->year; $anio++) {
                $proyeccion = $this->calcularProyeccion($receso, $anio);
                if (!$proyeccion) {
                    continue;
                }

                $iniProy = $proyeccion['inicio']->copy()->startOfDay();
                $finProy = $proyeccion['fin']->copy()->endOfDay();

                if ($iniProy->lte($fin) && $finProy->gte($inicio)) {
                    $intervalos[] = [
                        'id_periodo_receso' => $receso->id_periodo_receso,
                        'nombre'            => $receso->nombre_periodo_receso,
                        'tipo_receso'       => $tipo,
                        'inicio'            => $iniProy->toDateString(),
                        'fin'               => $finProy->toDateString(),
                    ];
                }
            }
        }

        return $intervalos;
    }

    /**
     * Verifica si una fecha específica cae dentro de un receso activo o proyectado.
     */
    public function buscarRecesoEnFecha(Carbon|string $fecha, ?Collection $recesos = null): ?array
    {
        $fechaCarbon = Carbon::parse($fecha)->startOfDay();
        $fechaStr = $fechaCarbon->toDateString();

        $intervalos = $this->obtenerIntervalosEnRango($fechaCarbon, $fechaCarbon, $recesos);

        foreach ($intervalos as $intervalo) {
            if ($fechaStr >= $intervalo['inicio'] && $fechaStr <= $intervalo['fin']) {
                return $intervalo;
            }
        }

        return null;
    }

    /**
     * Calcula la fecha exacta del Domingo de Pascua en PHP puro (algoritmo gregoriano),
     * sin depender de la extensión ext-calendar del servidor.
     */
    private function obtenerPascua(int $anio): Carbon
    {
        $a = $anio % 19;
        $b = intdiv($anio, 100);
        $c = $anio % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);

        $mes = intdiv($h + $l - 7 * $m + 114, 31);
        $dia = (($h + $l - 7 * $m + 114) % 31) + 1;

        return Carbon::create($anio, $mes, $dia, 0, 0, 0)->startOfDay();
    }
}