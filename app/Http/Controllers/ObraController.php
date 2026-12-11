<?php

namespace App\Http\Controllers;

use App\Enums\EstadoObra;
use App\Http\Requests\StoreObraRequest;
use App\Models\Cliente;
use App\Models\Movimiento;
use App\Models\Obra;
use App\Models\ObraTrabajo;
use App\Models\Presupuesto;
use App\Models\User;
use App\Services\ObraService;
use App\Services\PresupuestoService;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ObraController extends Controller
{
    /**
     * Listado de obras.
     */
    public function index(ObraService $service): Response
    {
        $userId = Auth::id();

        // Cada socio ve solo las obras en las que participa.
        $obras = Obra::query()
            ->whereHas('participantes', fn ($query) => $query->whereKey($userId))
            ->with(['cliente:id,nombre', 'participantes:id,name'])
            ->latest('fecha_alta')
            ->get()
            ->map(fn (Obra $obra): array => [
                'id' => $obra->id,
                'direccion' => $obra->direccion,
                'estado' => $obra->estado->value,
                'cliente' => $obra->cliente->nombre,
                'participantes' => $obra->participantes->pluck('name')->all(),
                'avance' => $service->avance($obra),
                'fecha_alta' => $obra->fecha_alta->format('Y-m-d'),
                'fecha_terminada' => $obra->fecha_terminada?->format('Y-m-d'),
                'anticipo_realizado' => $obra->anticipo_realizado,
            ]);

        $estados = $obras->pluck('estado');

        return Inertia::render('obras/index', [
            'obras' => $obras,
            'resumen' => [
                'total' => $estados->count(),
                'completadas' => $estados->filter(fn (string $e): bool => $e === EstadoObra::Terminada->value)->count(),
                'en_curso' => $estados->filter(fn (string $e): bool => in_array($e, [
                    EstadoObra::Aceptada->value,
                    EstadoObra::EnObra->value,
                    EstadoObra::AjusteDeCuentas->value,
                ], true))->count(),
                'canceladas' => $estados->filter(fn (string $e): bool => $e === EstadoObra::Cancelada->value)->count(),
            ],
        ]);
    }

    /**
     * Formulario para crear una obra.
     */
    public function create(): Response
    {
        return Inertia::render('obras/create', [
            'socios' => User::query()->orderBy('name')->get(['id', 'name']),
            // El socio de la sesión arranca precargado como participante.
            'usuarioActualId' => Auth::id(),
        ]);
    }

    /**
     * Guarda una obra nueva junto con su cliente y participantes.
     */
    public function store(StoreObraRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $obra = DB::transaction(function () use ($data): Obra {
            // El cliente "nace" con la obra: si ya existe uno con ese nombre, se reutiliza.
            $cliente = Cliente::firstOrCreate(
                ['nombre' => $data['cliente_nombre']],
                [
                    'contacto' => $data['cliente_contacto'] ?? null,
                    'cuit' => $data['cliente_cuit'] ?? null,
                ],
            );

            $obra = Obra::create([
                'cliente_id' => $cliente->id,
                'direccion' => $data['direccion'],
                'descripcion' => $data['descripcion'] ?? null,
                'fecha_alta' => $data['fecha_alta'],
                'tiempo_estimado_dias' => $data['tiempo_estimado_dias'] ?? null,
            ]);

            $participantes = [];

            foreach ($data['participantes'] as $participante) {
                $participantes[$participante['user_id']] = ['porcentaje' => $participante['porcentaje']];
            }

            $obra->participantes()->attach($participantes);

            foreach ($data['trabajos'] ?? [] as $trabajo) {
                $obra->trabajos()->create([
                    'nombre' => $trabajo['nombre'],
                    'superficie_m2' => $trabajo['superficie_m2'] ?? null,
                ]);
            }

            return $obra;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => "Obra \"{$obra->direccion}\" creada."]);

        return redirect()->route('obras.index');
    }

    /**
     * Detalle de una obra: totales, participantes y movimientos.
     */
    public function show(Obra $obra, ObraService $service, PresupuestoService $presupuestoService): Response
    {
        Gate::authorize('view', $obra);

        $obra->load([
            'cliente:id,nombre',
            'movimientos' => fn ($query) => $query->with('socio:id,name')->latest('fecha')->latest('id'),
            'presupuestos' => fn ($query) => $query->orderByDesc('numero'),
            'trabajos',
        ]);

        // El precio ya congelado (al Aceptar) manda; si todavía no, se muestra el del presupuesto vigente.
        $vigente = $obra->presupuestos->firstWhere('vigente', true);
        $totalesVigente = $vigente !== null ? $presupuestoService->totales($vigente) : null;
        $precio = $obra->precio ?? ($totalesVigente['precio'] ?? null);
        $anticipoSugerido = $totalesVigente['anticipo'] ?? null;

        $cobrado = $service->cobrado($obra);
        $faltaCobrar = $precio !== null
            ? (string) BigDecimal::of($precio)->minus($cobrado)->toScale(2, RoundingMode::HalfUp)
            : null;
        // Para pasar a Ajuste de cuentas hay que haber cobrado el 100%.
        $cobradoCompleto = $precio !== null && ! $cobrado->isLessThan($precio);
        // Para avanzar a Presupuestada/Aceptada hace falta un presupuesto.
        $tienePresupuesto = $obra->presupuestos->isNotEmpty();

        $reparto = in_array($obra->estado, [EstadoObra::AjusteDeCuentas, EstadoObra::Terminada], true)
            ? $service->reparto($obra)
            : null;

        $participantes = DB::table('obra_participante')
            ->join('users', 'users.id', '=', 'obra_participante.user_id')
            ->where('obra_participante.obra_id', $obra->id)
            ->get(['users.id', 'users.name', 'obra_participante.porcentaje']);

        return Inertia::render('obras/show', [
            'obra' => [
                'id' => $obra->id,
                'direccion' => $obra->direccion,
                'descripcion' => $obra->descripcion,
                'precio' => $precio,
                'falta_cobrar' => $faltaCobrar,
                'avance' => $service->avance($obra),
                'estado' => $obra->estado->value,
                'cliente' => $obra->cliente->nombre,
                'fecha_alta' => $obra->fecha_alta->format('Y-m-d'),
                'permite_movimientos' => $obra->estado->permiteMovimientos(),
                'participantes' => $participantes,
                'trabajos' => $obra->trabajos->map(fn (ObraTrabajo $trabajo): array => [
                    'nombre' => $trabajo->nombre,
                    'superficie_m2' => $trabajo->superficie_m2,
                ]),
                'anticipo_realizado' => $obra->anticipo_realizado,
                'transiciones' => collect($obra->estado->transicionesPermitidas())
                    ->reject(fn (EstadoObra $estado): bool => ($estado === EstadoObra::AjusteDeCuentas && ! $cobradoCompleto)
                        || (in_array($estado, [EstadoObra::Presupuestada, EstadoObra::Aceptada], true) && ! $tienePresupuesto))
                    ->map(fn (EstadoObra $estado): array => [
                        'value' => $estado->value,
                        'label' => $estado->etiqueta(),
                    ])
                    ->values(),
            ],
            'totales' => [
                'cobrado' => (string) $service->cobrado($obra),
                'pagado' => (string) $service->pagado($obra),
                'ganancia' => (string) $service->ganancia($obra),
            ],
            'movimientos' => $obra->movimientos->map(fn (Movimiento $movimiento): array => [
                'id' => $movimiento->id,
                'tipo' => $movimiento->tipo->value,
                'fecha' => $movimiento->fecha->format('Y-m-d'),
                'monto' => $movimiento->monto,
                'medio' => $movimiento->medio->value,
                'concepto' => $movimiento->concepto,
                'detalle' => $movimiento->detalle,
                'es_adelanto' => $movimiento->es_adelanto,
                'socio' => $movimiento->socio->name,
            ]),
            'presupuestos' => $obra->presupuestos->map(fn (Presupuesto $presupuesto): array => [
                'id' => $presupuesto->id,
                'numero' => $presupuesto->numero,
                'version' => $presupuesto->version,
                'estado' => $presupuesto->estado->value,
                'vigente' => $presupuesto->vigente,
            ]),
            'reparto' => $reparto,
            'anticipoSugerido' => $anticipoSugerido,
        ]);
    }

    /**
     * Cambia el estado de la obra (según las transiciones permitidas).
     */
    public function actualizarEstado(Request $request, Obra $obra, ObraService $service, PresupuestoService $presupuestoService): RedirectResponse
    {
        Gate::authorize('update', $obra);

        $data = $request->validate([
            'estado' => ['required', Rule::enum(EstadoObra::class)],
        ]);

        $destino = EstadoObra::from($data['estado']);

        // No se puede avanzar la obra sin un presupuesto.
        if (in_array($destino, [EstadoObra::Presupuestada, EstadoObra::Aceptada], true)
            && ! $obra->presupuestos()->exists()) {
            return back()->withErrors(['estado' => 'Primero tenés que crear el presupuesto de la obra.']);
        }

        // Para cerrar la obra (Ajuste de cuentas) hay que haber cobrado el 100%.
        if ($destino === EstadoObra::AjusteDeCuentas
            && $obra->precio !== null
            && $service->cobrado($obra)->isLessThan($obra->precio)) {
            return back()->withErrors(['estado' => 'No se puede cerrar la obra hasta cobrar el 100% del precio.']);
        }

        try {
            $service->cambiarEstado($obra, $destino);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['estado' => $e->getMessage()]);
        }

        // Al aceptar, el total de la obra se congela con el precio del presupuesto vigente.
        if ($destino === EstadoObra::Aceptada) {
            $vigente = $obra->presupuestos()->where('vigente', true)->first();
            if ($vigente !== null) {
                $obra->update(['precio' => $presupuestoService->totales($vigente)['precio']]);
            }
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Estado actualizado.']);

        return back();
    }
}
