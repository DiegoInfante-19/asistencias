<?php

namespace App\DataTables;

use App\Models\InscripcionSeccion;
use App\Models\Profesor;
use App\Models\Sesion;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Html\Button;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Support\Facades\Auth;

class AsistenciaSesionDataTable extends BaseDataTable
{
    protected $idSesion;
    protected $idSeccion;
    protected array $idsPnfSeccion = [];
    protected $asistenciasRegistradas = [];
    protected $puedeEditar = true;
    protected ?Profesor $profesorFiltro = null;

    public function withSesionData(
        int $idSesion,
        int $idSeccion,
        array $idsPnfSeccion,
        array $asistenciasRegistradas,
        bool $puedeEditar,
        ?Profesor $profesorFiltro = null
    ): self {
        $this->idSesion = $idSesion;
        $this->idSeccion = $idSeccion;
        $this->idsPnfSeccion = $idsPnfSeccion;
        $this->asistenciasRegistradas = $asistenciasRegistradas;
        $this->profesorFiltro = $profesorFiltro;

        $sesion = Sesion::with('seccion')->find($idSesion);
        if ($sesion && $sesion->seccion && !$sesion->seccion->estaActiva()) {
            $this->puedeEditar = false;
        } else {
            $this->puedeEditar = $puedeEditar;
        }

        return $this;
    }

    public function dataTable($query): EloquentDataTable
    {
        return EloquentDataTable::create($query)
            ->addIndexColumn()
            ->addColumn('cedula_personas', function ($inscripcion) {
                return '<span class="fw-bold text-dark">V-' . e($inscripcion->persona->cedula_personas ?? 'S/C') . '</span>';
            })
            ->addColumn('estudiante_nombre', function ($inscripcion) {
                $nombre = $inscripcion->persona->nombre_completo ?? 'N/D';
                $sexo = $inscripcion->persona->sexo_personas ?? null;
                return $this->renderGenderBadge($nombre, $sexo);
            })
            ->addColumn('cohorte', function ($inscripcion) {
                $numeroCohorte = $inscripcion->persona->cohorte->numero_cohorte ?? 'N/D';
                return $this->renderEntityBadge($numeroCohorte);
            })
            ->addColumn('estado_asistencia', function ($inscripcion) {
                $estadoRegistrado = $this->asistenciasRegistradas[$inscripcion->id_inscripcion_seccion] ?? 'ignorar';
                if ($estadoRegistrado instanceof \App\Enums\EstadoAsistencia) {
                    $estadoActual = $estadoRegistrado->value;
                } else {
                    $estadoActual = strtolower($estadoRegistrado);
                }

                $puedeEditar = $this->puedeEditar;
                $tieneAsistencia = count($this->asistenciasRegistradas) > 0;

                return view('sesiones.partials.estado_asistencia', compact('inscripcion', 'estadoActual', 'puedeEditar', 'tieneAsistencia'))->render();
            })
            ->rawColumns(['cedula_personas', 'estudiante_nombre', 'cohorte', 'estado_asistencia'])
            ->setRowId(function ($inscripcion) {
                return 'fila_' . $inscripcion->id_inscripcion_seccion;
            });
    }

    public function query(InscripcionSeccion $model): EloquentBuilder
    {
        return $model->newQuery()
            ->with(['persona.cohorte'])
            ->where('id_seccion', $this->idSeccion)
            ->where('estatus_inscripcion', 'Activo')
            ->paraProfesor($this->profesorFiltro, $this->idsPnfSeccion)
            ->select('inscripciones_secciones.*');
    }

    protected function getTableId(): string
    {
        return 'asistencia-sesion-table';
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
            ];
        }

        return $this->sharedHtmlBuilder()
            ->ajax([
                'url' => route('sesiones.show', $this->idSesion),
            ])
            ->orderBy(2, 'asc')
            ->buttons($buttons)
            ->parameters([
                'paging'     => false,
                'info'       => false,
                'responsive' => false,
                'autoWidth'  => false,
                'scrollX'    => true,
            ]);
    }

    protected function getColumns(): array
    {
        return [
            Column::make('DT_RowIndex')->title('#')->searchable(false)->orderable(false)->addClass('text-center align-middle')->width(40),
            Column::make('cedula_personas')->title('Cédula')->addClass('align-middle')->width(110),
            Column::make('estudiante_nombre')->title('Apellidos y Nombres')->searchable(false)->orderable(false)->addClass('align-middle'),
            Column::make('cohorte')->title('Cohorte')->searchable(false)->orderable(false)->addClass('text-center align-middle')->width(80),
            Column::computed('estado_asistencia')->title('Acciones')->exportable(false)->printable(false)->addClass('text-center align-middle')->width(320),
        ];
    }
}