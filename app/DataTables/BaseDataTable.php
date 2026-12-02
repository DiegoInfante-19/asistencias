<?php

namespace App\DataTables;

use Yajra\DataTables\Services\DataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;

abstract class BaseDataTable extends DataTable
{
    abstract protected function getTableId(): string;

    protected function sharedHtmlBuilder(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId($this->getTableId())
            ->addTableClass('table table-hover table-striped align-middle w-100 border')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->orderBy(1)
            ->parameters([
                'responsive' => true,
                'autoWidth'  => false,
                
                // DOM REESTRUCTURADO: 
                // l = Length (Mostrar X registros), f = Filter (Buscador)
                // B = Buttons (PDF, Excel, Imprimir, Copiar)
                // rt = Table & Processing
                // i = Info (Mostrando registros...) , p = Pagination (Paginación a la derecha)
                'dom' => '<"row mb-3 align-items-center"<"col-md-6"l><"col-md-6 text-md-end text-start mt-2 mt-md-0"f>>' .
                         '<"row mb-3"<"col-12"B>>' .
                         'rt' .
                         '<"row mt-3 align-items-center"<"col-md-5 text-muted small"i><"col-md-7 d-flex justify-content-md-end justify-content-center"p>>',                
                
                'buttons'    => [
                    ['extend' => 'pdf',   'text' => '<i class="bi bi-file-earmark-pdf me-1"></i> PDF',    'className' => 'btn btn-danger shadow-sm btn-sm'],
                    ['extend' => 'excel', 'text' => '<i class="bi bi-file-earmark-excel me-1"></i> Excel', 'className' => 'btn btn-success shadow-sm btn-sm'],
                    ['extend' => 'print', 'text' => '<i class="bi bi-printer me-1"></i> Imprimir',         'className' => 'btn btn-secondary shadow-sm btn-sm'],
                    ['extend' => 'copy',  'text' => '<i class="bi bi-clipboard me-1"></i> Copiar',         'className' => 'btn btn-secondary shadow-sm btn-sm']
                ],
                
                'language'   => [
                    'processing'     => 'Procesando...',
                    'search'         => 'Buscar:',
                    'lengthMenu'     => 'Mostrar _MENU_ registros',
                    'info'           => 'Mostrando registros del _START_ al _END_ de un total de _TOTAL_ registros',
                    'infoEmpty'      => 'Mostrando registros del 0 al 0 de un total de 0 registros',
                    'infoFiltered'   => '(filtrado de un total de _MAX_ registros)',
                    'loadingRecords' => 'Cargando registros...',
                    'zeroRecords'    => 'No se encontraron resultados',
                    'emptyTable'     => 'Ningún dato disponible en esta tabla',
                    'paginate' => [
                        'first'    => '<i class="bi bi-chevron-double-left"></i>',
                        'previous' => '<i class="bi bi-chevron-left"></i>',
                        'next'     => '<i class="bi bi-chevron-right"></i>',
                        'last'     => '<i class="bi bi-chevron-double-right"></i>'
                    ]
                ]
            ]);
    }

    /**
     * Badge estándar para estatus (Activo, Inactivo, Registrada, Pendiente, Bloqueado, etc.)
     */
    protected function renderStatusBadge(string $texto, string $color = 'secondary', ?string $icono = null): string
    {
        $iconHtml = $icono ? '<i class="bi ' . e($icono) . ' me-1"></i>' : '';
        return '<span class="badge bg-' . e($color) . '-subtle text-' . e($color) . '-emphasis border border-' . e($color) . ' text-uppercase fw-bold px-3 py-2" style="font-size: 0.72rem; letter-spacing: 0.4px;">'
            . $iconHtml . e($texto) .
        '</span>';
    }

    /**
     * Badge blanco-grisáceo suave para entidades (Profesores, Cohortes, Secciones)
     */
    protected function renderEntityBadge(string $texto, string $extraClasses = ''): string
    {
        $classes = trim('badge bg-light-subtle text-dark border border-secondary-subtle shadow-sm rounded-3 px-2 py-1 ' . $extraClasses);
        return '<span class="' . $classes . '" style="font-size: 0.78rem; font-weight: 500;">'
            . e($texto) .
        '</span>';
    }

    /**
     * Badge oscuro suave para PNF y Niveles Académicos
     */
    protected function renderPnfBadge(string $texto, string $extraClasses = ''): string
    {
        $classes = trim('badge text-dark bg-dark-subtle border border-dark rounded-3 shadow-sm ' . $extraClasses);
        return '<span class="' . $classes . '" style="font-size: 0.8rem; font-weight: 500; white-space: normal;">'
            . e($texto) .
        '</span>';
    }

    /**
     * Badge suave diferenciado por género para nombres de estudiantes (M / F)
     */
    protected function renderGenderBadge(string $nombre, ?string $sexo): string
    {
        $sexoNorm = strtoupper(trim((string) $sexo));

        if ($sexoNorm === 'F') {
            $styleClasses = 'bg-danger-subtle text-danger-emphasis border border-danger';
        } elseif ($sexoNorm === 'M') {
            $styleClasses = 'bg-primary-subtle text-primary-emphasis border border-primary';
        } else {
            $styleClasses = 'bg-light-subtle text-dark border border-secondary-subtle';
        }

        return '<span class="badge ' . $styleClasses . ' shadow-sm rounded-3 px-2 py-1" style="font-size: 0.78rem; font-weight: 500; white-space: normal; text-align: left;">'
            . e($nombre) .
        '</span>';
    }
}