<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class StoreInscripcionSeccionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_personas' => [
                'required',
                'exists:personas,id_personas',
                // REGLA 1: Impedir doble inscripción activa en el sistema
                function ($attribute, $value, $fail) {
                    if (request()->input('estatus_inscripcion') === 'Activo') {
                        $inscripcionActiva = DB::table('inscripciones_secciones')
                            ->where('id_personas', $value)
                            ->where('estatus_inscripcion', 'Activo')
                            ->whereNull('deleted_at')
                            ->exists();

                        if ($inscripcionActiva) {
                            $fail('El estudiante ya cuenta con una matrícula activa en otra sección. Debe retirarlo de su sección actual antes de registrar una nueva.');
                        }
                    }
                },
            ],
            'id_seccion' => [
                'required',
                'integer',
                'exists:secciones,id_seccion',
            ],
            'fecha_inscripcion'   => ['required', 'date'],
            'estatus_inscripcion' => ['required', 'string', 'in:Activo,Retirado,Finalizado'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->has('id_personas') || $validator->errors()->has('id_seccion')) {
                return;
            }

            $idPersona = $this->input('id_personas');
            $idSeccionRequerida = $this->input('id_seccion');

            // 1. Obtener todos los PNF activos en los expedientes del estudiante
            $pnfsEstudiante = DB::table('titulacion_personas')
                ->where('id_personas', $idPersona)
                ->whereNull('deleted_at')
                ->pluck('id_pnf')
                ->filter()
                ->unique()
                ->toArray();

            if (empty($pnfsEstudiante)) {
                $validator->errors()->add(
                    'id_seccion',
                    'Bloqueo de seguridad: El estudiante no tiene un expediente académico configurado.'
                );
                return;
            }

            // 2. Verificar en la tabla pivote pnf_seccion si la sección admite al menos uno de sus PNF
            $admitePnf = DB::table('pnf_seccion')
                ->where('id_seccion', $idSeccionRequerida)
                ->whereIn('id_pnf', $pnfsEstudiante)
                ->exists();

            if (!$admitePnf) {
                $validator->errors()->add(
                    'id_seccion',
                    'Inconsistencia lógica: La sección seleccionada no admite ninguno de los PNF registrados en el expediente del estudiante.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'id_personas.required'         => 'Debe seleccionar un participante.',
            'id_personas.exists'           => 'El participante seleccionado no existe en el sistema.',
            'id_seccion.required'          => 'Debe seleccionar una sección académica.',
            'id_seccion.exists'            => 'La sección seleccionada no es válida.',
            'fecha_inscripcion.required'   => 'La fecha de inscripción es obligatoria.',
            'fecha_inscripcion.date'       => 'Formato de fecha inválido.',
            'estatus_inscripcion.required' => 'El estatus de la inscripción es obligatorio.',
            'estatus_inscripcion.in'       => 'El estatus debe ser Activo, Retirado o Finalizado.',
        ];
    }
}