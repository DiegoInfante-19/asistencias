<?php

namespace App\Http\Requests;

use App\Models\PeriodoReceso;
use App\Models\Seccion;
use App\Models\Sesion;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;

class StoreSesionMasivaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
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
                        $fail('No se pueden programar sesiones en secciones inactivas.');
                        return;
                    }

                    $periodo = $seccion->periodoAcademico;
                    if (!$periodo || !$periodo->fecha_inicio || !$periodo->fecha_fin) {
                        $fail('La sección no tiene un período académico válido asignado.');
                        return;
                    }

                    if (!in_array(strtolower(trim((string) $periodo->estatus_periodo)), ['activo', 'activa'])) {
                        $fail('El período académico de la sección no se encuentra activo.');
                    }
                },
            ],
            'modo_generacion' => [
                'required',
                'in:periodo,meses',
                function ($attribute, $value, $fail) {
                    $idSeccion = $this->input('id_seccion');
                    if (!$idSeccion) {
                        return;
                    }

                    $seccion = Seccion::with('periodoAcademico')->find($idSeccion);
                    $periodo = $seccion?->periodoAcademico;
                    if (!$periodo || !$periodo->fecha_inicio || !$periodo->fecha_fin) {
                        return;
                    }

                    // Bloqueo de regeneración completa si ya existen sesiones activas en el período
                    if ($value === 'periodo') {
                        $yaTieneSesiones = Sesion::where('id_seccion', $seccion->id_seccion)
                            ->whereBetween(DB::raw('DATE(fecha_sesion)'), [
                                Carbon::parse($periodo->fecha_inicio)->toDateString(),
                                Carbon::parse($periodo->fecha_fin)->toDateString(),
                            ])
                            ->exists();

                        if ($yaTieneSesiones) {
                            $fail('Esta sección ya posee sesiones generadas en el período académico actual. Para evitar duplicados, utilice la opción "Meses Específicos" para completar meses sin programar o programe clases individuales.');
                        }
                    }
                },
            ],
            'meses' => [
                'required_if:modo_generacion,meses',
                'array',
                function ($attribute, $value, $fail) {
                    if ($this->input('modo_generacion') !== 'meses' || !is_array($value)) {
                        return;
                    }

                    $idSeccion = $this->input('id_seccion');
                    $seccion = $idSeccion ? Seccion::with('periodoAcademico')->find($idSeccion) : null;
                    $periodo = $seccion?->periodoAcademico;

                    if (!$periodo || !$periodo->fecha_inicio || !$periodo->fecha_fin) {
                        return;
                    }

                    $inicioPeriodo = Carbon::parse($periodo->fecha_inicio)->startOfDay();
                    $finPeriodo = Carbon::parse($periodo->fecha_fin)->endOfDay();
                    $mesInicioPeriodo = $inicioPeriodo->format('Y-m');
                    $mesFinPeriodo = $finPeriodo->format('Y-m');

                    // 1. Verificar que todos los meses seleccionados pertenezcan al lapso del período
                    foreach ($value as $anioMes) {
                        if (!preg_match('/^\d{4}-\d{2}$/', (string) $anioMes)) {
                            continue;
                        }
                        if ($anioMes < $mesInicioPeriodo || $anioMes > $mesFinPeriodo) {
                            $fail("El mes {$anioMes} está fuera del rango del período académico ({$mesInicioPeriodo} a {$mesFinPeriodo}).");
                            return;
                        }
                    }

                    // 2. Verificar que exista al menos un miércoles hábil sin programar en los meses elegidos
                    $omitirPasadas = $this->boolean('omitir_pasadas');
                    $hoy = Carbon::today()->toDateString();

                    $recesos = PeriodoReceso::where('suspension_actividades', 1)->get();
                    $sesionesExistentes = Sesion::where('id_seccion', $seccion->id_seccion)
                        ->pluck('fecha_sesion')
                        ->map(fn($f) => Carbon::parse($f)->toDateString())
                        ->toArray();

                    $hayDisponibles = false;

                    foreach (array_unique($value) as $anioMes) {
                        if (!preg_match('/^\d{4}-\d{2}$/', (string) $anioMes)) {
                            continue;
                        }

                        $inicioMes = Carbon::parse($anioMes . '-01')->startOfMonth()->startOfDay();
                        $finMes = $inicioMes->copy()->endOfMonth()->endOfDay();

                        if ($inicioMes->lt($inicioPeriodo)) {
                            $inicioMes = $inicioPeriodo->copy();
                        }
                        if ($finMes->gt($finPeriodo)) {
                            $finMes = $finPeriodo->copy();
                        }

                        $cursor = $inicioMes->copy();
                        while ($cursor->lte($finMes)) {
                            if ($cursor->dayOfWeek === Carbon::WEDNESDAY) {
                                $fechaStr = $cursor->toDateString();

                                if ($omitirPasadas && $fechaStr < $hoy) {
                                    $cursor->addDay();
                                    continue;
                                }

                                if (in_array($fechaStr, $sesionesExistentes)) {
                                    $cursor->addDay();
                                    continue;
                                }

                                $caeEnReceso = $recesos->contains(function ($receso) use ($fechaStr) {
                                    $inicioR = Carbon::parse($receso->fecha_inicio_periodo_receso)->toDateString();
                                    $finR = Carbon::parse($receso->fecha_fin_periodo_receso)->toDateString();
                                    return $fechaStr >= $inicioR && $fechaStr <= $finR;
                                });

                                if (!$caeEnReceso) {
                                    $hayDisponibles = true;
                                    break 2;
                                }
                            }
                            $cursor->addDay();
                        }
                    }

                    if (!$hayDisponibles) {
                        $fail('Todos los días miércoles hábiles de los meses seleccionados ya están programados, son días de receso o fechas pasadas.');
                    }
                },
            ],
            'meses.*' => [
                'string',
                'regex:/^\d{4}-\d{2}$/'
            ],
            'omitir_pasadas' => [
                'nullable',
                'boolean'
            ],
            'observacion_generacion' => [
                'nullable',
                'string',
                'max:500'
            ]
        ];
    }

    public function messages(): array
    {
        return [
            'id_seccion.required'      => 'Debe especificar una sección válida.',
            'modo_generacion.required' => 'Debe seleccionar un modo de generación.',
            'meses.required_if'        => 'Debe seleccionar al menos un mes para la generación.'
        ];
    }

    /**
     * Garantiza que en AJAX las fallas de validación devuelvan respuesta JSON en lugar de redirección HTML.
     */
    protected function failedValidation(Validator $validator)
    {
        if ($this->expectsJson() || $this->ajax()) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'Existen errores de validación en los datos enviados.',
                'errors'  => $validator->errors()
            ], 422));
        }

        parent::failedValidation($validator);
    }
}