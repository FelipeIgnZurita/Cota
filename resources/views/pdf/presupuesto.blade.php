@php
    /** @var \App\Models\Presupuesto $presupuesto */
    $pesos = fn ($v) => '$ ' . number_format((float) $v, 0, ',', '.');
    $cant = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
    $itemizado = $modo === 'itemizado';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #1b1b18;
            margin: 0;
        }
        .muted { color: #6b7280; }
        .right { text-align: right; }
        .center { text-align: center; }
        .bold { font-weight: bold; }

        /* Encabezado */
        .header { width: 100%; border-bottom: 2px solid #1b1b18; padding-bottom: 10px; }
        .header td { vertical-align: top; }
        .logo {
            display: inline-block;
            background: #c0392b;
            color: #ffffff;
            font-weight: bold;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 20px;
            letter-spacing: 1px;
        }
        .logo small { font-size: 11px; display: block; letter-spacing: 3px; }
        .estudio { font-size: 10px; color: #4b5563; line-height: 1.5; }
        .doc-title { font-size: 22px; font-weight: bold; letter-spacing: 1px; }
        .doc-num { font-size: 14px; font-weight: bold; }

        /* Datos de la obra */
        .datos { width: 100%; margin-top: 14px; font-size: 11px; }
        .datos td { padding: 2px 0; vertical-align: top; }
        .datos .label { width: 70px; color: #6b7280; }

        /* Tabla principal */
        table.items { width: 100%; border-collapse: collapse; margin-top: 16px; }
        table.items th {
            background: #f3f4f6;
            border: 1px solid #d1d5db;
            padding: 6px 8px;
            font-size: 10px;
            text-align: left;
        }
        table.items td {
            border: 1px solid #e5e7eb;
            padding: 6px 8px;
            vertical-align: top;
        }
        table.items .rubro-row td {
            background: #faf5f5;
            font-weight: bold;
        }
        .num-col { width: 44px; }
        .und-col { width: 48px; }
        .cant-col { width: 54px; }
        .precio-col { width: 110px; }

        /* Total */
        .total-final {
            width: 100%;
            margin-top: 2px;
            border-collapse: collapse;
        }
        .total-final td {
            border: 1px solid #1b1b18;
            padding: 8px 10px;
            font-weight: bold;
        }

        /* Condiciones */
        .cond { margin-top: 20px; font-size: 10.5px; line-height: 1.6; }
        .cond .fuerte { font-weight: bold; }
    </style>
</head>
<body>

    {{-- Encabezado --}}
    <table class="header">
        <tr>
            <td style="width: 60%;">
                <span class="logo">.TCA <small>ARQ</small></span>
                <div class="estudio" style="margin-top: 8px;">
                    Viamonte 363. 2000. Rosario<br>
                    Tel. (0341) 530.1846 / 530.1847<br>
                    info@tcaarquitectura.com.ar · www.tcaarquitectura.com.ar
                </div>
            </td>
            <td style="width: 40%;" class="right">
                <div class="muted">{{ $presupuesto->fecha->format('d/m/Y') }}</div>
                <div class="doc-title" style="margin-top: 18px;">PRESUPUESTO</div>
                <div class="doc-num" style="margin-top: 4px;">{{ $numero }}</div>
            </td>
        </tr>
    </table>

    {{-- Datos de la obra y el cliente --}}
    <table class="datos">
        <tr>
            <td class="label">Obra:</td>
            <td class="bold">{{ $obra->direccion }}</td>
        </tr>
        <tr>
            <td class="label">Cliente:</td>
            <td class="bold">{{ $cliente->nombre }}</td>
        </tr>
        @if ($cliente->contacto)
            <tr>
                <td class="label">Contacto:</td>
                <td>{{ $cliente->contacto }}</td>
            </tr>
        @endif
        @if ($cliente->cuit)
            <tr>
                <td class="label">CUIT:</td>
                <td>{{ $cliente->cuit }}</td>
            </tr>
        @endif
    </table>

    {{-- Tabla de rubros / ítems --}}
    <table class="items">
        <thead>
            <tr>
                <th class="num-col">Nº</th>
                <th>Designación</th>
                <th class="und-col center">Und.</th>
                <th class="cant-col center">Cant.</th>
                @if ($itemizado)
                    <th class="precio-col right">P. Unitario</th>
                    <th class="precio-col right">P. Total</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @if ($itemizado)
                {{-- Itemizado: cada ítem con precio unitario y subtotal --}}
                @foreach ($presupuesto->rubros as $r => $rubro)
                    <tr class="rubro-row">
                        <td>{{ $r + 1 }}</td>
                        <td colspan="{{ 5 }}">
                            {{ $rubro->nombre }}
                            @if ($rubro->descripcion)
                                <div class="muted" style="font-weight: normal;">{{ $rubro->descripcion }}</div>
                            @endif
                        </td>
                    </tr>
                    @foreach ($rubro->items as $i => $item)
                        <tr>
                            <td class="muted">{{ $r + 1 }}.{{ $i + 1 }}</td>
                            <td>{{ $item->descripcion }}</td>
                            <td class="center">{{ $item->unidad }}</td>
                            <td class="center">{{ $cant($item->cantidad) }}</td>
                            <td class="right">{{ $pesos($item->precio_unitario) }}</td>
                            <td class="right">
                                @if ($item->bonificado)
                                    Bonificado
                                @else
                                    {{ $pesos((float) $item->cantidad * (float) $item->precio_unitario) }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                @endforeach
            @else
                {{-- Común: solo la lista de rubros (qué se va a hacer), sin precios --}}
                @foreach ($presupuesto->rubros as $r => $rubro)
                    <tr>
                        <td>{{ $r + 1 }}</td>
                        <td>
                            <span class="bold">{{ $rubro->nombre }}</span>
                            @if ($rubro->descripcion)
                                <div class="muted">{{ $rubro->descripcion }}</div>
                            @endif
                        </td>
                        <td class="center">gl</td>
                        <td class="center">1</td>
                    </tr>
                @endforeach
            @endif
        </tbody>
    </table>

    {{-- Total final --}}
    <table class="total-final">
        <tr>
            <td style="width: 70%;">TOTAL FINAL</td>
            <td class="right">{{ $pesos($totales['precio']) }}</td>
        </tr>
    </table>

    {{-- Condiciones --}}
    <div class="cond">
        <div class="fuerte">El presente presupuesto considera material y mano de obra.</div>
        <div class="fuerte">
            @if ($presupuesto->con_iva)
                El presente presupuesto INCLUYE IVA (21%).
            @else
                El presente presupuesto NO INCLUYE IVA.
            @endif
        </div>
        <div class="fuerte">
            {{ (int) $presupuesto->porc_anticipo }}% de anticipo al comenzar los trabajos: {{ $pesos($totales['anticipo']) }}
        </div>
        <div class="fuerte">El saldo según certificación por avance de obra.</div>
        <div class="muted" style="margin-top: 6px;">Presupuesto válido por {{ $presupuesto->validez_dias }} días.</div>
        @if ($presupuesto->notas)
            <div style="margin-top: 10px; white-space: pre-line;">{{ $presupuesto->notas }}</div>
        @endif
    </div>

</body>
</html>
