<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\PeriodoAcademico;

class UpdatePeriodoAcademicoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nombre_periodo')) {
            $this->merge([
                'nombre_periodo' => trim((string) $this->nombre_periodo),
            ]);
        }
    }

    public function rules(): array
    {
        $periodoRoute = $this->route('periodo');
        $id = $periodoRoute instanceof PeriodoAcademico ? $periodoRoute->getKey() : $periodoRoute;

        return [
            'nombre_periodo' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('periodos_academicos', 'nombre_periodo')->ignore($id, 'id_periodo'),
            ],
            'fecha_inicio'    => ['sometimes', 'required', 'date'],
            'fecha_fin'       => ['sometimes', 'required', 'date', 'after:fecha_inicio'],
            'estatus_periodo' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                function ($attribute, $value, $fail) use ($id) {
                    if (strtolower(trim($value)) === 'activo' && PeriodoAcademico::where('estatus_periodo', 'Activo')->where('id_periodo', '!=', $id)->exists()) {
                        $fail('Ya existe otro período académico activo. Debe finalizarlo antes de activar este.');
                    }
                },
            ]
        ];
    }

    public function messages(): array
    {
        return [
            'nombre_periodo.required' => 'El nombre del período académico es obligatorio.',
            'nombre_periodo.unique'   => 'Ya existe otro período académico con ese nombre.',
            'fecha_fin.after'         => 'La fecha de fin debe ser estrictamente posterior a la fecha de inicio.',
        ];
    }
}