<?php

namespace App\Http\Controllers;

use App\Models\Pnf;
use App\Models\Titulo;
use App\Models\Empresa;
use App\Models\TituloPnf;
use App\Models\EmpresaPnf;
use App\DataTables\PnfsDataTable;
use App\Http\Requests\StorePnfRequest;
use App\Http\Requests\UpdatePnfRequest;
use App\Http\Requests\VincularTituloPnfRequest;
use App\Http\Requests\UpdateTituloPnfRequest;
use App\Http\Requests\VincularEmpresaPnfRequest;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use App\Services\Analytics\AttendanceHierarchyService;

class PnfController extends Controller
{
    public function index(PnfsDataTable $dataTable, AttendanceHierarchyService $hierarchyService, Request $request)
    {
        if ($request->ajax() && $request->has('get_jerarquia')) {
            return response()->json([
                'jerarquia' => $hierarchyService->obtenerJerarquiaPnfEmpresas($request)
            ]);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return $dataTable->ajax();
        }

        $cohortes  = \App\Models\Cohorte::orderBy('numero_cohorte')->get();
        $pnfs      = Pnf::where('vigencia_pnf', true)->orderBy('nombre_pnf')->get();
        $empresas  = \App\Models\Empresa::orderBy('nombre_empresa')->get();
        $periodos  = \App\Models\PeriodoAcademico::with('cohortesIniciadas')->orderBy('fecha_inicio', 'desc')->get();
        $secciones = \App\Models\Seccion::activasParaAsignacion()->orderBy('nombre_seccion')->get();

        $jerarquiaPnf = $hierarchyService->obtenerJerarquiaPnfEmpresas($request);

        return $dataTable->render('pnfs.index', compact('cohortes', 'pnfs', 'empresas', 'periodos', 'secciones', 'jerarquiaPnf'));
    }

    public function store(StorePnfRequest $request)
    {
        Pnf::create($request->validated());

        return redirect()->route('pnfs.index')
            ->with('success', 'PNF registrado correctamente.');
    }

    public function update(UpdatePnfRequest $request, $id)
    {
        $pnf = Pnf::findOrFail($id);
        $pnf->update($request->validated());

        if ($request->has('origen') && $request->origen == 'update_pnf_show') {
            return redirect()->route('pnfs.show', $id)
                ->with('success', 'PNF actualizado correctamente.');
        }

        return redirect()->route('pnfs.index')
            ->with('success', 'PNF actualizado correctamente.');
    }

    public function destroy($id)
    {
        try {
            $pnf = Pnf::findOrFail($id);
            $pnf->delete();

            return redirect()->route('pnfs.index')
                ->with('success', 'PNF eliminado correctamente.');
        } catch (QueryException $e) {
            return redirect()->route('pnfs.index')
                ->with('error', 'No se puede eliminar este PNF porque tiene acreditaciones, profesores o empresas vinculadas.');
        }
    }

    public function show($id)
    {
        $pnf = Pnf::with([
            'titulosPnf.titulo',
            'empresasPnf.empresa'
        ])->findOrFail($id);

        $catalogoTitulos = Titulo::orderBy('nombre_titulo_base', 'asc')->get();
        $catalogoEmpresas = Empresa::orderBy('nombre_empresa', 'asc')->get();

        return view('pnfs.show', compact('pnf', 'catalogoTitulos', 'catalogoEmpresas'));
    }

    public function vincularTitulo(VincularTituloPnfRequest $request, $id)
    {
        try {
            $datos = $request->validated();
            $datos['id_pnf'] = $id;

            TituloPnf::create($datos);

            return redirect()->route('pnfs.show', $id)
                ->with('success', 'Título vinculado correctamente al PNF.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Ocurrió un error al vincular el título: ' . $e->getMessage());
        }
    }

    public function actualizarTitulo(UpdateTituloPnfRequest $request, $id_titulos_pnf)
    {
        try {
            $vinculo = TituloPnf::findOrFail($id_titulos_pnf);
            $vinculo->update($request->validated());

            return redirect()->back()
                ->with('success', 'Configuración del título actualizada correctamente.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Ocurrió un error al actualizar el título: ' . $e->getMessage());
        }
    }

    public function desvincularTitulo($id_titulos_pnf)
    {
        try {
            $vinculo = TituloPnf::findOrFail($id_titulos_pnf);
            $vinculo->delete();

            return redirect()->back()->with('success', 'Título retirado exitosamente del catálogo activo.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Ocurrió un error al intentar retirar el título: ' . $e->getMessage());
        }
    }

    public function vincularEmpresa(VincularEmpresaPnfRequest $request, $id)
    {
        try {
            EmpresaPnf::create([
                'id_pnf'                  => $id,
                'id_empresa'              => $request->id_empresa,
                'tipo_relacion'           => $request->tipo_relacion,
                'observacion_empresa_pnf' => $request->observacion_empresa_pnf
            ]);

            return redirect()->route('pnfs.show', $id)
                ->with('success', 'Empresa aliada registrada correctamente.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Ocurrió un error al vincular la empresa: ' . $e->getMessage());
        }
    }

    public function desvincularEmpresa($id_empresa_pnf)
    {
        try {
            $vinculo = EmpresaPnf::findOrFail($id_empresa_pnf);
            $vinculo->delete();

            return redirect()->back()->with('success', 'Empresa desvinculada exitosamente.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'No se pudo retirar la empresa por restricciones del sistema.');
        }
    }
}