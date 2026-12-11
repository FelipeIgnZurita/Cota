<?php

namespace App\Http\Controllers;

use App\Enums\EstadoObra;
use App\Enums\EstadoPresupuesto;
use App\Http\Requests\StorePresupuestoRequest;
use App\Models\Contratista;
use App\Models\Obra;
use App\Models\Presupuesto;
use App\Models\Rubro;
use App\Services\ObraService;
use App\Services\PresupuestoService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PresupuestoController extends Controller
{
    /**
     * Formulario para crear un presupuesto nuevo en una obra.
     */
    public function create(Obra $obra): Response|RedirectResponse
    {
        Gate::authorize('update', $obra);

        // Una obra tiene un solo presupuesto: si ya existe, se va a editarlo.
        $existente = $obra->presupuestos()->latest('id')->first();
        if ($existente !== null) {
            return redirect()->route('presupuestos.show', $existente);
        }

        return Inertia::render('presupuestos/form', [
            'obra' => ['id' => $obra->id, 'direccion' => $obra->direccion],
            'presupuesto' => null,
            'contratistas' => Contratista::query()->orderBy('nombre')->pluck('nombre'),
        ]);
    }

    /**
     * Guarda un presupuesto nuevo con sus rubros e ítems.
     */
    public function store(StorePresupuestoRequest $request, Obra $obra, ObraService $obraService): RedirectResponse
    {
        Gate::authorize('update', $obra);

        // Una obra tiene un solo presupuesto.
        if ($obra->presupuestos()->exists()) {
            return redirect()->route('obras.show', $obra);
        }

        $data = $request->validated();

        DB::transaction(function () use ($obra, $data, $obraService): void {
            $presupuesto = $obra->presupuestos()->create([
                'numero' => 1,
                'version' => 1,
                'vigente' => true,
                'estado' => EstadoPresupuesto::Borrador,
                'fecha' => now(),
                'porc_beneficio' => $data['porc_beneficio'],
                'porc_anticipo' => $data['porc_anticipo'],
                'con_iva' => $data['con_iva'] ?? false,
                'validez_dias' => $data['validez_dias'],
                'notas' => $data['notas'] ?? null,
                'modificado_por' => Auth::id(),
                'modificado_en' => now(),
            ]);

            $this->guardarRubros($presupuesto, $data['rubros']);

            // Al tener su primer presupuesto, la obra pasa a Presupuestada.
            if ($obra->estado === EstadoObra::Presupuestando) {
                $obraService->cambiarEstado($obra, EstadoObra::Presupuestada);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Presupuesto creado.']);

        return redirect()->route('obras.show', $obra);
    }

    /**
     * Detalle de un presupuesto con sus totales calculados.
     */
    public function show(Presupuesto $presupuesto, PresupuestoService $service): Response
    {
        Gate::authorize('view', $presupuesto->obra);

        $presupuesto->load(['obra:id,direccion,estado', 'rubros.items.contratista:id,nombre']);

        return Inertia::render('presupuestos/show', [
            'presupuesto' => $this->serializar($presupuesto),
            'totales' => $service->totales($presupuesto),
            'editable' => $this->puedeEditar($presupuesto->obra),
        ]);
    }

    /**
     * Genera el PDF del presupuesto para el cliente.
     *
     * Dos modos:
     * - "comun": lista de rubros (qué se va a hacer), sin precios por fila.
     * - "itemizado": cada ítem con precio unitario y subtotal.
     * En ambos casos va el total final y el bloque de condiciones.
     */
    public function pdf(Request $request, Presupuesto $presupuesto, PresupuestoService $service): \Illuminate\Http\Response
    {
        Gate::authorize('view', $presupuesto->obra);

        $modo = $request->query('modo') === 'itemizado' ? 'itemizado' : 'comun';

        $presupuesto->load(['obra.cliente', 'rubros.items']);

        $totales = $service->totales($presupuesto);
        $precioPorRubro = collect($totales['rubros'])->keyBy('id');

        $numero = sprintf(
            '%s / %s / %s',
            $presupuesto->fecha->format('Y'),
            str_pad((string) $presupuesto->numero, 3, '0', STR_PAD_LEFT),
            str_pad((string) $presupuesto->id, 6, '0', STR_PAD_LEFT),
        );

        $html = view('pdf.presupuesto', [
            'modo' => $modo,
            'presupuesto' => $presupuesto,
            'obra' => $presupuesto->obra,
            'cliente' => $presupuesto->obra->cliente,
            'totales' => $totales,
            'precioPorRubro' => $precioPorRubro,
            'numero' => $numero,
        ])->render();

        $options = new Options;
        $options->set('defaultFont', 'Helvetica');
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $nombre = Str::slug("Presupuesto {$presupuesto->obra->direccion} {$modo}");

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$nombre}.pdf\"",
        ]);
    }

    /**
     * Formulario para editar el presupuesto (mientras la obra lo permita).
     */
    public function edit(Presupuesto $presupuesto): Response
    {
        Gate::authorize('update', $presupuesto->obra);
        abort_unless($this->puedeEditar($presupuesto->obra), 403, 'El presupuesto se edita mientras la obra está presupuestada o en negociación.');

        $presupuesto->load(['obra:id,direccion,estado', 'rubros.items.contratista:id,nombre']);

        return Inertia::render('presupuestos/form', [
            'obra' => ['id' => $presupuesto->obra->id, 'direccion' => $presupuesto->obra->direccion],
            'presupuesto' => $this->serializar($presupuesto),
            'contratistas' => Contratista::query()->orderBy('nombre')->pluck('nombre'),
        ]);
    }

    /**
     * Guarda los cambios de un presupuesto en borrador (reemplaza sus rubros).
     */
    public function update(StorePresupuestoRequest $request, Presupuesto $presupuesto): RedirectResponse
    {
        Gate::authorize('update', $presupuesto->obra);
        abort_unless($this->puedeEditar($presupuesto->obra), 403, 'El presupuesto se edita mientras la obra está presupuestada o en negociación.');

        $data = $request->validated();

        DB::transaction(function () use ($presupuesto, $data): void {
            $presupuesto->update([
                'porc_beneficio' => $data['porc_beneficio'],
                'porc_anticipo' => $data['porc_anticipo'],
                'con_iva' => $data['con_iva'] ?? false,
                'validez_dias' => $data['validez_dias'],
                'notas' => $data['notas'] ?? null,
                'modificado_por' => Auth::id(),
                'modificado_en' => now(),
            ]);

            // Se reemplazan todos los rubros (y sus ítems por cascada).
            $presupuesto->rubros()->delete();

            $this->guardarRubros($presupuesto, $data['rubros']);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Presupuesto actualizado.']);

        return redirect()->route('presupuestos.show', $presupuesto);
    }

    /**
     * Elimina un presupuesto (con sus rubros e ítems por cascada).
     */
    public function destroy(Presupuesto $presupuesto): RedirectResponse
    {
        Gate::authorize('update', $presupuesto->obra);

        $obra = $presupuesto->obra;
        $presupuesto->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Presupuesto eliminado.']);

        return redirect()->route('obras.show', $obra);
    }

    /**
     * El presupuesto se puede editar mientras la obra esté presupuestada o en negociación.
     */
    private function puedeEditar(Obra $obra): bool
    {
        return in_array($obra->estado, [EstadoObra::Presupuestada, EstadoObra::EnNegociacion], true);
    }

    /**
     * Crea los rubros y sus ítems a partir del payload validado.
     *
     * @param  array<int, array{nombre: string, descripcion?: string|null, items: array<int, array<string, mixed>>}>  $rubros
     */
    private function guardarRubros(Presupuesto $presupuesto, array $rubros): void
    {
        foreach ($rubros as $orden => $rubroData) {
            $rubro = $presupuesto->rubros()->create([
                'orden' => $orden + 1,
                'nombre' => $rubroData['nombre'],
                'descripcion' => $rubroData['descripcion'] ?? null,
            ]);

            foreach ($rubroData['items'] as $itemData) {
                $rubro->items()->create([
                    'tipo' => $itemData['tipo'],
                    'descripcion' => $itemData['descripcion'],
                    'unidad' => $itemData['unidad'],
                    'cantidad' => $itemData['cantidad'],
                    'precio_unitario' => $itemData['precio_unitario'],
                    'bonificado' => $itemData['bonificado'] ?? false,
                    'contratista_id' => $this->resolverContratista($itemData['contratista_nombre'] ?? null),
                ]);
            }
        }
    }

    /**
     * Devuelve el id del contratista (creándolo si hace falta) o null.
     */
    private function resolverContratista(?string $nombre): ?int
    {
        $nombre = $nombre !== null ? trim($nombre) : '';

        if ($nombre === '') {
            return null;
        }

        return Contratista::firstOrCreate(['nombre' => $nombre])->id;
    }

    /**
     * Arma el presupuesto para el frontend.
     *
     * @return array<string, mixed>
     */
    private function serializar(Presupuesto $presupuesto): array
    {
        return [
            'id' => $presupuesto->id,
            'numero' => $presupuesto->numero,
            'version' => $presupuesto->version,
            'estado' => $presupuesto->estado->value,
            'porc_beneficio' => $presupuesto->porc_beneficio,
            'porc_anticipo' => $presupuesto->porc_anticipo,
            'con_iva' => $presupuesto->con_iva,
            'validez_dias' => $presupuesto->validez_dias,
            'notas' => $presupuesto->notas,
            'obra' => ['id' => $presupuesto->obra->id, 'direccion' => $presupuesto->obra->direccion],
            'rubros' => $presupuesto->rubros->map(fn (Rubro $rubro): array => [
                'id' => $rubro->id,
                'nombre' => $rubro->nombre,
                'descripcion' => $rubro->descripcion,
                'items' => $rubro->items->map(fn ($item): array => [
                    'id' => $item->id,
                    'tipo' => $item->tipo->value,
                    'descripcion' => $item->descripcion,
                    'unidad' => $item->unidad,
                    'cantidad' => $item->cantidad,
                    'precio_unitario' => $item->precio_unitario,
                    'bonificado' => $item->bonificado,
                    'contratista_nombre' => $item->contratista?->nombre,
                ]),
            ]),
        ];
    }
}
