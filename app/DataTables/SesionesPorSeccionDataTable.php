<?php

namespace App\DataTables;

use App\Enums\NivelAcademico;
use App\Models\Seccion;
use App\Models\Sesion;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Html\Button;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class SesionesPorSeccionDataTable extends BaseDataTable
{
    protected $idSeccion;

    public function withIdSeccion(int $idSeccion): self
    {
        $this->idSeccion = $idSeccion;
        return $this;
    }

    public function dataTable($query): EloquentDataTable
    {
        return EloquentDataTable::create($query)
            ->addIndexColumn()
            ->editColumn('fecha_sesion', function ($sesion) {
                $carbonDate = Carbon::parse($sesion->fecha_sesion)->locale('es');
                $diaSemana = ucfirst($carbonDate->dayName);
                $diaMes = $carbonDate->format('d');
                $mes = $carbonDate->monthName;
                $anio = $carbonDate->format('Y');

                return e("{$diaSemana}, {$diaMes} de {$mes} del año {$anio}");
            })
            ->editColumn('observacion_sesion', function ($sesion) {
                $obs = $sesion->observacion_sesion ?? 'Sin observaciones';
                return '<span class="d-inline-block text-truncate" style="max-width: 320px;" title="' . e($obs) . '">' . e($obs) . '</span>';
            })
            ->addColumn('estado_asistencia', function ($sesion) {
                if ($sesion->asistencias_exists) {
                    return $this->renderStatusBadge('Registrada', 'success', 'bi-check-circle-fill');
                }
                return $this->renderStatusBadge('Pendiente', 'warning');
            })
            ->addColumn('action', function ($sesion) {
                return view('sesiones.partials.actions_por_seccion', compact('sesion'))->render();
            })
            ->rawColumns(['observacion_sesion', 'estado_asistencia', 'action'])
            ->setRowId('id_sesiones');
    }

    public function query(Sesion $model): EloquentBuilder
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $profesor = ($user && $user->isProfesor()) ? $user->profesor : null;
        $seccion = Seccion::with(['pnfs', 'profesores'])->find($this->idSeccion);
        $idsPnfPermitidos = $seccion ? $seccion->pnfIdsPermitidosParaProfesor($profesor) : [];

        // Closure reutilizable que acota las asistencias al alcance PNF y tramo académico del profesor
        $filtroAsistenciaPorNivel = function (EloquentBuilder $qAsistencia) use ($profesor, $idsPnfPermitidos) {
            if (!$profesor) {
                return;
            }

            $nivel = $profesor->nivel_asignado instanceof NivelAcademico
                ? $profesor->nivel_asignado
                : ($profesor->nivel_asignado ? NivelAcademico::tryFrom($profesor->nivel_asignado) : null);

            if (!$nivel || empty($idsPnfPermitidos)) {
                $qAsistencia->whereRaw('1 = 0');
                return;
            }

            $tramosPermitidos = $nivel->tramosPermitidos();

            $qAsistencia->whereHas('inscripcionSeccion.persona.titulacionPersonas', function (EloquentBuilder $qTitulacion) use ($idsPnfPermitidos, $nivel, $tramosPermitidos) {
                $qTitulacion->whereIn('id_pnf', $idsPnfPermitidos);

                if ($nivel !== NivelAcademico::MIXTO) {
                    $qTitulacion->whereHas('tituloPnf', function (EloquentBuilder $qTituloPnf) use ($tramosPermitidos) {
                        $qTituloPnf->whereIn('nivel_tramo', $tramosPermitidos);
                    });
                }
            });
        };

        $query = $model->newQuery()
            ->select('sesiones.*')
            ->withExists(['asistencias' => $filtroAsistenciaPorNivel])
            ->where('id_seccion', $this->idSeccion);

        if ($this->request()->filled('filtro_asistencia')) {
            $estado = $this->request()->get('filtro_asistencia');

            if ($estado === 'registrada') {
                $query->whereHas('asistencias', $filtroAsistenciaPorNivel);
            } elseif ($estado === 'pendiente') {
                $query->whereDoesntHave('asistencias', $filtroAsistenciaPorNivel);
            }
        }

        return $query;
    }

    protected function getTableId(): string
    {
        return 'sesiones-seccion-table';
    }

    public function html(): HtmlBuilder
    {
        $user = Auth::user();
        $esDirectivo = $user && ($user->isAdmin() || $user->isCoordinador());

        $buttons = [];

        if ($esDirectivo) {
            $buttons = [
                Button::make('excel')->text('<i class="bi bi-file-earmark-excel"></i> Excel')->addClass('btn btn-success btn-sm shadow-sm'),
                Button::make('pdf')->text('<i class="bi bi-file-earmark-pdf"></i> PDF')->addClass('btn btn-danger btn-sm shadow-sm'),
                Button::make('print')->text('<i class="bi bi-printer"></i> Imprimir')->addClass('btn btn-secondary btn-sm shadow-sm'),
                Button::make('colvis')->text('<i class="bi bi-layout-three-columns me-1"></i> Columnas')->addClass('btn btn-outline-secondary btn-sm shadow-sm')
            ];
        }

        return $this->sharedHtmlBuilder()
            ->ajax([
                'url' => route('clases.secciones.sesiones', $this->idSeccion),
                'data' => 'function(d) {
                    d.filtro_asistencia = $("#filtro_asistencia").val();
                }'
            ])
            ->orderBy(1, 'desc')
            ->buttons($buttons);
    }

    protected function getColumns(): array
    {
        return [
            Column::make('DT_RowIndex')->title('#')->searchable(false)->orderable(false)->width(40)->addClass('text-center align-middle'),
            Column::make('fecha_sesion')->title('Fecha de Clase')->addClass('align-middle'),
            Column::make('observacion_sesion')->title('Tema / Observación')->addClass('align-middle'),
            Column::make('estado_asistencia')->title('Asistencia')->searchable(false)->orderable(false)->addClass('text-center align-middle'),
            Column::computed('action')->title('Acciones')->exportable(false)->printable(false)->width(160)->addClass('text-center align-middle'),
        ];
    }
}