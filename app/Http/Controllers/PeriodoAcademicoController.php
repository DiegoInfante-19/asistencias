<?php

namespace App\Http\Controllers;

use App\Models\PeriodoAcademico;
use App\Models\Cohorte;
use App\Http\Requests\StorePeriodoAcademicoRequest;
use App\Http\Requests\UpdatePeriodoAcademicoRequest;
use Illuminate\Support\Facades\DB;

class PeriodoAcademicoController extends Controller
{
    public function index()
    {
        return redirect()->route('estructura.index');
    }

    public function store(StorePeriodoAcademicoRequest $request)
    {
        try {
            $periodo = DB::transaction(function () use ($request) {
                $periodo = PeriodoAcademico::create([
                    'nombre_periodo'  => $request->nombre_periodo,
                    'fecha_inicio'    => $request->fecha_inicio,
                    'fecha_fin'       => $request->fecha_fin,
                    'estatus_periodo' => $request->estatus_periodo,
                ]);

                // Si el coordinador marcó aperturar también una nueva cohorte en este período
                if ($request->boolean('crear_cohorte') && $request->filled('numero_cohorte')) {
                    Cohorte::create([
                        'id_periodo_inicio'   => $periodo->id_periodo,
                        'numero_cohorte'      => $request->numero_cohorte,
                        'descripcion_cohorte' => $request->descripcion_cohorte,
                        'estatus_cohorte'     => $request->input('estatus_cohorte', 'Activo'),
                    ]);
                }

                return $periodo;
            });

            $mensaje = $request->boolean('crear_cohorte')
                ? 'Período académico y nueva cohorte aperturados exitosamente.'
                : 'Período académico aperturado exitosamente (sin cohorte nueva).';

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $mensaje,
                    'data'    => $periodo
                ]);
            }

            return redirect()->route('estructura.index')->with('success', $mensaje);
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al aperturar el período académico: ' . $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->withInput()
                ->with('error', 'Error al aperturar el período académico: ' . $e->getMessage());
        }
    }

    public function update(UpdatePeriodoAcademicoRequest $request, PeriodoAcademico $periodo)
    {
        try {
            $periodo->update($request->validated());

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Período académico actualizado correctamente.'
                ]);
            }

            return redirect()->route('estructura.index')
                             ->with('success', 'Período académico actualizado correctamente.');
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al actualizar el período: ' . $e->getMessage()
                ], 422);
            }

            return redirect()->back()->withInput()
                ->with('error', 'Error al actualizar el período: ' . $e->getMessage());
        }
    }

    public function destroy(PeriodoAcademico $periodo)
    {
        try {
            if ($periodo->secciones()->exists()) {
                return redirect()->route('estructura.index')
                    ->with('error', 'No se puede eliminar el período académico porque tiene secciones vinculadas.');
            }

            $periodo->delete();
            return redirect()->route('estructura.index')
                ->with('success', 'Período académico eliminado correctamente.');
        } catch (\Exception $e) {
            return redirect()->route('estructura.index')
                ->with('error', 'No se puede eliminar el período porque tiene registros vinculados.');
        }
    }
}