<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use App\Models\PeriodoAcademico;

class StorePeriodoAcademicoRequest extends FormRequest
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

        if ($this->has('numero_cohorte') && $this->numero_cohorte !== null) {
            $this->merge([
                'numero_cohorte' => Str::upper(preg_replace('/\s+/', ' ', trim((string) $this->numero_cohorte))),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'nombre_periodo'  => ['required', 'string', 'max:50', 'unique:periodos_academicos,nombre_periodo'],
            'fecha_inicio'    => ['required', 'date'],
            'fecha_fin'       => ['required', 'date', 'after:fecha_inicio'],
            'estatus_periodo' => [
                'required',
                'string',
                'max:50',
                function ($attribute, $value, $fail) {
                    if (strtolower(trim($value)) === 'activo' && PeriodoAcademico::where('estatus_periodo', 'Activo')->exists()) {
                        $fail('Ya existe un período académico activo. Debe finalizarlo antes de aperturar uno nuevo.');
                    }
                },
            ],
            'crear_cohorte'       => ['nullable', 'boolean'],
            'numero_cohorte'      => [
                'required_if:crear_cohorte,1',
                'nullable',
                'string',
                'max:20',
                'unique:cohortes,numero_cohorte',
                'regex:/^[A-Z0-9\s\-]+$/',
            ],
            'descripcion_cohorte' => ['nullable', 'string', 'max:1000'],
            'estatus_cohorte'     => ['nullable', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre_periodo.required'    => 'El nombre del período académico es obligatorio (ej. 2026-2027).',
            'nombre_periodo.unique'      => 'Ya existe un período académico registrado con ese nombre.',
            'fecha_inicio.required'      => 'La fecha de inicio es obligatoria.',
            'fecha_fin.required'         => 'La fecha de culminación es obligatoria.',
            'fecha_fin.after'            => 'La fecha de fin debe ser estrictamente posterior a la fecha de inicio.',
            'estatus_periodo.required'   => 'El estatus del período es obligatorio.',
            'numero_cohorte.required_if' => 'Debe indicar el número de cohorte si marcó la opción de aperturar una nueva cohorte.',
            'numero_cohorte.unique'      => 'Este número de cohorte ya existe en el sistema.',
            'numero_cohorte.regex'       => 'El número de cohorte debe contener únicamente letras, números y espacios.',
        ];
    }
}