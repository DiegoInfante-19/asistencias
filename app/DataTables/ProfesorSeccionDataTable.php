<?php

namespace App\DataTables;

use App\Models\Profesor;
use App\Models\Seccion;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;

class ProfesorSeccionDataTable extends BaseDataTable
{
    public function dataTable($query): EloquentDataTable
    {
        $esMultiPnf = $this->seccion->pnfs->count() > 1;

        return EloquentDataTable::create($query)
            ->addIndexColumn()
            ->editColumn('cedula', function ($profesor) {
                return '<span class="fw-bold">V-' . ltrim(e($profesor->user->cedula_users ?? ''), 'V-') . '</span>';
            })
            ->addColumn('nombre_completo', function ($profesor) {
                $nombre = trim(($profesor->user->name_users ?? '') . ' ' . ($profesor->user->last_name_users ?? ''));
                $email = e($profesor->user->email_users ?? '');

                return '<div>' . $this->renderEntityBadge($nombre) . '</div>' .
                    '<div class="text-muted small mt-1">' . $email . '</div>';
            })
            ->editColumn('nivel_asignado', function ($profesor) {
                $nivel = $profesor->nivel_asignado?->value ?? $profesor->nivel_asignado ?? 'N/D';
                return $this->renderPnfBadge((string) $nivel, 'px-2 py-1');
            })
            ->addColumn('alcance_pnf', function ($profesor) use ($esMultiPnf) {
                if (!$esMultiPnf) {
                    return $this->renderStatusBadge('Único PNF', 'secondary', 'bi-diagram-2');
                }

                $alcance = (int) ($profesor->alcance_pnf ?? Seccion::ALCANCE_TODOS_PNF);

                if ($alcance === Seccion::ALCANCE_SOLO_PNF_ASIGNADO) {
                    $nombrePnf = $profesor->pnf->nombre_pnf ?? 'Sin PNF';
                    return $this->renderStatusBadge('Solo PNF: ' . $nombrePnf, 'warning', 'bi-funnel-fill');
                }

                return $this->renderStatusBadge('Todos los PNF', 'info', 'bi-people-fill');
            })
            ->filterColumn('cedula', function ($query, $keyword) {
                $query->where('users.cedula_users', 'like', "%{$keyword}%");
            })
            ->filterColumn('nombre_completo', function ($query, $keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->whereRaw("CONCAT(users.name_users, ' ', users.last_name_users) like ?", ["%{$keyword}%"])
                      ->orWhere('users.email_users', 'like', "%{$keyword}%");
                });
            })
            ->filterColumn('nivel_asignado', function ($query, $keyword) {
                $query->where('profesores.nivel_asignado', 'like', "%{$keyword}%");
            })
            ->orderColumn('cedula', function ($query, $order) {
                $query->orderBy('users.cedula_users', $order);
            })
            ->orderColumn('nombre_completo', function ($query, $order) {
                $query->orderBy('users.name_users', $order)
                      ->orderBy('users.last_name_users', $order);
            })
            ->orderColumn('nivel_asignado', function ($query, $order) {
                $query->orderBy('profesores.nivel_asignado', $order);
            })
            ->addColumn('action', function ($profesor) use ($esMultiPnf) {
                if (!$this->seccion->estaActiva()) {
                    return $this->renderStatusBadge('Bloqueado (Inactiva)', 'secondary', 'bi-lock-fill');
                }

                $seccionId = $this->seccion->id_seccion;
                $profesorId = $profesor->id_profesor;
                $csrf = csrf_field();

                $botonAlcance = '';
                if ($esMultiPnf) {
                    $alcanceActual = (int) ($profesor->alcance_pnf ?? Seccion::ALCANCE_TODOS_PNF);
                    $nuevoAlcance = $alcanceActual === Seccion::ALCANCE_TODOS_PNF
                        ? Seccion::ALCANCE_SOLO_PNF_ASIGNADO
                        : Seccion::ALCANCE_TODOS_PNF;

                    $tituloBoton = $nuevoAlcance === Seccion::ALCANCE_SOLO_PNF_ASIGNADO
                        ? 'Restringir únicamente a su PNF asignado'
                        : 'Ampliar a todos los PNF de la sección';

                    $iconoBoton = $nuevoAlcance === Seccion::ALCANCE_SOLO_PNF_ASIGNADO
                        ? 'bi-funnel'
                        : 'bi-people';

                    $urlAlcance = route('secciones.actualizar-alcance-profesor', [$seccionId, $profesorId]);
                    $methodPatch = method_field('PATCH');

                    $botonAlcance = <<<HTML
            <form action="{$urlAlcance}" method="POST" class="d-inline">
                {$csrf}
                {$methodPatch}
                <input type="hidden" name="alcance_pnf" value="{$nuevoAlcance}">
                <button type="submit" class="btn btn-outline-primary" title="{$tituloBoton}">
                    <i class="bi {$iconoBoton}"></i>
                </button>
            </form>
HTML;
                }

                $urlRemover = route('secciones.remover-profesor', [$seccionId, $profesorId]);
                $methodDelete = method_field('DELETE');

                return <<<HTML
        <div class="btn-group shadow-sm" role="group" aria-label="Acciones de docente">
            {$botonAlcance}
            <form action="{$urlRemover}" method="POST" class="d-inline" onsubmit="return confirm('¿Está seguro de remover a este docente de la sección?');">
                {$csrf}
                {$methodDelete}
                <button type="submit" class="btn btn-outline-secondary" title="Remover docente de la sección">
                    <i class="bi bi-trash"></i>
                </button>
            </form>
        </div>
HTML;
            })
            ->rawColumns(['cedula', 'nombre_completo', 'nivel_asignado', 'alcance_pnf', 'action'])
            ->setRowId('id_profesor');
    }

    public function query(Profesor $model): EloquentBuilder
    {
        return $model->newQuery()
            ->select('profesores.*', 'profesor_seccion.alcance_pnf')
            ->join('users', 'profesores.id_users', '=', 'users.id_users')
            ->join('profesor_seccion', 'profesores.id_profesor', '=', 'profesor_seccion.id_profesor')
            ->with(['user', 'pnf'])
            ->where('profesor_seccion.id_seccion', $this->seccion->id_seccion);
    }

    protected function getTableId(): string
    {
        return 'docentes-table';
    }

    public function html(): HtmlBuilder
    {
        return $this->sharedHtmlBuilder()
            ->ajax(route('secciones.show', ['seccion' => $this->seccion->id_seccion, 'table' => 'docentes-table']))
            ->orderBy(3);
    }

    protected function getColumns(): array
    {
        return [
            Column::make('DT_RowIndex')->title('#')->searchable(false)->orderable(false)->width(40)->addClass('text-center align-middle'),
            Column::make('cedula')->name('users.cedula_users')->title('Cédula')->searchable(true)->width('14%')->addClass('align-middle'),
            Column::make('nombre_completo')->name('users.name_users')->title('Nombre y Apellido')->searchable(true)->width('30%')->addClass('align-middle'),
            Column::make('nivel_asignado')->name('profesores.nivel_asignado')->title('Nivel Académico')->searchable(true)->width('20%')->addClass('align-middle'),
            Column::make('alcance_pnf')->title('Alcance PNF')->searchable(false)->orderable(false)->width('24%')->addClass('align-middle'),
            Column::computed('action')->title('Acciones')->width('12%')->exportable(false)->printable(false)->addClass('text-center align-middle'),
        ];
    }
}