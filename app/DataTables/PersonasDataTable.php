<?php

namespace App\DataTables;

use App\Models\Persona;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Html\Button;
use Illuminate\Support\Facades\DB;

class PersonasDataTable extends BaseDataTable
{
    public function dataTable($query): EloquentDataTable
    {
        return EloquentDataTable::create($query)
            ->addColumn('full_name', function ($persona) {
                return $this->renderGenderBadge($persona->nombre_completo, $persona->sexo_personas);
            })
            ->addColumn('cohorte_nombre', function ($persona) {
                $numero = $persona->cohorte ? ($persona->cohorte->numero_cohorte ?? 'Sin Cohorte') : 'Sin Cohorte';
                return $this->renderEntityBadge($numero);
            })
            ->addColumn('empresa', function ($persona) {
                return $persona->empresaPersona && $persona->empresaPersona->empresa
                    ? e($persona->empresaPersona->empresa->nombre_empresa)
                    : '<span class="text-muted fst-italic">Sin empresa</span>';
            })
            ->addColumn('formacion_previa', function ($persona) {
                if ($persona->formacionAcademica->isEmpty()) {
                    return '<span class="text-muted fst-italic">Ninguna</span>';
                }
                return $persona->formacionAcademica->map(function($f) {
                    return '• ' . e($f->nombre_completo_titulo);
                })->implode('<br>');
            })
            ->addColumn('titulo_pnf', function ($persona) {
                if ($persona->titulacionPersona) {
                    $nombreMostrar = $persona->titulacionPersona->tituloPnf->nombre_titulo_pnf 
                        ?? $persona->titulacionPersona->nombre_titulo_especifico
                        ?? optional($persona->titulacionPersona->titulacion)->nombre_titulo_base;
                    
                    if ($nombreMostrar) {
                        return e($nombreMostrar);
                    }
                }
                return $this->renderStatusBadge('No colocado todavía', 'secondary', 'bi-dash-circle');
            })
            ->addColumn('pnf_nombre', function ($persona) {
                return $persona->titulacionPersona && $persona->titulacionPersona->pnf
                    ? $this->renderPnfBadge($persona->titulacionPersona->pnf->nombre_pnf)
                    : '<span class="text-muted fst-italic">Sin PNF</span>';
            })
            ->addColumn('seccion_nombre', function ($persona) {
                $inscripcion = $persona->inscripcionActual;
                return $inscripcion && $inscripcion->seccion
                    ? e($inscripcion->seccion->nombre_seccion)
                    : '<span class="text-muted fst-italic">Sin sección</span>';
            })
            // --- NÚMERO NORMAL DE ASISTENCIAS ---
            ->addColumn('total_presentes', function ($persona) {
                $inscripcion = $persona->inscripcionActual;
                if (!$inscripcion) return '<span class="text-muted">-</span>';
                return $inscripcion->total_presentes ?? 0;
            })
            // --- NÚMERO NORMAL DE FALTAS ---
            ->addColumn('total_ausentes', function ($persona) {
                $inscripcion = $persona->inscripcionActual;
                if (!$inscripcion) return '<span class="text-muted">-</span>';
                return $inscripcion->total_ausentes ?? 0;
            })
            // --- TASA DE INASISTENCIA CON BARRA DE PROGRESO ---
            ->addColumn('progreso_inasistencia', function ($persona) {
                $inscripcion = $persona->inscripcionActual;
                
                if (!$inscripcion) {
                    $metricas = [
                        'texto'          => 'SIN DATOS',
                        'clase_css'      => 'bg-secondary',
                        'porcentaje'     => 0,
                        'faltas'         => 0,
                        'evaluadas'      => 0,
                        'total_sesiones' => 0,
                        'sin_datos'      => true,
                    ];
                } else {
                    $metricas = $inscripcion->metricas_semaforo;
                }

                return view('partials.barra_progreso', [
                    'porcentaje'    => $metricas['porcentaje'],
                    'colorClass'    => $metricas['clase_css'],
                    'alertaTexto'   => $metricas['texto'],
                    'faltas'        => $metricas['faltas'] ?? null,
                    'totalSesiones' => $metricas['total_sesiones'] ?? null,
                    'evaluadas'     => $metricas['evaluadas'] ?? null,
                    'sinDatos'      => $metricas['sin_datos'] ?? false,
                ])->render();
            })
            ->addColumn('action', function ($persona) {
                return view('personas.partials.actions', compact('persona'))->render();
            })
            ->orderColumn('full_name', function ($query, $order) {
                $query->orderByRaw("CONCAT(TRIM(COALESCE(primer_nombre_personas, '')), ' ', TRIM(COALESCE(primer_apellido_personas, ''))) {$order}");
            })
            ->filter(function ($query) {
                $keyword = request()->input('search.value');
                if (!empty($keyword)) {
                    $query->where(function($q) use ($keyword) {
                        $q->where('primer_nombre_personas', 'like', "%{$keyword}%")
                          ->orWhere('segundo_nombre_personas', 'like', "%{$keyword}%")
                          ->orWhere('primer_apellido_personas', 'like', "%{$keyword}%")
                          ->orWhere('segundo_apellido_personas', 'like', "%{$keyword}%")
                          ->orWhere('cedula_personas', 'like', "%{$keyword}%")
                          ->orWhere('email_personas', 'like', "%{$keyword}%")
                          ->orWhereRaw("CONCAT(primer_nombre_personas, ' ', primer_apellido_personas) like ?", ["%{$keyword}%"])
                          ->orWhereRaw("CONCAT(primer_nombre_personas, ' ', segundo_nombre_personas, ' ', primer_apellido_personas, ' ', segundo_apellido_personas) like ?", ["%{$keyword}%"]);
                    });
                }

                if (request()->has('filtro_cohorte') && !empty(request()->get('filtro_cohorte'))) {
                    $query->where('id_cohortes', request()->get('filtro_cohorte'));
                }
                if (request()->has('filtro_empresa') && !empty(request()->get('filtro_empresa'))) {
                    $query->whereHas('empresaPersona', function ($q) {
                        $q->where('id_empresa', request()->get('filtro_empresa'))
                          ->whereRaw('id_empresa_personas = (select max(id_empresa_personas) from empresa_personas as ep where ep.id_personas = personas.id_personas)');
                    });
                }
                if (request()->has('filtro_cargo') && !empty(request()->get('filtro_cargo'))) {
                    $query->whereHas('empresaPersona', function ($q) {
                        $q->where('id_cargo', request()->get('filtro_cargo'))
                          ->whereRaw('id_empresa_personas = (select max(id_empresa_personas) from empresa_personas as ep where ep.id_personas = personas.id_personas)');
                    });
                }
                if (request()->has('filtro_pnf') && !empty(request()->get('filtro_pnf'))) {
                    $pnfId = request()->get('filtro_pnf');
                    $query->whereHas('titulacionPersonas', function ($q) use ($pnfId) {
                        $q->where('id_pnf', $pnfId)
                          ->whereRaw('id_titulacion_personas = (select max(id_titulacion_personas) from titulacion_personas as tp where tp.id_personas = personas.id_personas)');
                    });
                }
                if (request()->has('filtro_titulo') && !empty(request()->get('filtro_titulo'))) {
                    $tituloId = request()->get('filtro_titulo');
                    $query->whereHas('titulacionPersonas', function ($q) use ($tituloId) {
                        $q->where(function($sub) use ($tituloId) {
                            $sub->where('id_titulos_pnf', $tituloId)
                                ->orWhere('id_titulacion', $tituloId);
                        })->whereRaw('id_titulacion_personas = (select max(id_titulacion_personas) from titulacion_personas as tp where tp.id_personas = personas.id_personas)');
                    });
                }
                if (request()->has('filtro_estatus') && !empty(request()->get('filtro_estatus'))) {
                    $estatusId = request()->get('filtro_estatus');
                    $query->whereHas('titulacionPersonas', function ($q) use ($estatusId) {
                        $q->where('id_estatus_expediente', $estatusId)
                          ->whereRaw('id_titulacion_personas = (select max(id_titulacion_personas) from titulacion_personas as tp where tp.id_personas = personas.id_personas)');
                    });
                }
                if (request()->has('filtro_estado') && !empty(request()->get('filtro_estado'))) {
                    $query->whereHas('lugarNacimiento.ciudad', function ($q) {
                        $q->where('id_estado', request()->get('filtro_estado'));
                    });
                }
                if (request()->has('filtro_profesor') && !empty(request()->get('filtro_profesor'))) {
                    $profesorId = request()->get('filtro_profesor');
                    $query->whereHas('inscripcionActiva', function ($q) use ($profesorId) {
                        $q->whereHas('seccion.profesores', function ($subq) use ($profesorId) {
                            $subq->where('profesores.id_profesor', $profesorId);
                        });
                    });
                }
                if (request()->has('filtro_seccion') && !empty(request()->get('filtro_seccion'))) {
                    $seccionId = request()->get('filtro_seccion');
                    $query->whereHas('inscripcionActual', function ($q) use ($seccionId) {
                        $q->where('id_seccion', $seccionId);
                    });
                }
            })
            ->rawColumns([
                'full_name',
                'cohorte_nombre',
                'empresa',
                'titulo_pnf',
                'pnf_nombre',
                'seccion_nombre',
                'total_presentes',
                'total_ausentes',
                'formacion_previa',
                'progreso_inasistencia',
                'action',
            ])
            ->setRowId('id_personas');
    }

