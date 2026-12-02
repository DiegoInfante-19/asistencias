<?php

namespace App\DataTables;

use App\Enums\NivelAcademico;
use App\Models\Seccion;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Html\Button;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Support\Facades\Auth;

class SeccionClasesDataTable extends BaseDataTable
{
    public function dataTable($query): EloquentDataTable
    {
        return EloquentDataTable::create($query)
            ->addIndexColumn()
            ->addColumn('pnf_nombre', function ($seccion) {
                if ($seccion->pnfs->isEmpty()) {
                    return '<span class="text-muted small fst-italic">Sin PNF asignado</span>';
                }

                $badges = $seccion->pnfs->map(function ($pnf) {
                    return $this->renderPnfBadge($pnf->nombre_pnf, 'me-1 mb-1');
                })->implode('');

                return '<div class="d-flex flex-wrap gap-1 align-items-center">' . $badges . '</div>';
            })
            ->addColumn('profesores_lista', function ($seccion) {
                $cantidad = $seccion->n_profesores ?? $seccion->profesores->count();

                if ($cantidad === 0) {
                    return '<span class="text-muted small fst-italic">Sin asignar</span>';
                }

                if ($cantidad <= 4) {
                    $badges = $seccion->profesores->map(function ($profesor) {
                        $nombre = trim(($profesor->user->name_users ?? '') . ' ' . ($profesor->user->last_name_users ?? ''));
                        return $this->renderEntityBadge($nombre, 'me-1 mb-1');
                    })->implode('');

                    return '<div class="d-flex flex-wrap gap-1 align-items-center">' . $badges . '</div>';
                }

                return '<span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 fw-bold">' . $cantidad . ' Profesores</span>';
            })
            ->filterColumn('pnf_nombre', function ($query, $keyword) {
                $query->whereHas('pnfs', function ($q) use ($keyword) {
                    $q->where('nombre_pnf', 'like', "%{$keyword}%");
                });
            })
            ->filterColumn('profesores_lista', function ($query, $keyword) {
                $query->whereHas('profesores.user', function ($q) use ($keyword) {
                    $q->where('cedula_users', 'like', "%{$keyword}%")
                        ->orWhereRaw("CONCAT(name_users, ' ', last_name_users) like ?", ["%{$keyword}%"]);
                });
            })
            ->addColumn('clases_vistas', function ($seccion) {
                $vistas = $seccion->clases_vistas ?? 0;
                return $vistas > 0
                    ? '<span class="fw-bold text-primary" style="font-size: 0.9rem;">' . $vistas . '</span>'
                    : '<span class="text-muted small fst-italic">Sin clases</span>';
            })
            ->addColumn('clases_programadas', function ($seccion) {
                $prog = $seccion->clases_programadas ?? 0;
                return $prog > 0
                    ? '<span class="fw-bold text-primary" style="font-size: 0.9rem;">' . $prog . '</span>'
                    : '<span class="text-muted small fst-italic">Sin clases</span>';
            })
            ->addColumn('clases_totales', function ($seccion) {
                $total = $seccion->clases_totales ?? 0;
                return $total > 0
                    ? '<span class="fw-bold text-primary" style="font-size: 0.9rem;">' . $total . '</span>'
                    : '<span class="text-muted small fst-italic">Sin clases</span>';
            })
            ->addColumn('action', function ($seccion) {
                return view('sesiones.partials.actions_secciones', compact('seccion'))->render();
            })
            ->rawColumns(['pnf_nombre', 'profesores_lista', 'clases_vistas', 'clases_programadas', 'clases_totales', 'action'])
            ->setRowId('id_seccion');
    }

