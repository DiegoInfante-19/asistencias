<?php

namespace App\DataTables;

use App\Models\Cohorte;
use App\Models\PeriodoAcademico;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;

class PeriodosAcademicosDataTable extends BaseDataTable
{
    public function dataTable($query): EloquentDataTable
    {
        $todasLasCohortes = Cohorte::with('periodoInicio')
            ->orderBy('id_cohortes')
            ->get();

        return EloquentDataTable::create($query)
            ->addIndexColumn()
            ->editColumn('nombre_periodo', function ($periodo) {
                return '<span class="fw-bold text-dark">' . e($periodo->nombre_periodo) . '</span>';
            })
            ->addColumn('lapso_lectivo', function ($periodo) {
                $inicio = $periodo->fecha_inicio ? $periodo->fecha_inicio->format('d/m/Y') : 'N/D';
                $fin = $periodo->fecha_fin ? $periodo->fecha_fin->format('d/m/Y') : 'N/D';
                return '<span class="small text-secondary">' . $inicio . ' &rarr; ' . $fin . '</span>';
            })
            ->addColumn('cohortes_iniciadas', function ($periodo) use ($todasLasCohortes) {
                if ($periodo->cohortesIniciadas->isNotEmpty()) {
                    return $periodo->cohortesIniciadas->map(function ($cohorte) {
                        return '<span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle fw-semibold px-2 py-1 me-1">'
                            . '<i class="bi bi-mortarboard-fill me-1"></i>Inicia: ' . e($cohorte->numero_cohorte)
                            . '</span>';
                    })->implode('');
                }

                // Si en este período aún no se ha creado una cohorte nueva,
                // mostrar la última cohorte creada hasta antes de este período.
                $ultimaCohorteVigente = $todasLasCohortes
                    ->filter(function ($cohorte) use ($periodo) {
                        if (!$cohorte->periodoInicio || !$periodo->fecha_inicio || !$cohorte->periodoInicio->fecha_inicio) {
                            return true;
                        }
                        return $cohorte->periodoInicio->fecha_inicio->lte($periodo->fecha_inicio);
                    })
                    ->last() ?? $todasLasCohortes->last();

                if ($ultimaCohorteVigente) {
                    return '<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle fw-semibold px-2 py-1">'
                        . '<i class="bi bi-arrow-repeat me-1"></i>Continúa: ' . e($ultimaCohorteVigente->numero_cohorte)
                        . '</span>';
                }

                return '<span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle fw-semibold px-2 py-1">'
                    . 'Sin cohorte registrada'
                    . '</span>';
            })
            ->editColumn('estatus_periodo', function ($periodo) {
                $esActivo = strtolower(trim((string) $periodo->estatus_periodo)) === 'activo';
                $color = $esActivo ? 'success' : 'secondary';
                return $this->renderStatusBadge($periodo->estatus_periodo, $color);
            })
            ->addColumn('action', function ($periodo) {
                return view('estructura_academica.partials.actions_periodos', compact('periodo'))->render();
            })
            ->filterColumn('lapso_lectivo', function ($query, $keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->whereRaw("DATE_FORMAT(fecha_inicio, '%d/%m/%Y') like ?", ["%{$keyword}%"])
                      ->orWhereRaw("DATE_FORMAT(fecha_fin, '%d/%m/%Y') like ?", ["%{$keyword}%"]);
                });
            })
            ->filterColumn('cohortes_iniciadas', function ($query, $keyword) {
                $query->whereHas('cohortesIniciadas', function ($q) use ($keyword) {
                    $q->where('numero_cohorte', 'like', "%{$keyword}%");
                });
            })
            ->rawColumns(['nombre_periodo', 'lapso_lectivo', 'cohortes_iniciadas', 'estatus_periodo', 'action'])
            ->setRowId('id_periodo');
    }

    public function query(PeriodoAcademico $model): EloquentBuilder
    {
        return $model->newQuery()
            ->with(['cohortesIniciadas'])
            ->withCount('secciones')
            ->select([
                'id_periodo',
                'nombre_periodo',
                'fecha_inicio',
                'fecha_fin',
                'estatus_periodo',
            ])
            ->orderByDesc('fecha_inicio');
    }

    protected function getTableId(): string
    {
        return 'periodos-table';
    }

    public function html(): HtmlBuilder
    {
        return $this->sharedHtmlBuilder()
            ->ajax([
                'url' => route('estructura.index', ['table' => 'periodos-table']),
            ])
            ->orderBy(1, 'desc');
    }

    protected function getColumns(): array
    {
        return [
            Column::make('DT_RowIndex')->title('#')->searchable(false)->orderable(false)->width(45)->addClass('text-center align-middle'),
            Column::make('nombre_periodo')->title('Período Académico')->addClass('text-center align-middle')->searchable(true)->width('18%'),
            Column::make('lapso_lectivo')->title('Lapso Lectivo')->addClass('text-center align-middle')->searchable(true)->orderable(false)->width('22%'),
            Column::make('cohortes_iniciadas')->title('Cohorte del Período')->addClass('text-center align-middle')->searchable(true)->orderable(false)->width('26%'),
            Column::make('estatus_periodo')->title('Estatus')->addClass('text-center align-middle')->searchable(true)->width('14%'),
            Column::computed('action')->title('Acciones')->exportable(false)->printable(false)->width('20%')->addClass('text-center align-middle'),
        ];
    }
}