    public function query(Persona $model): EloquentBuilder
    {
        $query = $model->newQuery()
            ->with([
                'titulacionPersona.pnf', 
                'titulacionPersona.titulacion', 
                'titulacionPersona.tituloPnf', 
                'empresaPersona.empresa',
                'cohorte', 
                'formacionAcademica.titulo',
                'formacionAcademica.tituloPnf',
                'inscripcionActual.seccion'
            ])
            ->select('personas.*');

        $query->with(['inscripcionActual' => function($q) {
            $q->addSelect([
                'inscripciones_secciones.*',

                'total_presentes' => DB::table('asistencias')
                    ->join('sesiones', 'sesiones.id_sesiones', '=', 'asistencias.id_sesiones')
                    ->whereColumn('asistencias.id_inscripcion_seccion', 'inscripciones_secciones.id_inscripcion_seccion')
                    ->whereIn(DB::raw('LOWER(asistencias.estado_asistencia)'), ['presente', 'tarde', 'justificada'])
                    ->whereNull('asistencias.deleted_at')
                    ->whereNull('sesiones.deleted_at')
                    ->selectRaw('count(*)'),

                'total_ausentes' => DB::table('asistencias')
                    ->join('sesiones', 'sesiones.id_sesiones', '=', 'asistencias.id_sesiones')
                    ->whereColumn('asistencias.id_inscripcion_seccion', 'inscripciones_secciones.id_inscripcion_seccion')
                    ->whereRaw('LOWER(asistencias.estado_asistencia) = ?', ['ausente'])
                    ->whereNull('asistencias.deleted_at')
                    ->whereNull('sesiones.deleted_at')
                    ->selectRaw('count(*)'),

                'total_evaluadas' => DB::table('asistencias')
                    ->join('sesiones', 'sesiones.id_sesiones', '=', 'asistencias.id_sesiones')
                    ->whereColumn('asistencias.id_inscripcion_seccion', 'inscripciones_secciones.id_inscripcion_seccion')
                    ->whereIn(DB::raw('LOWER(asistencias.estado_asistencia)'), ['presente', 'ausente', 'tarde', 'justificada'])
                    ->whereNull('asistencias.deleted_at')
                    ->whereNull('sesiones.deleted_at')
                    ->selectRaw('count(*)'),

                'total_ignoradas' => DB::table('asistencias')
                    ->join('sesiones', 'sesiones.id_sesiones', '=', 'asistencias.id_sesiones')
                    ->whereColumn('asistencias.id_inscripcion_seccion', 'inscripciones_secciones.id_inscripcion_seccion')
                    ->whereRaw('LOWER(asistencias.estado_asistencia) = ?', ['ignorar'])
                    ->whereNull('asistencias.deleted_at')
                    ->whereNull('sesiones.deleted_at')
                    ->selectRaw('count(*)'),

                'total_sesiones_seccion' => DB::table('sesiones')
                    ->whereColumn('sesiones.id_seccion', 'inscripciones_secciones.id_seccion')
                    ->whereNull('sesiones.deleted_at')
                    ->selectRaw('count(*)'),
            ]);
        }]);

        return $query;
    }