    public function query(Seccion $model): EloquentBuilder
    {
        $user = Auth::user();
        $request = $this->request();
        $esDirectivo = $user->isAdmin() || $user->isCoordinador();
        $profesor = !$esDirectivo ? $user->profesor : null;

        // Filtro reutilizable para evaluar asistencias según el alcance PNF y nivel del profesor
        $filtroAsistenciaPorNivel = function ($qAsistencia) use ($profesor) {
            if (!$profesor) {
                return;
            }

            $nivel = $profesor->nivel_asignado instanceof NivelAcademico
                ? $profesor->nivel_asignado
                : ($profesor->nivel_asignado ? NivelAcademico::tryFrom($profesor->nivel_asignado) : null);

            if (!$nivel) {
                $qAsistencia->whereRaw('1 = 0');
                return;
            }

            $tramos = $nivel->tramosPermitidos();
            $idProfesor = (int) $profesor->id_profesor;
            $idPnfProfesor = (int) ($profesor->id_pnf ?? 0);
            $alcanceSoloPnf = Seccion::ALCANCE_SOLO_PNF_ASIGNADO;

            $qAsistencia->whereHas('inscripcionSeccion', function ($qInsc) use ($nivel, $tramos, $idProfesor, $idPnfProfesor, $alcanceSoloPnf) {
                $qInsc->whereColumn('inscripciones_secciones.id_seccion', 'sesiones.id_seccion')
                    ->whereHas('persona.titulacionPersonas', function ($qTit) use ($nivel, $tramos, $idProfesor, $idPnfProfesor, $alcanceSoloPnf) {
                        $qTit->whereIn('titulacion_personas.id_pnf', function ($sub) use ($idProfesor, $idPnfProfesor, $alcanceSoloPnf) {
                            $sub->select('pnf_seccion.id_pnf')
                                ->from('pnf_seccion')
                                ->leftJoin('profesor_seccion', function ($join) use ($idProfesor) {
                                    $join->on('pnf_seccion.id_seccion', '=', 'profesor_seccion.id_seccion')
                                         ->where('profesor_seccion.id_profesor', '=', $idProfesor);
                                })
                                ->whereColumn('pnf_seccion.id_seccion', 'sesiones.id_seccion')
                                ->where(function ($w) use ($idPnfProfesor, $alcanceSoloPnf) {
                                    $w->whereNull('profesor_seccion.alcance_pnf')
                                      ->orWhere('profesor_seccion.alcance_pnf', '!=', $alcanceSoloPnf)
                                      ->orWhere('pnf_seccion.id_pnf', '=', $idPnfProfesor);
                                });
                        });

                        if ($nivel !== NivelAcademico::MIXTO) {
                            $qTit->whereHas('tituloPnf', function ($qTp) use ($tramos) {
                                $qTp->whereIn('titulos_pnf.nivel_tramo', $tramos);
                            });
                        }
                    });
            });
        };

        $query = $model->newQuery()
            ->select('secciones.*')
            ->with(['pnfs', 'profesores.user'])
            ->withCount([
                'profesores as n_profesores',
                'sesiones as clases_totales',
                'sesiones as clases_vistas' => function ($q) use ($filtroAsistenciaPorNivel) {
                    $q->whereHas('asistencias', $filtroAsistenciaPorNivel);
                },
                'sesiones as clases_programadas' => function ($q) use ($filtroAsistenciaPorNivel) {
                    $q->whereDoesntHave('asistencias', $filtroAsistenciaPorNivel);
                }
            ]);

        $query->activasParaAsignacion();

        if (!$esDirectivo) {
            if ($profesor) {
                $query->porProfesor($profesor->id_profesor);
            } else {
                $query->whereRaw('1 = 0');
            }
        } else {
            if ($request->filled('id_profesor')) {
                $query->porProfesor($request->get('id_profesor'));
            }
        }

        if (request()->filled('id_pnf')) {
            $query->porPnf($request->get('id_pnf'));
        }

        return $query;
    }

    protected function getTableId(): string
    {
        return 'secciones-clases-table';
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
                'url' => route('clases.secciones.index'),
                'data' => 'function(d) {
                    d.id_pnf = $("#filtro_pnf").val();
                    d.id_profesor = $("#filtro_profesor").length ? $("#filtro_profesor").val() : null;
                }'
            ])
            ->buttons($buttons);
    }

    protected function getColumns(): array
    {
        return [
            Column::make('DT_RowIndex')->title('#')->searchable(false)->orderable(false)->width(45)->addClass('text-center align-middle'),
            Column::make('nombre_seccion')->title('Sección')->searchable(true)->addClass('align-middle'),
            Column::make('pnf_nombre')->title('PNFs')->searchable(true)->addClass('align-middle'),
            Column::make('profesores_lista')->title('Docentes')->searchable(true)->addClass('align-middle'),
            Column::make('clases_vistas')->name('clases_vistas')->title('Clases Vistas')->searchable(false)->addClass('text-center align-middle'),
            Column::make('clases_programadas')->name('clases_programadas')->title('Clases Pendientes')->searchable(false)->addClass('text-center align-middle'),
            Column::make('clases_totales')->name('clases_totales')->title('Total Clases')->searchable(false)->addClass('text-center align-middle'),
            Column::computed('action')->title('Acciones')->exportable(false)->printable(false)->addClass('text-center align-middle'),
        ];
    }
}