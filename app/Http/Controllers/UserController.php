<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Role;
use App\Models\Pnf;
use App\Models\Seccion;
use App\Models\Profesor;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\DataTables\UsersDataTable;
use App\Http\Requests\UserStoreRequest;
use App\Http\Requests\UserUpdateRequest;
use App\Http\Requests\AsignarPnfRequest;

class UserController extends Controller
{
    public function index(UsersDataTable $dataTable)
    {
        if (request()->ajax() || request()->wantsJson()) {
            return $dataTable->ajax();
        }

        $roles = Role::all();
        $pnfs = Pnf::orderBy('nombre_pnf')->get();
        $secciones = Seccion::orderBy('nombre_seccion')->get();

        return $dataTable->render('profesores.index', compact('roles', 'pnfs', 'secciones'));
    }

    public function create()
    {
        $roles = auth()->user()->isAdmin()
            ? Role::all()
            : Role::where('id_rol', User::ROLE_PROFESOR)->get();

        return view('usuarios.create', compact('roles'));
    }

    public function store(UserStoreRequest $request)
    {
        $datos = $request->validated();
        $esAdmin = auth()->user()->isAdmin();
        $rolAsignado = $esAdmin ? (int) $datos['id_rol'] : User::ROLE_PROFESOR;

        $user = DB::transaction(function () use ($datos, $rolAsignado) {
            return User::create([
                'name_users'      => $datos['name_users'],
                'last_name_users' => $datos['last_name_users'],
                'cedula_users'    => $datos['cedula_users'],
                'email_users'     => $datos['email_users'],
                'username'        => $datos['username'],
                'phone_users'     => $datos['phone_users'] ?? null,
                'status_users'    => 'Activo',
                'id_rol'          => $rolAsignado,
                'password_users'  => Hash::make($datos['password']),
            ]);
        });

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'El profesor ha sido registrado desde el panel exitosamente.',
                'user'    => $user
            ]);
        }

        if ($request->has('origen') && $request->origen === 'modal') {
            return redirect()->back()->with('success', 'El registro se ha completado exitosamente.');
        }

        return redirect()->route('usuarios.index')->with('success', 'Usuario creado correctamente.');
    }

    public function update(UserUpdateRequest $request, $id)
    {
        $user = User::where('id_users', $id)->firstOrFail();
        $esAdmin = auth()->user()->isAdmin();

        if (!$esAdmin && (int) $user->id_rol !== User::ROLE_PROFESOR) {
            return redirect()->back()->with('error', 'No tienes autorización para modificar este tipo de usuario.');
        }

        $datos = $request->validated();
        $rolFinal = $esAdmin ? (int) $datos['id_rol'] : (int) $user->id_rol;

        $user->update([
            'username'        => $datos['username'],
            'name_users'      => $datos['name_users'],
            'last_name_users' => $datos['last_name_users'],
            'cedula_users'    => $datos['cedula_users'],
            'email_users'     => $datos['email_users'],
            'phone_users'     => $datos['phone_users'] ?? null,
            'status_users'    => $datos['status_users'],
            'id_rol'          => $rolFinal,
        ]);

        return redirect()->back()->with('success', 'Los datos del usuario han sido actualizados correctamente.');
    }

    public function destroy($id)
    {
        $user = User::with('profesor.sesiones', 'profesor.secciones')->where('id_users', $id)->firstOrFail();

        if (auth()->user()->id_users === $user->id_users) {
            return redirect()->back()->with('error', 'No puedes eliminar tu propia cuenta mientras estás en sesión.');
        }

        if (!auth()->user()->isAdmin() && (int) $user->id_rol !== User::ROLE_PROFESOR) {
            return redirect()->back()->with('error', 'No tienes autorización para eliminar este tipo de usuario.');
        }

        if ($user->profesor) {
            $sesionesConSeccion = DB::table('sesiones')
                ->join('secciones', 'sesiones.id_seccion', '=', 'secciones.id_seccion')
                ->where('sesiones.id_profesor', $user->profesor->id_profesor)
                ->select('secciones.nombre_seccion')
                ->distinct()
                ->pluck('nombre_seccion')
                ->toArray();

            if (!empty($sesionesConSeccion)) {
                $nombresSecciones = implode(', ', $sesionesConSeccion);
                return redirect()->back()->with('error', 'No se puede eliminar este profesor porque tiene sesiones de clases registradas con a la(s) sección(es): [' . $nombresSecciones . '].');
            }
        }

        try {
            DB::beginTransaction();

            if ($user->profesor) {
                $user->profesor->secciones()->detach();
                $user->profesor->delete();
            }

            $user->delete();

            DB::commit();
            return redirect()->back()->with('success', 'El usuario y su asignación de profesor han sido eliminados del sistema exitosamente.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Ocurrió un error al intentar eliminar el registro: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $user = User::with([
            'rol',
            'profesor.pnf',
            'profesor.secciones.periodoAcademico.cohortesIniciadas',
            'profesor.secciones.pnfs',
            'profesor.secciones.inscripciones.persona.cohorte',
            'profesor.secciones.inscripciones.persona.empresaPersona.empresa'
        ])->findOrFail($id);

        $pnfs = collect();
        $seccionesDisponibles = collect();

        if ($user->isProfesor()) {
            $pnfs = Pnf::where('vigencia_pnf', true)->orderBy('nombre_pnf', 'asc')->get();

            if ($user->profesor && $user->profesor->id_pnf && $user->profesor->nivel_asignado) {
                $seccionesDisponibles = \App\Models\Seccion::with(['periodoAcademico.cohortesIniciadas', 'pnfs'])
                    ->porPnf($user->profesor->id_pnf)
                    ->activasParaAsignacion()
                    ->get()
                    ->map(function ($seccion) {
                        $seccion->nombre_seccion_formateado = $seccion->nombre_completo_select;
                        return $seccion;
                    });
            }
        }

        return view('profesores.show', compact('user', 'pnfs', 'seccionesDisponibles'));
    }

    public function cambiarPassword(Request $request, $id)
    {
        $usuarioAEditar = User::findOrFail($id);
        $usuarioAutenticado = auth()->user();

        if ((int) $usuarioAEditar->id_rol === User::ROLE_ADMINISTRADOR && !$usuarioAutenticado->isAdmin()) {
            return redirect()->back()->with('error', 'No tienes autorización para cambiar la contraseña de un Administrador.');
        }

        $request->validate([
            'password' => [
                'required',
                'string',
                'confirmed',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&.+-])[A-Za-z\d@$!%*?&.+-]{8,64}$/'
            ]
        ], [
            'password.required' => 'La nueva contraseña es obligatoria.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password.regex' => 'Mínimo 8 caracteres: al menos una mayúscula, una minúscula, un número y un símbolo.'
        ]);

        $usuarioAEditar->update([
            'password_users' => Hash::make($request->password)
        ]);

        return redirect()->back()->with('success', 'La contraseña del usuario ha sido actualizada exitosamente.');
    }

    public function asignarPnf(AsignarPnfRequest $request, $id)
    {
        $user = User::findOrFail($id);

        if (!$user->isProfesor()) {
            return redirect()->back()
                ->with('error', 'Acción denegada: Este usuario no posee el rol de Profesor.');
        }

        $datos = $request->validated();

        Profesor::updateOrCreate(
            ['id_users' => $user->id_users],
            [
                'id_pnf'                    => $datos['id_pnf'],
                'nivel_asignado'            => $datos['nivel_asignado'],
                'fecha_asignacion_profesor' => $datos['fecha_asignacion_profesor'],
            ]
        );

        return redirect()->route('usuarios.show', $id)
            ->with('success', 'Asignación académica actualizada correctamente.');
    }

    public function asignarSeccion(Request $request, $id)
    {
        $request->validate([
            'id_seccion'  => ['required', 'integer', 'exists:secciones,id_seccion'],
            'alcance_pnf' => ['nullable', 'integer', Rule::in([Seccion::ALCANCE_TODOS_PNF, Seccion::ALCANCE_SOLO_PNF_ASIGNADO])],
        ]);

        $user = User::with('profesor')->findOrFail($id);

        if (!$user->profesor) {
            return redirect()->back()->with('error', 'Debe configurar el PNF del profesor antes de asignarle secciones.');
        }

        $alcance = (int) $request->input('alcance_pnf', Seccion::ALCANCE_TODOS_PNF);

        $user->profesor->secciones()->syncWithoutDetaching([
            $request->id_seccion => ['alcance_pnf' => $alcance],
        ]);

        return redirect()->back()->with('success', 'Sección académica asignada exitosamente a la carga del profesor.');
    }

    public function removerSeccion($id_usuario, $id_seccion)
    {
        $user = User::with('profesor')->findOrFail($id_usuario);

        if ($user->profesor) {
            $user->profesor->secciones()->detach($id_seccion);
        }

        return redirect()->back()->with('success', 'La sección ha sido removida de la carga del profesor.');
    }
}