@php
    $initials = \Illuminate\Support\Str::of($clinic['name'])->explode(' ')->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    $validityDays = (int) $plan->start_date->diffInDays($plan->end_date) + 1;
    $targets = [
        'calories' => $plan->target_calories,
        'protein_g' => $plan->target_protein_g,
        'carbs_g' => $plan->target_carbs_g,
        'fat_g' => $plan->target_fat_g,
    ];
    $nutrients = [
        'calories' => ['Energía', 'kcal', 0],
        'protein_g' => ['Proteína', 'g', 1],
        'carbs_g' => ['Carbohidratos', 'g', 1],
        'fat_g' => ['Grasa', 'g', 1],
    ];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $plan->title }} · {{ $clinic['name'] }}</title>
    <style>
        @page {
            margin: 32px 36px 42px 36px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9.5px;
            color: #334155;
            line-height: 1.45;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        td, th {
            vertical-align: top;
        }

        .header-table td {
            vertical-align: middle;
        }

        .logo-box {
            width: 64px;
            height: 64px;
            border-radius: 14px;
            background-color: #158244;
            color: #ffffff;
            font-size: 22px;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
        }

        .logo-img {
            max-height: 62px;
            max-width: 170px;
        }

        .clinic-name {
            margin: 0;
            font-size: 20px;
            font-weight: bold;
            color: #0f172a;
            letter-spacing: -0.2px;
        }

        .clinic-tagline {
            margin: 2px 0 0 0;
            font-size: 9.5px;
            font-weight: bold;
            color: #158244;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }

        .clinic-meta {
            margin: 5px 0 0 0;
            font-size: 8.5px;
            color: #64748b;
        }

        .title-bar {
            margin-top: 18px;
            padding: 11px 16px;
            background-color: #158244;
            border-radius: 10px;
            color: #ffffff;
        }

        .title-bar h1 {
            margin: 0;
            font-size: 15px;
            font-weight: bold;
            letter-spacing: 0.1px;
        }

        .title-bar p {
            margin: 3px 0 0 0;
            font-size: 9px;
            color: #d1fae5;
        }

        .section-title {
            margin: 18px 0 7px 0;
            font-size: 10.5px;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.7px;
        }

        .info-box {
            margin-top: 14px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background-color: #f8fafc;
        }

        .info-table td {
            padding: 7px 12px;
            border-bottom: 1px solid #eef2f6;
            font-size: 9px;
        }

        .info-table tr:last-child td {
            border-bottom: 0;
        }

        .info-label {
            width: 15%;
            color: #64748b;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding-top: 8px !important;
        }

        .info-value {
            width: 35%;
            color: #0f172a;
            font-weight: bold;
        }

        .validity-box {
            margin-top: 10px;
            padding: 9px 14px;
            border: 1px solid #bbf7d3;
            border-radius: 10px;
            background-color: #f0fdf6;
            color: #145531;
            font-size: 9px;
        }

        .validity-box strong {
            color: #0f172a;
        }

        .targets-table {
            margin-top: 6px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
        }

        .targets-table th {
            padding: 6px 10px;
            background-color: #f1f5f9;
            color: #475569;
            font-size: 8px;
            font-weight: bold;
            text-align: left;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .targets-table td {
            padding: 6px 10px;
            border-top: 1px solid #eef2f6;
            font-size: 9px;
            color: #0f172a;
        }

        .targets-table tr:first-child th:first-child {
            border-top-left-radius: 10px;
        }

        .day-block {
            margin-top: 16px;
        }

        .day-header {
            padding: 7px 12px;
            background-color: #0f172a;
            border-radius: 8px;
            color: #ffffff;
        }

        .day-header .day-name {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }

        .day-header .day-totals {
            font-size: 8.5px;
            color: #cbd5e1;
            text-align: right;
        }

        .meal {
            margin-top: 8px;
            page-break-inside: avoid;
        }

        .meal-header td {
            padding: 5px 2px 4px 2px;
            border-bottom: 1.5px solid #bbf7d3;
        }

        .meal-name {
            font-size: 9.5px;
            font-weight: bold;
            color: #158244;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .meal-kcal {
            font-size: 8.5px;
            font-weight: bold;
            color: #475569;
            text-align: right;
        }

        .foods-table th {
            padding: 4px 6px;
            background-color: #f8fafc;
            color: #64748b;
            font-size: 7.5px;
            font-weight: bold;
            text-align: left;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            border-bottom: 1px solid #e2e8f0;
        }

        .foods-table td {
            padding: 4.5px 6px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 8.8px;
            color: #334155;
        }

        .foods-table .food-name {
            font-weight: bold;
            color: #0f172a;
        }

        .foods-table .muted {
            color: #64748b;
            font-size: 8.3px;
        }

        .right {
            text-align: right !important;
            white-space: nowrap;
        }

        .nowrap {
            white-space: nowrap;
        }

        .note-box {
            margin-top: 14px;
            padding: 10px 13px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background-color: #f8fafc;
            page-break-inside: avoid;
        }

        .note-box .note-title {
            margin: 0 0 4px 0;
            font-size: 9.5px;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .note-box p {
            margin: 0;
            font-size: 9px;
            color: #334155;
            line-height: 1.55;
        }

        .disclaimer {
            margin-top: 16px;
            padding: 10px 13px;
            border: 1px solid #fde68a;
            border-radius: 10px;
            background-color: #fffbeb;
            color: #78350f;
            font-size: 8.6px;
            line-height: 1.55;
            page-break-inside: avoid;
        }

        .disclaimer strong {
            color: #92400e;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            font-size: 8.2px;
        }

        .signature {
            margin-top: 22px;
            page-break-inside: avoid;
        }

        .signature td {
            width: 50%;
            vertical-align: bottom;
        }

        .signature-line {
            width: 78%;
            margin-top: 24px;
            border-top: 1px solid #94a3b8;
            padding-top: 5px;
            font-size: 8.8px;
            font-weight: bold;
            color: #0f172a;
        }

        .signature-line span {
            display: block;
            font-size: 8px;
            font-weight: normal;
            color: #64748b;
        }

        .generated-meta {
            font-size: 8px;
            color: #64748b;
            text-align: right;
            line-height: 1.6;
        }

        .empty-day {
            margin-top: 8px;
            padding: 10px 12px;
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
            color: #64748b;
            font-size: 9px;
            text-align: center;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            @if ($clinicLogo)
                <td style="width: 185px;">
                    <img src="{{ $clinicLogo }}" alt="Logo {{ $clinic['name'] }}" class="logo-img">
                </td>
            @else
                <td style="width: 76px;">
                    <table>
                        <tr>
                            <td class="logo-box">{{ $initials ?: 'ND' }}</td>
                        </tr>
                    </table>
                </td>
            @endif
            <td style="padding-left: 12px;">
                <p class="clinic-name">{{ $clinic['name'] }}</p>
                @if ($clinic['tagline'])
                    <p class="clinic-tagline">{{ $clinic['tagline'] }}</p>
                @endif
                <p class="clinic-meta">
                    {{ $clinic['address'] }}@if ($clinic['address'] && $clinic['phone']) · @endif{{ $clinic['phone'] }}@if ($clinic['email']) · {{ $clinic['email'] }}@endif
                </p>
            </td>
        </tr>
    </table>

    <div class="title-bar">
        <h1>{{ $plan->title }}</h1>
        <p>Plan alimentario personalizado · Ciclo de {{ $plan->days_count }} {{ $plan->days_count === 1 ? 'día' : 'días' }}</p>
    </div>

    <div class="section-title">Datos del paciente</div>
    <div class="info-box">
        <table class="info-table">
            <tr>
                <td class="info-label">Paciente</td>
                <td class="info-value">{{ $patient->full_name }}</td>
                <td class="info-label">Edad / Sexo</td>
                <td class="info-value">
                    {{ $patient->age !== null ? $patient->age.' años' : 'Sin capturar' }}@if ($patient->sex_label) · {{ $patient->sex_label }}@endif
                </td>
            </tr>
            <tr>
                <td class="info-label">Teléfono</td>
                <td class="info-value">{{ $patient->phone }}</td>
                <td class="info-label">Correo</td>
                <td class="info-value">{{ $patient->email ?: 'No proporcionado' }}</td>
            </tr>
            <tr>
                <td class="info-label">Objetivo</td>
                <td class="info-value">{{ $patient->objective_label }}</td>
                <td class="info-label">Peso objetivo</td>
                <td class="info-value">{{ $patient->target_weight_kg !== null ? number_format($patient->target_weight_kg, 1).' kg' : 'No definido' }}</td>
            </tr>
        </table>
    </div>

    <div class="validity-box">
        <strong>Vigencia del plan:</strong>
        del {{ $plan->start_date->copy()->locale('es')->translatedFormat('j \d\e F \d\e Y') }}
        al {{ $plan->end_date->copy()->locale('es')->translatedFormat('j \d\e F \d\e Y') }}
        ({{ $validityDays }} {{ $validityDays === 1 ? 'día' : 'días' }}).
        @if ($patient->allergies)
            <br><strong>Alergias e intolerancias:</strong> {{ $patient->allergies }}
        @endif
    </div>

    <div class="section-title">Objetivos nutrimentales y promedio diario</div>
    <table class="targets-table">
        <thead>
            <tr>
                <th style="width: 34%;">Nutrimento</th>
                <th style="width: 22%;">Promedio del plan</th>
                <th style="width: 22%;">Objetivo</th>
                <th style="width: 22%;">Diferencia</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($nutrients as $key => [$label, $unit, $decimals])
                @php
                    $average = $averages[$key];
                    $target = $targets[$key];
                    $difference = $target !== null ? $average - $target : null;
                @endphp
                <tr>
                    <td>{{ $label }} ({{ $unit }}/día)</td>
                    <td><strong>{{ number_format($average, $decimals) }} {{ $unit }}</strong></td>
                    <td>{{ $target !== null ? number_format($target, $decimals).' '.$unit : 'Sin definir' }}</td>
                    <td>
                        @if ($difference !== null)
                            {{ $difference > 0 ? '+' : '' }}{{ number_format($difference, $decimals) }} {{ $unit }}
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="section-title">Menú del plan</div>

    @foreach ($days as $day)
        @php $dayMeals = collect($day['meals'])->filter(fn (array $meal): bool => $meal['items']->isNotEmpty()); @endphp
        <div class="day-block">
            <table class="day-header">
                <tr>
                    <td class="day-name">{{ $day['label'] }}</td>
                    <td class="day-totals">
                        {{ number_format($day['totals']['calories']) }} kcal ·
                        P {{ number_format($day['totals']['protein_g'], 1) }} g ·
                        C {{ number_format($day['totals']['carbs_g'], 1) }} g ·
                        G {{ number_format($day['totals']['fat_g'], 1) }} g
                    </td>
                </tr>
            </table>

            @forelse ($dayMeals as $meal)
                <div class="meal">
                    <table class="meal-header">
                        <tr>
                            <td class="meal-name">{{ $meal['label'] }}</td>
                            <td class="meal-kcal">{{ number_format($meal['totals']['calories']) }} kcal</td>
                        </tr>
                    </table>
                    <table class="foods-table">
                        <thead>
                            <tr>
                                <th style="width: 34%;">Alimento</th>
                                <th style="width: 17%;">Porción</th>
                                <th style="width: 19%;">Grupo de equivalencia</th>
                                <th class="right" style="width: 8%;">kcal</th>
                                <th class="right" style="width: 7%;">Prot.</th>
                                <th class="right" style="width: 7%;">Carb.</th>
                                <th class="right" style="width: 8%;">Grasa</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($meal['items'] as $item)
                                <tr>
                                    <td class="food-name">{{ $item->food }}</td>
                                    <td class="muted">{{ $item->portion ?: '—' }}</td>
                                    <td class="muted">{{ $item->equivalence_group ?: '—' }}</td>
                                    <td class="right">{{ number_format($item->calories) }}</td>
                                    <td class="right muted">{{ number_format($item->protein_g, 1) }} g</td>
                                    <td class="right muted">{{ number_format($item->carbs_g, 1) }} g</td>
                                    <td class="right muted">{{ number_format($item->fat_g, 1) }} g</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @empty
                <div class="empty-day">Este día aún no tiene alimentos registrados.</div>
            @endforelse
        </div>
    @endforeach

    @if ($plan->recommendations)
        <div class="note-box">
            <p class="note-title">Recomendaciones generales</p>
            <p>{!! nl2br(e($plan->recommendations)) !!}</p>
        </div>
    @endif

    <div class="disclaimer">
        <strong>Aviso médico y de emergencia.</strong>
        {!! nl2br(e($disclaimer)) !!}
    </div>

    <table class="signature">
        <tr>
            <td>
                <div class="signature-line">
                    {{ $clinic['nutritionist_name'] ?: 'Nutriólogo responsable' }}
                    <span>{{ $clinic['nutritionist_license'] ?: 'Cédula profesional del responsable' }}</span>
                </div>
            </td>
            <td class="generated-meta">
                Documento generado el {{ $generatedAt->copy()->locale('es')->translatedFormat('j \d\e F \d\e Y, H:i') }}.<br>
                {{ $clinic['name'] }} · {{ $clinic['phone'] }}<br>
                Uso exclusivo del paciente y su equipo de salud.
            </td>
        </tr>
    </table>
</body>
</html>
