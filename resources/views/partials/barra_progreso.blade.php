@php
    $porcentajeVal = min(100, max(0, (float) ($porcentaje ?? 0)));
    $porcentajeFormateado = fmod($porcentajeVal, 1) === 0.0
        ? number_format($porcentajeVal, 0)
        : number_format($porcentajeVal, 1);

    $textoUpper = \Illuminate\Support\Str::upper(trim((string) ($alertaTexto ?? 'SIN REGISTROS')));
    $esSinDatos = (bool) ($sinDatos ?? in_array($textoUpper, ['SIN DATOS', 'SIN REGISTROS'], true));

    $faltasVal = isset($faltas) ? (int) $faltas : null;
    $totalSesionesVal = isset($totalSesiones) ? (int) $totalSesiones : null;

    if ($porcentajeVal >= 25 || str_contains($colorClass ?? '', 'danger')) {
        $colorHex = '#dc3545';
        $barWidth = max(25, $porcentajeVal);
    } elseif ($porcentajeVal >= 15 || str_contains($colorClass ?? '', 'warning')) {
        $colorHex = '#e0a800';
        $barWidth = max(18, $porcentajeVal);
    } else {
        $colorHex = '#198754';
        $barWidth = $porcentajeVal === 0.0 ? 100 : max(12, $porcentajeVal);
    }
@endphp

@if($esSinDatos)
    <span class="badge bg-light text-secondary border border-secondary-subtle fw-normal px-2 py-1" style="font-size: 0.72rem;">
        Sin registros
    </span>
@else
    <div class="w-100 py-1" style="min-width: 165px;">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <span class="fw-bold text-uppercase" style="font-size: 0.7rem; letter-spacing: 0.3px; color: {{ $colorHex }};">
                <span class="d-inline-block rounded-circle me-1" style="width: 7px; height: 7px; background-color: {{ $colorHex }}; vertical-align: middle;"></span>{{ $textoUpper }}
            </span>

            <span class="fw-bold text-dark" style="font-size: 0.74rem;">
                {{ $porcentajeFormateado }}%
                @if(!is_null($faltasVal) && !is_null($totalSesionesVal) && $totalSesionesVal > 0)
                    <span class="text-muted fw-normal">({{ $faltasVal }}/{{ $totalSesionesVal }})</span>
                @endif
            </span>
        </div>

        <div class="progress" style="height: 6px; border-radius: 999px; background-color: #e9ecef;">
            <div class="progress-bar"
                 role="progressbar"
                 style="width: {{ $barWidth }}%; background-color: {{ $colorHex }}; border-radius: 999px;"
                 aria-valuenow="{{ $porcentajeVal }}"
                 aria-valuemin="0"
                 aria-valuemax="100">
            </div>
        </div>
    </div>
@endif