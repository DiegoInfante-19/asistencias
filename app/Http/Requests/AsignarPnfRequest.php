<?php

namespace App\Http\Requests;

use App\Enums\NivelAcademico;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AsignarPnfRequest extends FormRequest
{
    /**
     * Determina si el usuario está autorizado a realizar esta petición.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Obtiene las reglas de validación que se aplicarán a la petición.
     */
    public function rules(): array
    {
        return [
            'id_pnf' => [
                'required',
                'exists:pnfs,id_pnf'
            ],
            'nivel_asignado' => [
                'required',
                Rule::enum(NivelAcademico::class)
            ],
            'fecha_asignacion_profesor' => [
                'required',
                'date'
            ],
        ];
    }

    /**
     * Personaliza los mensajes de error para mostrarlos de forma amistosa en la vista.
     */
    public function messages(): array
    {
        return [
            'id_pnf.required' => 'Debe seleccionar un Programa Nacional de Formación (PNF).',
            'id_pnf.exists'   => 'El PNF seleccionado no es válido o no está registrado en el sistema.',

            'nivel_asignado.required' => 'Debe seleccionar el nivel académico asignado (TSU, Ingeniería o Mixto).',
            'nivel_asignado.Illuminate\Validation\Rules\Enum' => 'El nivel académico seleccionado no es válido.',

            'fecha_asignacion_profesor.required' => 'La fecha de asignación académica es obligatoria.',
            'fecha_asignacion_profesor.date'     => 'El formato de la fecha de asignación no es válido.',
        ];
    }
}