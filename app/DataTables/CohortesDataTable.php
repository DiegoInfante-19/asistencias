<?php

namespace App\DataTables;

use App\Models\Cohorte;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;

class CohortesDataTable extends BaseDataTable
{
    public function dataTable($query): EloquentDataTable
    {
        return EloquentDataTable::create($query)
            ->addIndexColumn()
            ->addColumn('periodo', function ($cohorte) {
                $periodo = $cohorte->periodoInicio;
                if ($periodo) {
                    $rango = ($periodo->fecha_inicio && $periodo->fecha_fin)
                        ? ' <small class="text-muted">(' . $periodo->fecha_inicio->format('d/m/Y') . ' - ' . $periodo->fecha_fin->format('d/m/Y') . ')</small>'
                        : '';
                    return '<span class="fw-semibold text-dark">' . e($periodo->nombre_periodo) . '</span>' . $rango;
                }
                return '<span class="text-muted small fst-italic">Sin período asignado</span>';
            })
            ->editColumn('personas_count', function ($cohorte) {
                return '<span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle fw-semibold px-2 py-1">'
                    . '<i class="bi bi-people-fill me-1"></i>' . (int) $cohorte->personas_count . ' registrados'
                    . '</span>';
            })
            ->addColumn('action', function ($cohorte) {
                return view('estructura_academica.partials.actions_cohortes', compact('cohorte'))->render();
            })
            ->filterColumn('periodo', function ($query, $keyword) {
                $query->whereHas('periodoInicio', function ($q) use ($keyword) {
                    $q->where('nombre_periodo', 'like', "%{$keyword}%")
                      ->orWhereRaw('YEAR(fecha_inicio) like ?', ["%{$keyword}%"])
                      ->orWhereRaw('YEAR(fecha_fin) like ?', ["%{$keyword}%"]);
                });
            })
            ->rawColumns(['periodo', 'personas_count', 'action'])
            ->setRowId('id_cohortes');
    }

    public function query(Cohorte $model): EloquentBuilder
    {
        return $model->newQuery()
            ->with(['periodoInicio'])
            ->withCount('personas')
            ->select([
                'id_cohortes',
                'id_periodo_inicio',
                'numero_cohorte',
                'descripcion_cohorte',
            ]);
    }

    protected function getTableId(): string
    {
        return 'cohortes-table';
    }

    public function html(): HtmlBuilder
    {
        return $this->sharedHtmlBuilder()
            ->ajax([
                'url' => route('estructura.index', ['table' => 'cohortes-table']),
            ])
            ->orderBy(1, 'asc');
    }

    protected function getColumns(): array
    {
        return [
            Column::make('DT_RowIndex')->title('#')->searchable(false)->orderable(false)->width(40)->addClass('text-center align-middle'),
            Column::make('numero_cohorte')->title('Cohorte')->addClass('text-center fw-bold align-middle')->width('22%'),
            Column::make('periodo')->title('Período de Inicio')->addClass('text-center align-middle')->searchable(true)->width('28%'),
            Column::make('personas_count')->title('Participantes')->addClass('text-center align-middle')->searchable(false)->width('20%'),
            Column::computed('action')->title('Acciones')->exportable(false)->printable(false)->width('30%')->addClass('text-center align-middle'),
        ];
    }
}