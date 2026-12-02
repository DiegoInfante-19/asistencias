<?php

namespace App\Http\Controllers;

use App\Models\PeriodoAcademico;
use App\Models\Pnf;
use App\Models\Profesor;
use App\DataTables\PeriodosAcademicosDataTable;
use App\DataTables\CohortesDataTable;
use App\DataTables\SeccionDataTable;
use Illuminate\Http\Request;

class EstructuraAcademicaController extends Controller
{
    /**
     * NIVEL 1: Muestra la vista principal con Períodos Académicos y Cohortes en pestañas independientes.
     */
    public function index(
        Request $request,
        PeriodosAcademicosDataTable $periodosDataTable,
        CohortesDataTable $cohortesDataTable
    ) {
        if ($request->ajax() || $request->wantsJson()) {
            if ($request->get('table') === 'cohortes-table') {
                return $cohortesDataTable->ajax();
            }

            return $periodosDataTable->ajax();
        }

        $periodos = PeriodoAcademico::with('cohortesIniciadas')
            ->withCount('secciones')
            ->orderByDesc('fecha_inicio')
            ->get();

        return view('estructura_academica.index', [
            'periodosDataTable' => $periodosDataTable->html(),
            'cohortesDataTable' => $cohortesDataTable->html(),
            'periodos'          => $periodos,
        ]);
    }

    /**
     * NIVEL 2: Muestra las secciones correspondientes a un período específico.
     */
    public function seccionesPorPeriodo(PeriodoAcademico $periodo, SeccionDataTable $dataTable)
    {
        if (request()->ajax() || request()->wantsJson()) {
            return $dataTable->with('id_periodo', $periodo->id_periodo)->ajax();
        }

        $periodo->load('cohortesIniciadas');

        $pnfs = Pnf::all();
        $profesores = Profesor::with('user')->get();

        return $dataTable->with('id_periodo', $periodo->id_periodo)
                         ->render('estructura_academica.secciones_periodo', compact('periodo', 'pnfs', 'profesores'));
    }
}