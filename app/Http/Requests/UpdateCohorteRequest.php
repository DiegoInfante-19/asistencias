<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Models\Cohorte;

class UpdateCohorteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('numero_cohorte')) {
            $this->merge([
                'numero_cohorte' => Str::upper(preg_replace('/\s+/', ' ', trim((string) $this->numero_cohorte))),
            ]);
        }

        if ($this->has('id_periodo_inicio') && $this->id_periodo_inicio === '') {
            $this->merge(['id_periodo_inicio' => null]);
        }
    }

    public function rules(): array
    {
        $cohorteRoute = $this->route('cohorte');
        $id = $cohorteRoute instanceof Cohorte ? $cohorteRoute->id_cohortes : $cohorteRoute;

        return [
            'id_periodo_inicio' => [
                'nullable',
                'integer',
                'exists:periodos_academicos,id_periodo',
            ],
            'numero_cohorte' => [
                'required',
                'string',
                'max:20',
                Rule::unique('cohortes', 'numero_cohorte')->ignore($id, 'id_cohortes'),
                'regex:/^[A-Z0-9\s\-]+$/',
            ],
            'descripcion_cohorte' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'id_periodo_inicio.exists' => 'El período académico de inicio seleccionado no es válido.',
            'numero_cohorte.required'  => 'El número de cohorte es obligatorio.',
            'numero_cohorte.unique'    => 'Este número de cohorte ya existe.',
            'numero_cohorte.regex'     => 'El número de cohorte debe contener únicamente letras, números y espacios.',
        ];
    }
}