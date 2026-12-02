<?php

namespace App\Http\Controllers;

use App\Models\Cohorte;
use App\DataTables\CohortesDataTable;
use App\Http\Requests\StoreCohorteRequest;
use App\Http\Requests\UpdateCohorteRequest;
use Illuminate\Database\QueryException;

class CohorteController extends Controller
{
    public function index(CohortesDataTable $dataTable)
    {
        if (request()->ajax() || request()->wantsJson()) {
            return $dataTable->ajax();
        }

        return redirect()->route('estructura.index');
    }

    public function store(StoreCohorteRequest $request)
    {
        try {
            $cohorte = Cohorte::create([
                'id_periodo_inicio'   => $request->id_periodo_inicio,
                'numero_cohorte'      => $request->numero_cohorte,
                'descripcion_cohorte' => $request->descripcion_cohorte,
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Cohorte registrada correctamente.',
                    'data'    => $cohorte,
                ]);
            }

            return redirect()->route('estructura.index')
                ->with('success', 'Cohorte registrada correctamente.');
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ocurrió un error al registrar la cohorte: ' . $e->getMessage(),
                ], 422);
            }

            return redirect()->back()
                ->withInput()
                ->with('error', 'Ocurrió un error al registrar la cohorte: ' . $e->getMessage());
        }
    }

    public function update(UpdateCohorteRequest $request, $id)
    {
        try {
            $cohorte = Cohorte::findOrFail($id);

            $cohorte->update([
                'id_periodo_inicio'   => $request->id_periodo_inicio,
                'numero_cohorte'      => $request->numero_cohorte,
                'descripcion_cohorte' => $request->descripcion_cohorte,
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Cohorte actualizada correctamente.',
                ]);
            }

            return redirect()->route('estructura.index')
                ->with('success', 'Cohorte actualizada correctamente.');
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ocurrió un error al actualizar la cohorte: ' . $e->getMessage(),
                ], 422);
            }

            return redirect()->back()
                ->withInput()
                ->with('error', 'Ocurrió un error al actualizar la cohorte: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $cohorte = Cohorte::findOrFail($id);

            if ($cohorte->personas()->exists()) {
                return redirect()->route('estructura.index')
                    ->with('error', 'No se puede eliminar esta cohorte porque tiene estudiantes registrados.');
            }

            $cohorte->delete();

            return redirect()->route('estructura.index')
                ->with('success', 'Sello de cohorte eliminado correctamente.');
        } catch (QueryException $e) {
            return redirect()->route('estructura.index')
                ->with('error', 'No se puede eliminar este sello de cohorte porque tiene registros vinculados.');
        }
    }
}