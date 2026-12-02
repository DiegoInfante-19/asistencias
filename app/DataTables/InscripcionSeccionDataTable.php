<?php

namespace App\DataTables;

use App\Models\InscripcionSeccion;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;

class InscripcionSeccionDataTable extends BaseDataTable
{
    public function dataTable($query): EloquentDataTable
    {
        return EloquentDataTable::create($query)
            ->addIndexColumn()
            ->addColumn('cedula', function ($inscripcion) {
                return '<span class="fw-bold">V-' . e(ltrim($inscripcion->persona->cedula_personas ?? '', 'V-')) . '</span>';
            })
            ->addColumn('nombre_corto', function ($inscripcion) {
                $nombre = $inscripcion->persona->nombre_corto ?? 'N/D';
                $sexo = $inscripcion->persona->sexo_personas ?? null;
                return $this->renderGenderBadge($nombre, $sexo);
            })
            ->addColumn('titulo_optar', function ($inscripcion) {
                return e($inscripcion->persona->titulacionPersona->nombre_titulo_especifico ?? 'N/D');
            })
            ->filterColumn('cedula', function($query, $keyword) {
                $query->whereHas('persona', function($q) use ($keyword) {
                    $q->where('cedula_personas', 'like', "%{$keyword}%");
                });
            })
            ->filterColumn('nombre_corto', function($query, $keyword) {
                $query->whereHas('persona', function($q) use ($keyword) {
                    $q->whereRaw("CONCAT(primer_nombre_personas, ' ', primer_apellido_personas) like ?", ["%{$keyword}%"])
                      ->orWhereRaw("CONCAT(primer_nombre_personas, ' ', segundo_nombre_personas, ' ', primer_apellido_personas, ' ', segundo_apellido_personas) like ?", ["%{$keyword}%"]);
                });
            })
            ->filterColumn('titulo_optar', function($query, $keyword) {
                $query->whereHas('persona.titulacionPersona.tituloPnf', function($q) use ($keyword) {
                    $q->where('nombre_titulo_pnf', 'like', "%{$keyword}%");
                });
            })
            ->orderColumn('cedula', function ($query, $order) {
                $query->orderBy(
                    \App\Models\Persona::select('cedula_personas')
                        ->whereColumn('personas.id_personas', 'inscripciones_secciones.id_personas')
                        ->limit(1),
                    $order
                );
            })
            ->orderColumn('nombre_corto', function ($query, $order) {
                $query->orderBy(
                    \App\Models\Persona::selectRaw("CONCAT(TRIM(COALESCE(primer_nombre_personas, '')), ' ', TRIM(COALESCE(primer_apellido_personas, '')))")
                        ->whereColumn('personas.id_personas', 'inscripciones_secciones.id_personas')
                        ->limit(1),
                    $order
                );
            })
            ->addColumn('action', function ($inscripcion) {
                if (!$this->seccion->estaActiva()) {
                    return $this->renderStatusBadge('Bloqueado (Inactiva)', 'secondary', 'bi-lock-fill');
                }

                $seccionId = $this->seccion->id_seccion;
                $inscripcionId = $inscripcion->id_inscripcion_seccion;
                $url = route('secciones.retirar', [$seccionId, $inscripcionId]);
                $csrf = csrf_field();
                $method = method_field('DELETE');

                return <<<HTML
        <div class="btn-group shadow-sm" role="group" aria-label="Acciones de inscripción">
            <form action="{$url}" method="POST" class="d-inline" onsubmit="return confirm('¿Retirar a este estudiante de la sección?');">
                {$csrf}
                {$method}
                <button type="submit" class="btn btn-secondary" title="Retirar estudiante de la sección">
                    <i class="bi bi-trash"></i>
                </button>
            </form>
        </div>
HTML;
            })
            ->rawColumns(['cedula', 'nombre_corto', 'action'])
            ->setRowId('id_inscripcion_seccion');
    }

    public function query(InscripcionSeccion $model): EloquentBuilder
    {
        return $model->newQuery()
            ->select('inscripciones_secciones.*')
            ->with([
                'persona.titulacionPersona.tituloPnf', 
                'persona.titulacionPersona.titulacion',
                'persona.titulacionPersona.pnf'
            ])
            ->where('inscripciones_secciones.id_seccion', $this->seccion->id_seccion);
    }

    protected function getTableId(): string
    {
        return 'inscripciones-table';
    }

    public function html(): HtmlBuilder
    {
        return $this->sharedHtmlBuilder()
            ->orderBy(2, 'asc')
            ->ajax(route('secciones.show', ['seccion' => $this->seccion->id_seccion, 'table' => 'estudiantes-table']));
    }

    protected function getColumns(): array
    {
        return [
            Column::make('DT_RowIndex')->title('#')->searchable(false)->orderable(false)->width(40)->addClass('text-center align-middle'),
            Column::make('cedula')->title('Cédula')->searchable(true)->orderable(true)->addClass('align-middle')->width('15%'),
            Column::make('nombre_corto')->title('Nombres y Apellidos')->searchable(true)->orderable(true)->addClass('align-middle')->width('25%'),
            Column::make('titulo_optar')->title('Título a Optar')->searchable(true)->orderable(false)->addClass('align-middle')->width('49%'),
            Column::computed('action')->title('Acciones')->width('11%')->exportable(false)->printable(false)->addClass('text-center align-middle'),
        ];
    }
}