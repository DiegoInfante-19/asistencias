<?php

namespace App\Http\Requests;

use App\Models\Seccion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class StoreSesionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation()
    {
        // Si es una actualización (PUT/PATCH) y no viene id_seccion, inyectamos la sección actual de la sesión
        if (($this->isMethod('put') || $this->isMethod('patch')) && !$this->has('id_seccion')) {
            $idSesionActual = $this->route('sesione') ?? $this->route('sesion');
            if ($idSesionActual) {
                $sesion = DB::table('sesiones')->where('id_sesiones', $idSesionActual)->first();
                if ($sesion) {
                    $this->merge(['id_seccion' => $sesion->id_seccion]);
                }
            }
        }
    }

    public function rules(): array
    {
        return [
            'id_seccion' => [
                'required',
                'exists:secciones,id_seccion',
                function ($attribute, $value, $fail) {
                    $seccion = Seccion::with('periodoAcademico')->find($value);
                    if (!$seccion) {
                        return;
                    }

                    if (!$seccion->estaActiva()) {
                        $fail('No se pueden programar o modificar sesiones en una sección inactiva.');
                        return;
                    }

                    $periodo = $seccion->periodoAcademico;
                    if (!$periodo || !in_array(strtolower(trim((string) $periodo->estatus_periodo)), ['activo', 'activa'])) {
                        $fail('El período académico asociado a esta sección no se encuentra activo.');
                    }
                },
            ],
            'fecha_sesion' => [
                'required',
                'date',
                function ($attribute, $value, $fail) {
                    $fecha = Carbon::parse($value);

                    // 1. Restricción de Día de Clase: Estrictamente Miércoles (Carbon::WEDNESDAY = 3)
                    if ($fecha->dayOfWeek !== Carbon::WEDNESDAY) {
                        $fail('Las clases y sesiones solo pueden programarse y realizarse los días miércoles.');
                    }
                },
                function ($attribute, $value, $fail) {
                    // 2. Validación de Rango del Período Académico de la Sección
                    $idSeccion = $this->input('id_seccion');
                    if (!$idSeccion) {
                        return;
                    }

                    $seccion = Seccion::with('periodoAcademico')->find($idSeccion);
                    $periodo = $seccion?->periodoAcademico;

                    if (!$periodo || !$periodo->fecha_inicio || !$periodo->fecha_fin) {
                        $fail('La sección no tiene un período académico con fechas válidas asignado.');
                        return;
                    }

                    $fechaSoloDia = Carbon::parse($value)->startOfDay();
                    $inicioPeriodo = Carbon::parse($periodo->fecha_inicio)->startOfDay();
                    $finPeriodo = Carbon::parse($periodo->fecha_fin)->startOfDay();

                    if ($fechaSoloDia->lt($inicioPeriodo) || $fechaSoloDia->gt($finPeriodo)) {
                        $fail("La fecha seleccionada está fuera del lapso del período académico ({$inicioPeriodo->format('d/m/Y')} al {$finPeriodo->format('d/m/Y')}).");
                    }
                },
                function ($attribute, $value, $fail) {
                    // 3. Validación de Feriados y Periodos de Receso con suspensión de actividades
                    $recesoOcupado = DB::table('periodo_recesos')
                        ->where('suspension_actividades', 1)
                        ->whereDate('fecha_inicio_periodo_receso', '<=', $value)
                        ->whereDate('fecha_fin_periodo_receso', '>=', $value)
                        ->first();

                    if ($recesoOcupado) {
                        $fail("El día seleccionado es feriado o periodo sin actividades por el motivo: {$recesoOcupado->nombre_periodo_receso}");
                    }
                },
                function ($attribute, $value, $fail) {
                    // 4. Prevención de Doble Sesión activa por sección y fecha
                    $idSeccion = $this->input('id_seccion');
                    if ($idSeccion) {
                        $fechaSoloDia = Carbon::parse($value)->toDateString();

                        $query = DB::table('sesiones')
                            ->where('id_seccion', $idSeccion)
                            ->whereDate('fecha_sesion', '=', $fechaSoloDia)
                            ->whereNull('deleted_at');

                        // Si es actualización, excluimos la sesión actual
                        if ($this->isMethod('put') || $this->isMethod('patch')) {
                            $idSesionActual = $this->route('sesione') ?? $this->route('sesion');
                            if ($idSesionActual) {
                                $query->where('id_sesiones', '!=', $idSesionActual);
                            }
                        }

                        if ($query->exists()) {
                            $fail('Ya existe una sesión de clase registrada para esta sección en la fecha seleccionada.');
                        }
                    }
                }
            ],
            'observacion_sesion' => [
                'nullable',
                'string',
                'max:1000'
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'id_seccion.required'    => 'Debe seleccionar una sección académica obligatoria.',
            'id_seccion.exists'      => 'La sección seleccionada no es válida en el sistema.',
            'fecha_sesion.required'  => 'La fecha de la sesión es obligatoria.',
            'fecha_sesion.date'      => 'El formato de fecha no es válido.',
            'observacion_sesion.max' => 'Las observaciones no pueden exceder los 1000 caracteres.',
        ];
    }
}