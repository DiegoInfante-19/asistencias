<?php

namespace App\DataTables;

use App\Models\Pnf;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;

class PnfsDataTable extends BaseDataTable
{
    public function dataTable($query): EloquentDataTable
    {
        return EloquentDataTable::create($query)
            ->addIndexColumn()
            ->addColumn('total_estudiantes', function ($pnf) {
                $query = \App\Models\InscripcionSeccion::where('estatus_inscripcion', 'Activo')
                    ->whereHas('seccion.pnfs', function ($q) use ($pnf) {
                        $q->where('pnfs.id_pnf', $pnf->id_pnf);
                    });

                if (request()->filled('seccion')) {
                    $query->where('id_seccion', request()->seccion);
                }
                if (request()->filled('empresa')) {
                    $query->whereHas('persona.empresaPersona', fn($q) => $q->where('id_empresa', request()->empresa));
                }

                return '<span class="fw-bold text-dark">' . $query->count() . '</span>';
            })
            ->addColumn('total_empresas', function ($pnf) {
                $query = \App\Models\InscripcionSeccion::where('estatus_inscripcion', 'Activo')
                    ->whereHas('seccion.pnfs', function ($q) use ($pnf) {
                        $q->where('pnfs.id_pnf', $pnf->id_pnf);
                    });

                if (request()->filled('seccion')) {
                    $query->where('id_seccion', request()->seccion);
                }
                if (request()->filled('empresa')) {
                    $query->whereHas('persona.empresaPersona', fn($q) => $q->where('id_empresa', request()->empresa));
                }

                $empresas = $query->with('persona.empresaPersona')->get()
                    ->pluck('persona.empresaPersona.id_empresa')
                    ->filter()->unique()->count();

                return '<span class="fw-bold text-dark">' . $empresas . '</span>';
            })
            ->editColumn('vigencia_pnf', function ($pnf) {
                return $pnf->vigencia_pnf
                    ? $this->renderStatusBadge('Activo', 'success')
                    : $this->renderStatusBadge('Inactivo', 'danger');
            })
            ->addColumn('action', function ($pnf) {
                return view('pnfs.partials.actions', compact('pnf'))->render();
            })
            ->rawColumns(['total_estudiantes', 'total_empresas', 'vigencia_pnf', 'action'])
            ->setRowId('id_pnf');
    }

    public function query(Pnf $model): EloquentBuilder
    {
        $query = $model->newQuery()->select([
            'id_pnf',
            'nombre_pnf',
            'descripcion_pnf',
            'vigencia_pnf'
        ]);

        if (request()->filled('pnf')) {
            $query->where('id_pnf', request()->pnf);
        }

        if (request()->filled('seccion') || request()->filled('empresa')) {
            $query->whereHas('secciones.inscripciones', function ($q) {
                $q->where('estatus_inscripcion', 'Activo');
                if (request()->filled('seccion')) {
                    $q->where('id_seccion', request()->seccion);
                }
                if (request()->filled('empresa')) {
                    $q->whereHas('persona.empresaPersona', fn($sub) => $sub->where('id_empresa', request()->empresa));
                }
            });
        }

        return $query;
    }

    protected function getTableId(): string
    {
        return 'pnfs-table';
    }

    public function html(): HtmlBuilder
    {
        return $this->sharedHtmlBuilder();
    }

    protected function getColumns(): array
    {
        return [
            Column::make('DT_RowIndex')->title('#')->searchable(false)->orderable(false)->width(40)->addClass('text-center align-middle'),
            Column::make('nombre_pnf')->title('Programa Nacional de Formación (PNF)')->addClass('align-middle'),
            Column::computed('total_estudiantes')->title('Estudiantes Activos')->addClass('text-center align-middle'),
            Column::computed('total_empresas')->title('Empresas Aliadas')->addClass('text-center align-middle'),
            Column::make('vigencia_pnf')->title('Estado')->addClass('text-center align-middle'),
            Column::computed('action')->title('Acciones')->exportable(false)->printable(false)->width(140)->addClass('text-center align-middle'),
        ];
    }
}