    protected function getTableId(): string
    {
        return 'personas-table';
    }

    public function html(): HtmlBuilder
    {
        return $this->sharedHtmlBuilder()
            ->setTableId('personas-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->orderBy(0, 'asc')
            ->buttons([
                Button::make('excel')
                    ->text('<i class="bi bi-file-earmark-excel"></i> Excel')
                    ->addClass('btn btn-success btn-sm shadow-sm')
                    ->exportOptions(['columns' => ':visible']),

                Button::make('pdf')
                    ->text('<i class="bi bi-file-earmark-pdf"></i> PDF')
                    ->addClass('btn btn-danger btn-sm shadow-sm')
                    ->exportOptions(['columns' => ':visible'])
                    ->customize('function(win) {
                        win.content[1].table.widths = Array(win.content[1].table.body[0].length + 1).join("*").split("");
                        win.pageOrientation = "landscape";
                        win.pageSize = "LETTER";
                        win.defaultStyle.fontSize = 8;
                    }'),

                Button::make('print')
                    ->text('<i class="bi bi-printer"></i> Imprimir')
                    ->addClass('btn btn-secondary btn-sm shadow-sm')
                    ->exportOptions(['columns' => ':visible'])
                    ->customize('function(win) {
                        $(win.document.body).css("font-size", "9pt");
                        $(win.document.body).find("table")
                            .addClass("compact")
                            .css("font-size", "inherit");
                        var css = "@page { size: landscape; margin: 1cm; }",
                            head = win.document.head || win.document.getElementsByTagName("head")[0],
                            style = win.document.createElement("style");
                        style.type = "text/css";
                        style.media = "print";
                        if (style.styleSheet){
                            style.styleSheet.cssText = css;
                        } else {
                            style.appendChild(win.document.createTextNode(css));
                        }
                        head.appendChild(style);
                    }'),

                Button::make('colvis')
                    ->text('<i class="bi bi-layout-three-columns me-1"></i> Columnas')
                    ->addClass('btn btn-outline-secondary btn-sm shadow-sm')
            ])
            ->parameters([
                'responsive' => false, 
                'scrollX'    => true,  
                'autoWidth'  => false,
            ]);
    }

    protected function getColumns(): array
    {
        return [
            Column::make('full_name')->title('Nombres y Apellidos')->name('full_name')->visible(true)->orderable(true)->addClass('align-middle')->width('200px'),
            Column::make('cedula_personas')->title('Cédula')->searchable(false)->visible(true)->addClass('fw-bold align-middle')->width('100px'),
            Column::make('email_personas')->title('Correo')->visible(false)->addClass('align-middle')->width('160px'),
            Column::make('cohorte_nombre')->title('Cohorte')->name('cohorte_nombre')->visible(false)->searchable(false)->orderable(false)->addClass('text-center align-middle')->width('90px'),
            Column::make('empresa')->title('Empresa')->name('empresa')->searchable(false)->orderable(false)->visible(true)->addClass('align-middle')->width('160px'),
            Column::make('formacion_previa')->title('Titulaciones Previas')->name('formacion_previa')->visible(false)->searchable(false)->orderable(false)->addClass('align-middle')->width('200px'),
            Column::make('titulo_pnf')->title('Título PNF a Optar')->name('titulo_pnf')->searchable(false)->orderable(false)->visible(true)->addClass('align-middle')->width('220px'),
            Column::make('pnf_nombre')->title('PNF')->name('pnf_nombre')->visible(false)->searchable(false)->orderable(false)->addClass('align-middle')->width('160px'),
            Column::make('seccion_nombre')->title('Sección')->visible(false)->searchable(false)->orderable(false)->addClass('align-middle')->width('100px'),
            Column::make('total_presentes')->title('Asistencias')->visible(false)->searchable(false)->orderable(false)->width('90px')->addClass('text-center align-middle fw-bold text-success'),
            Column::make('total_ausentes')->title('Faltas')->visible(false)->searchable(false)->orderable(false)->width('80px')->addClass('text-center align-middle fw-bold text-danger'),
            Column::make('progreso_inasistencia')->title('Tasa de Inasistencia / Riesgo')->visible(true)->searchable(false)->orderable(false)->addClass('align-middle')->width('215px'),
            Column::computed('action')->title('Acciones')->exportable(false)->printable(false)->visible(true)->width('80px')->addClass('text-center align-middle'),
        ];
    }
}