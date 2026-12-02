<?php

namespace App\DataTables;

use App\Models\Sesion;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Carbon\Carbon;

class SesionesSeccionDataTable extends BaseDataTable
{
    protected $id_sesion;

    public function withIdSeccion($idSeccion)
    {
        $this->id_sesion = $idSeccion;
        return $this;
    }

    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addIndexColumn()
            ->editColumn('fecha_sesion', function ($sesion) {
                $carbonDate = Carbon::parse($sesion->fecha_sesion)->locale('es');
                $diaSemana = ucfirst($carbonDate->dayName);
                $diaMes = $carbonDate->format('d');
                $mes = $carbonDate->monthName;
                $anio = $carbonDate->format('Y');

                return e("{$diaSemana}, {$diaMes} de {$mes} del año {$anio}");
            })
            ->addColumn('estado_asistencia', function ($sesion) {
                if ($sesion->asistencias_count > 0) {
                    return $this->renderStatusBadge('Registrada', 'success', 'bi-check-circle-fill');
                }

                return $this->renderStatusBadge('Pendiente', 'warning');
            })
            ->filterColumn('fecha_sesion', function ($query, $keyword) {
                $query->where('sesiones.fecha_sesion', 'like', "%{$keyword}%");
            })
            ->filterColumn('estado_asistencia', function ($query, $keyword) {
                $keywordLower = strtolower($keyword);
                if (str_contains('pendiente', $keywordLower)) {
                    $query->having('asistencias_count', '=', 0);
                } elseif (str_contains('registrada', $keywordLower)) {
                    $query->having('asistencias_count', '>', 0);
                }
            })
            ->orderColumn('fecha_sesion', function ($query, $order) {
                $query->orderBy('sesiones.fecha_sesion', $order);
            })
            ->addColumn('action', function ($sesion) {
                if (!$sesion->seccion->estaActiva()) {
                    return $this->renderStatusBadge('Bloqueado (Inactiva)', 'secondary', 'bi-lock-fill');
                }

                return view('secciones.partials.actions_sesiones', compact('sesion'))->render();
            })
            ->rawColumns(['estado_asistencia', 'action'])
            ->setRowId('id_sesiones');
    }

    public function query(Sesion $model): QueryBuilder
    {
        $seccionId = $this->id_sesion;
        if (!$seccionId && request()->route('seccion')) {
            $seccion = request()->route('seccion');
            $seccionId = is_object($seccion) ? ($seccion->id_seccion ?? null) : $seccion;
        }

        return $model->newQuery()
            ->select('sesiones.*')
            ->with(['seccion'])
            ->withCount('asistencias')
            ->where('sesiones.id_seccion', $seccionId);
    }

    protected function getTableId(): string
    {
        return 'sesiones-seccion-table';
    }

    public function html(): HtmlBuilder
    {
        $seccionId = $this->id_sesion;
        if (!$seccionId && request()->route('seccion')) {
            $seccion = request()->route('seccion');
            $seccionId = is_object($seccion) ? ($seccion->id_seccion ?? null) : $seccion;
        }

        return $this->sharedHtmlBuilder()
            ->addTableClass('table table-striped table-hover align-middle w-100 border')
            ->ajax([
                'url' => route('secciones.show', ['seccion' => $seccionId, 'table' => 'sesiones-seccion-table']),
                'data' => 'function(d) { d.table = "sesiones-seccion-table"; }'
            ])
            ->orderBy(1, 'desc');
    }

    protected function getColumns(): array
    {
        return [
            Column::make('DT_RowIndex')->title('#')->searchable(false)->orderable(false)->width(40)->addClass('text-center align-middle'),
            Column::make('fecha_sesion')->name('sesiones.fecha_sesion')->title('Fecha')->searchable(true)->orderable(true)->addClass('align-middle'),
            Column::make('estado_asistencia')->name('estado_asistencia')->title('Estado')->searchable(true)->orderable(false)->addClass('text-center align-middle'),
            Column::computed('action')->title('Acciones')->exportable(false)->printable(false)->width(120)->addClass('text-center align-middle'),
        ];
    }
}