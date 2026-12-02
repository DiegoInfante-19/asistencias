<?php

namespace App\DataTables;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Html\Button;

class UsersDataTable extends BaseDataTable
{
    public function dataTable($query): EloquentDataTable
    {
        return EloquentDataTable::create($query)
            ->addIndexColumn()
            ->addColumn('full_name', function ($user) {
                $nombre = trim($user->name_users . ' ' . $user->last_name_users);
                return $this->renderEntityBadge($nombre);
            })
            ->addColumn('pnf_nombre', function ($user) {
                if ($user->profesor && $user->profesor->pnf) {
                    return $this->renderPnfBadge($user->profesor->pnf->nombre_pnf, 'px-2 py-1');
                }
                return '<span class="text-muted small fst-italic">Sin PNF asignado</span>';
            })
            ->addColumn('secciones_nombres', function ($user) {
                if (!$user->profesor || $user->profesor->secciones->isEmpty()) {
                    return '<span class="text-muted small fst-italic">Sin secciones</span>';
                }

                $secciones = $user->profesor->secciones;
                $cantidad = $secciones->count();

                if ($cantidad <= 4) {
                    return $secciones->map(function ($sec) {
                        return e($sec->nombre_seccion);
                    })->implode(', ');
                }

                return $cantidad . ' Secciones';
            })
            ->editColumn('status_users', function ($user) {
                if (strtolower(trim($user->status_users)) === 'activo') {
                    return $this->renderStatusBadge('Activo', 'success');
                }
                return $this->renderStatusBadge($user->status_users, 'danger');
            })
            ->addColumn('action', function ($user) {
                return view('profesores.partials.actions', compact('user'))->render();
            })
            ->filterColumn('full_name', function($query, $keyword) {
                $query->where(function($q) use ($keyword) {
                    $q->where('cedula_users', 'like', "%{$keyword}%")
                      ->orWhereRaw("CONCAT(name_users, ' ', last_name_users) like ?", ["%{$keyword}%"]);
                });
            })
            ->filterColumn('pnf_nombre', function($query, $keyword) {
                $query->whereHas('profesor.pnf', function($q) use ($keyword) {
                    $q->where('nombre_pnf', 'like', "%{$keyword}%");
                });
            })
            ->filterColumn('secciones_nombres', function($query, $keyword) {
                $query->whereHas('profesor.secciones', function($q) use ($keyword) {
                    $q->where('nombre_seccion', 'like', "%{$keyword}%");
                });
            })
            ->orderColumn('full_name', function ($query, $order) {
                $query->orderByRaw("CONCAT(TRIM(COALESCE(name_users, '')), ' ', TRIM(COALESCE(last_name_users, ''))) {$order}");
            })
            ->filter(function ($query) {
                if (request()->has('filtro_rol') && !empty(request()->get('filtro_rol'))) {
                    $query->where('id_rol', request()->get('filtro_rol'));
                }

                if (request()->has('filtro_estatus') && !empty(request()->get('filtro_estatus'))) {
                    $query->where('status_users', request()->get('filtro_estatus'));
                }

                if (request()->has('filtro_pnf') && !empty(request()->get('filtro_pnf'))) {
                    $idPnf = request()->get('filtro_pnf');
                    $query->whereHas('profesor', function ($subq) use ($idPnf) {
                        $subq->where('id_pnf', $idPnf);
                    });
                }

                if (request()->has('filtro_nivel') && !empty(request()->get('filtro_nivel'))) {
                    $nivelAsignado = request()->get('filtro_nivel');
                    $query->whereHas('profesor', function ($subq) use ($nivelAsignado) {
                        $subq->where('nivel_asignado', $nivelAsignado);
                    });
                }

                if (request()->has('filtro_seccion') && !empty(request()->get('filtro_seccion'))) {
                    $idSeccion = request()->get('filtro_seccion');
                    $query->whereHas('profesor.secciones', function ($subq) use ($idSeccion) {
                        $subq->where('secciones.id_seccion', $idSeccion);
                    });
                }

                if (request()->has('filtro_seccion_activa') && request()->get('filtro_seccion_activa') !== '') {
                    $query->seccionActiva(request()->get('filtro_seccion_activa'));
                }

                if (request()->has('filtro_tiene_pnf') && request()->get('filtro_tiene_pnf') !== '') {
                    $query->tienePnf(request()->get('filtro_tiene_pnf'));
                }

                if (request()->has('filtro_tiene_seccion') && request()->get('filtro_tiene_seccion') !== '') {
                    $query->tieneSeccion(request()->get('filtro_tiene_seccion'));
                }
            }, true)
            ->rawColumns(['full_name', 'action', 'status_users', 'pnf_nombre', 'secciones_nombres'])
            ->setRowId('id_users');
    }

    public function query(User $model): EloquentBuilder
    {
        return $model->newQuery()
            ->where('id_rol', User::ROLE_PROFESOR)
            ->with([
                'rol', 
                'profesor.pnf', 
                'profesor.secciones'
            ])
            ->select('users.*');
    }

    protected function getTableId(): string
    {
        return 'users-table';
    }

    public function html(): HtmlBuilder
    {
        return $this->sharedHtmlBuilder()
            ->setTableId('users-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->orderBy(2, 'asc')
            ->buttons([
                Button::make('excel')->text('<i class="bi bi-file-earmark-excel"></i> Excel')->addClass('btn btn-success btn-sm shadow-sm'),
                Button::make('pdf')->text('<i class="bi bi-file-earmark-pdf"></i> PDF')->addClass('btn btn-danger btn-sm shadow-sm'),
                Button::make('print')->text('<i class="bi bi-printer"></i> Imprimir')->addClass('btn btn-secondary btn-sm shadow-sm'),
                Button::make('colvis')->text('<i class="bi bi-layout-three-columns me-1"></i> Columnas')->addClass('btn btn-outline-secondary btn-sm shadow-sm')
            ])
            ->parameters([
                'responsive' => true,
                'autoWidth'  => false,
            ]);
    }

    protected function getColumns(): array
    {
        return [
            Column::make('DT_RowIndex')->title('#')->searchable(false)->orderable(false)->width(40)->addClass('text-center align-middle'),
            Column::make('cedula_users')->title('Cédula')->width(110)->addClass('fw-bold align-middle'),
            Column::make('full_name')->title('Nombre y Apellido')->searchable(true)->orderable(true)->addClass('align-middle'),
            Column::make('pnf_nombre')->title('PNF')->searchable(true)->orderable(false)->addClass('align-middle'),
            Column::make('secciones_nombres')->title('Secciones')->searchable(true)->orderable(false)->visible(false)->addClass('align-middle'),
            Column::make('status_users')->title('Estado')->addClass('text-center align-middle'),
            Column::computed('action')->title('Acciones')->exportable(false)->printable(false)->width(120)->addClass('text-center align-middle all'),
        ];
    }
}