import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { MoneyInput } from '@/components/money-input';
import { Progreso } from '@/components/progreso';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { formatFecha, formatPesos } from '@/lib/format';
import { estadoObra } from '@/lib/obras';
import { estado as obraEstado, index as obrasIndex } from '@/routes/obras';
import { store as movimientoStore } from '@/routes/obras/movimientos';
import { create as presupuestoCrear, show as presupuestoShow } from '@/routes/presupuestos';
import type { BreadcrumbItem } from '@/types';
 
interface Participante {
    id: number;
    name: string;
    porcentaje: string | number;
}

interface Movimiento {
    id: number;
    tipo: string;
    fecha: string;
    monto: string;
    medio: string;
    concepto: string | null;
    detalle: string | null;
    es_adelanto: boolean;
    socio: string;
}

interface Trabajo {
    nombre: string;
    superficie_m2: string | null;
}

interface ObraShow {
    id: number;
    direccion: string;
    descripcion: string | null;
    precio: string | null;
    falta_cobrar: string | null;
    avance: number | null;
    estado: string;
    cliente: string;
    fecha_alta: string;
    permite_movimientos: boolean;
    anticipo_realizado: boolean;
    participantes: Participante[];
    trabajos: Trabajo[];
    transiciones: { value: string; label: string }[];
}

interface PresupuestoResumen {
    id: number;
    numero: number;
    version: number;
    estado: string;
    vigente: boolean;
}

interface Reparto {
    ganancia: string;
    participantes: {
        id: number;
        name: string;
        porcentaje: string;
        cobrado: string;
        pagado: string;
        neto: string;
        parte: string;
        compensacion: string;
    }[];
    transferencias: { de: string; a: string; monto: string }[];
}

interface Props {
    obra: ObraShow;
    totales: { cobrado: string; pagado: string; ganancia: string };
    movimientos: Movimiento[];
    presupuestos: PresupuestoResumen[];
    reparto: Reparto | null;
    anticipoSugerido: string | null;
}

const ESTADO_PRESUPUESTO: Record<string, string> = {
    borrador: 'Borrador',
    en_revision: 'En revisión',
    aprobado: 'Aprobado',
};

const HOY = new Date().toISOString().slice(0, 10);

// A partir de esta longitud, el detalle se recorta y aparece "Ver más".
const DETALLE_LARGO = 90;

function capitalizarPrimera(texto: string): string {
    return texto.length > 0 ? texto.charAt(0).toUpperCase() + texto.slice(1) : texto;
}

function Tarjeta({
    titulo,
    valor,
    tono,
    nota,
}: {
    titulo: string;
    valor: string;
    tono?: 'verde' | 'rojo';
    nota?: string;
}) {
    const colorValor =
        tono === 'verde'
            ? 'text-green-600 dark:text-green-400'
            : tono === 'rojo'
              ? 'text-red-600 dark:text-red-400'
              : '';

    return (
        <div className="bg-muted/40 flex flex-col gap-1 rounded-xl border p-4">
            <span className="text-muted-foreground text-sm">{titulo}</span>
            <span className={`text-lg font-semibold tabular-nums ${colorValor}`}>{valor}</span>
            {nota && <span className="text-muted-foreground text-xs">{nota}</span>}
        </div>
    );
}

export default function ObrasShow({ obra, totales, movimientos, presupuestos, reparto, anticipoSugerido }: Props) {
    const estado = estadoObra(obra.estado);
    const estadoError = (usePage().props.errors as Record<string, string> | undefined)?.estado;

    const [confirmando, setConfirmando] = useState<string | null>(null);
    const [expandidos, setExpandidos] = useState<Set<number>>(new Set());

    const gananciaPositiva = Number(totales.ganancia) >= 0;
    const hayTransiciones = obra.transiciones.length > 0;
    // Estado terminal (Terminada/Rechazada): no hay nada más para hacer.
    const obraCerrada = !obra.permite_movimientos && !hayTransiciones;

    const { data, setData, post, processing, errors, reset } = useForm<{
        tipo: string;
        fecha: string;
        concepto: string;
        detalle: string;
        monto: string;
        medio: string;
        es_adelanto: boolean;
    }>({
        tipo: 'pago',
        fecha: HOY,
        concepto: '',
        detalle: '',
        monto: '',
        medio: 'transferencia',
        es_adelanto: false,
    });

    function cambiarTipo(valor: string) {
        setData('tipo', valor);
        if (valor !== 'cobro') {
            setData('es_adelanto', false);
        }
    }

    function toggleAnticipo(marcado: boolean) {
        setData('es_adelanto', marcado);
        // Al marcar "es anticipo", se precarga el monto del anticipo del presupuesto.
        if (marcado && anticipoSugerido) {
            setData('monto', anticipoSugerido);
        }
    }

    function cambiarEstado(valor: string) {
        setConfirmando(null);
        router.post(obraEstado(obra.id).url, { estado: valor }, { preserveScroll: true });
    }

    function toggleDetalle(id: number) {
        setExpandidos((prev) => {
            const siguiente = new Set(prev);
            if (siguiente.has(id)) {
                siguiente.delete(id);
            } else {
                siguiente.add(id);
            }
            return siguiente;
        });
    }

    function registrar(e: FormEvent) {
        e.preventDefault();
        post(movimientoStore(obra.id).url, {
            preserveScroll: true,
            onSuccess: () => reset('monto', 'concepto', 'detalle', 'es_adelanto'),
        });
    }

    return (
        <>
            <Head title={obra.direccion} />

            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                {/* Encabezado */}
                <div className="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h1 className="text-xl font-semibold">{obra.direccion}</h1>
                        <p className="text-muted-foreground text-sm">{obra.cliente}</p>
                    </div>
                    <Badge variant="secondary" className={estado.className}>
                        {estado.label}
                    </Badge>
                </div>

                {/* Cuadro de detalles (clickeable) */}
                <Dialog>
                    <DialogTrigger asChild>
                        <button
                            type="button"
                            className="hover:bg-muted/50 flex flex-col gap-1 rounded-xl border p-4 text-left transition-colors"
                        >
                            <span className="text-muted-foreground text-sm">Toca para ver detalles</span>
                            <span className="font-medium">
                                {obra.trabajos.length > 0
                                    ? obra.trabajos.map((t) => t.nombre).join(' / ')
                                    : 'Sin tipos de trabajo cargados'}
                            </span>
                        </button>
                    </DialogTrigger>
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>{obra.direccion}</DialogTitle>
                            <DialogDescription>
                                {obra.cliente} · Alta {formatFecha(obra.fecha_alta)}
                            </DialogDescription>
                        </DialogHeader>

                        <div className="flex flex-col gap-4 text-sm">
                            <div>
                                <p className="mb-1 font-large">Tipos de trabajo:</p>
                                {obra.trabajos.length === 0 ? (
                                    <p className="text-muted-foreground">Ninguno cargado.</p>
                                ) : (
                                    <ul className="flex flex-col gap-1">
                                        {obra.trabajos.map((t, i) => (
                                            <li key={i} className="flex justify-between">
                                                <span>{t.nombre}</span>
                                                {t.superficie_m2 && (
                                                    <span className="text-muted-foreground tabular-nums">
                                                        {Number(t.superficie_m2)} m²
                                                    </span>
                                                )}
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </div>
                            {obra.descripcion && (
                                <div>
                                    <p className="mb-1 font-medium">Descripción / notas</p>
                                    <p className="text-muted-foreground whitespace-pre-line break-all break-words">{obra.descripcion}</p>
                                </div>
                            )}
                        </div>
                    </DialogContent>
                </Dialog>

                {/* Tarjetas de totales */}
                <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    <Tarjeta
                        titulo="Precio"
                        valor={obra.precio ? formatPesos(obra.precio) : '—'}
                        nota={obra.falta_cobrar ? `Falta cobrar ${formatPesos(obra.falta_cobrar)}` : undefined}
                    />
                    <Tarjeta titulo="Cobrado" valor={formatPesos(totales.cobrado)} tono="verde" />
                    <Tarjeta titulo="Pagado" valor={formatPesos(totales.pagado)} tono="rojo" />
                    <Tarjeta
                        titulo="Ganancia hasta hoy"
                        valor={formatPesos(totales.ganancia)}
                        tono={gananciaPositiva ? 'verde' : 'rojo'}
                    />
                </div>

                {/* Avance de la obra */}
                {obra.avance !== null && (
                    <div className="flex flex-col gap-2 rounded-xl border p-4">
                        <div className="flex items-center justify-between text-sm">
                            <span className="font-medium">Avance de la obra</span>
                            <span className="text-muted-foreground tabular-nums">{obra.avance}%</span>
                        </div>
                        <Progreso valor={obra.avance} />
                    </div>
                )}

                {/* Presupuestos */}
                <section className="flex flex-col gap-3 rounded-xl border p-4">
                    <div className="flex items-center justify-between">
                        <h2 className="font-medium">Presupuestos</h2>
                        {presupuestos.length === 0 && (
                            <Button asChild size="sm">
                                <Link href={presupuestoCrear(obra.id)}>
                                    <Plus className="size-4" />
                                    Nuevo presupuesto
                                </Link>
                            </Button>
                        )}
                    </div>
                    {presupuestos.length === 0 ? (
                        <p className="text-muted-foreground text-sm">Todavía no hay presupuestos.</p>
                    ) : (
                        <ul className="flex flex-col gap-2">
                            {presupuestos.map((p) => (
                                <li key={p.id}>
                                    <Link
                                        href={presupuestoShow(p.id)}
                                        className="hover:bg-muted/50 flex items-center justify-between rounded-lg border px-3 py-2 text-sm"
                                    >
                                        <span className="font-medium">
                                            N° {p.numero} · v{p.version}
                                            {p.vigente && <span className="text-muted-foreground"> · vigente</span>}
                                        </span>
                                        <span className="text-muted-foreground">
                                            {ESTADO_PRESUPUESTO[p.estado] ?? p.estado}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <div className="grid gap-4 lg:grid-cols-3">
                    {/* Columna izquierda: participantes + estado */}
                    <div className="flex flex-col gap-4">
                        <section className="flex flex-col gap-3 rounded-xl border p-4">
                            <h2 className="font-medium">Participantes</h2>
                            <ul className="flex flex-col gap-2">
                                {obra.participantes.map((p) => (
                                    <li key={p.id} className="flex items-center justify-between text-sm">
                                        <span>{p.name}</span>
                                        <span className="text-muted-foreground tabular-nums">
                                            {Number(p.porcentaje)}%
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </section>

                        {hayTransiciones && (
                            <section className="flex flex-col gap-3 rounded-xl border p-4">
                                <h2 className="font-medium">Estado</h2>
                                <div className="flex flex-col gap-2">
                                    {obra.transiciones.map((t) =>
                                        confirmando === t.value ? (
                                            <div key={t.value} className="flex items-center gap-2">
                                                <span className="text-sm">¿Pasar a {t.label}?</span>
                                                <Button size="sm" onClick={() => cambiarEstado(t.value)}>
                                                    Sí
                                                </Button>
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    onClick={() => setConfirmando(null)}
                                                >
                                                    No
                                                </Button>
                                            </div>
                                        ) : (
                                            <Button
                                                key={t.value}
                                                variant="outline"
                                                size="sm"
                                                className="justify-start"
                                                onClick={() => setConfirmando(t.value)}
                                            >
                                                Pasar a {t.label}
                                            </Button>
                                        ),
                                    )}
                                </div>
                                {estadoError && <p className="text-destructive text-sm">{estadoError}</p>}
                            </section>
                        )}
                    </div>

                    {/* Columna derecha: registrar movimiento */}
                    {!obraCerrada && (
                        <section className="flex flex-col gap-4 rounded-xl border p-4 lg:col-span-2">
                            <h2 className="font-medium">Registrar movimiento</h2>

                            {!obra.permite_movimientos ? (
                                <p className="text-muted-foreground text-sm">
                                    Los cobros y pagos se registran recién cuando la obra pasa a En obra. Cambiá el
                                    estado para habilitarlo.
                                </p>
                            ) : (
                            <form onSubmit={registrar} className="flex flex-col gap-4">
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label>Tipo</Label>
                                        <ToggleGroup
                                            type="single"
                                            variant="outline"
                                            value={data.tipo}
                                            onValueChange={(v) => v && cambiarTipo(v)}
                                            className="justify-start"
                                        >
                                            <ToggleGroupItem value="cobro">Cobro</ToggleGroupItem>
                                            <ToggleGroupItem value="pago">Pago</ToggleGroupItem>
                                        </ToggleGroup>
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Medio</Label>
                                        <ToggleGroup
                                            type="single"
                                            variant="outline"
                                            value={data.medio}
                                            onValueChange={(v) => v && setData('medio', v)}
                                            className="justify-start"
                                        >
                                            <ToggleGroupItem value="transferencia">Transferencia</ToggleGroupItem>
                                            <ToggleGroupItem value="efectivo">Efectivo</ToggleGroupItem>
                                        </ToggleGroup>
                                    </div>
                                </div>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="fecha">Fecha</Label>
                                        <Input
                                            id="fecha"
                                            type="date"
                                            max={HOY}
                                            value={data.fecha}
                                            onChange={(e) => setData('fecha', e.target.value)}
                                        />
                                        {errors.fecha && <p className="text-destructive text-sm">{errors.fecha}</p>}
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="monto">Monto</Label>
                                        <MoneyInput
                                            id="monto"
                                            value={data.monto}
                                            onChange={(raw) => setData('monto', raw)}
                                            placeholder="0"
                                        />
                                        {errors.monto && <p className="text-destructive text-sm">{errors.monto}</p>}
                                    </div>
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="concepto">Concepto</Label>
                                    <Input
                                        id="concepto"
                                        value={data.concepto}
                                        onChange={(e) => setData('concepto', capitalizarPrimera(e.target.value))}
                                        placeholder="Pago a Matías"
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="detalle">Detalle (opcional)</Label>
                                    <Textarea
                                        id="detalle"
                                        value={data.detalle}
                                        onChange={(e) => setData('detalle', capitalizarPrimera(e.target.value))}
                                        placeholder="Mano de obra de la semana"
                                    />
                                </div>

                                {data.tipo === 'cobro' && !obra.anticipo_realizado && (
                                    <label className="flex items-center gap-2 text-sm">
                                        <Checkbox
                                            checked={data.es_adelanto}
                                            onCheckedChange={(v) => toggleAnticipo(v === true)}
                                        />
                                        Es anticipo
                                    </label>
                                )}

                                <div className="flex justify-end">
                                    <Button type="submit" disabled={processing}>
                                        {processing ? 'Guardando…' : 'Registrar'}
                                    </Button>
                                </div>
                            </form>
                            )}
                        </section>
                    )}
                </div>

                {/* Reparto (al cerrar la obra) */}
                {reparto && (
                    <section className="flex flex-col gap-3 rounded-xl border p-4">
                        <div className="flex items-center justify-between">
                            <h2 className="font-medium">Reparto</h2>
                            <span className="text-muted-foreground text-sm">
                                Ganancia:{' '}
                                <span className="text-foreground font-semibold tabular-nums">
                                    {formatPesos(reparto.ganancia)}
                                </span>
                            </span>
                        </div>

                        <div className="grid gap-2 sm:grid-cols-2">
                            {reparto.participantes.map((p) => (
                                <div key={p.id} className="flex flex-col gap-1 rounded-lg border p-3 text-sm">
                                    <div className="flex justify-between font-medium">
                                        <span>{p.name}</span>
                                        <span className="text-muted-foreground">{Number(p.porcentaje)}%</span>
                                    </div>
                                    <div className="text-muted-foreground flex justify-between">
                                        <span>Cobró</span>
                                        <span className="tabular-nums">{formatPesos(p.cobrado)}</span>
                                    </div>
                                    <div className="text-muted-foreground flex justify-between">
                                        <span>Pagó</span>
                                        <span className="tabular-nums">{formatPesos(p.pagado)}</span>
                                    </div>
                                    <div className="text-muted-foreground flex justify-between">
                                        <span>Le toca</span>
                                        <span className="tabular-nums">{formatPesos(p.parte)}</span>
                                    </div>
                                    <div className="flex justify-between border-t pt-1 font-medium">
                                        <span>Neto</span>
                                        <span className="tabular-nums">{formatPesos(p.neto)}</span>
                                    </div>
                                </div>
                            ))}
                        </div>

                        {reparto.transferencias.length === 0 ? (
                            <p className="text-muted-foreground text-sm">
                                Las cuentas están parejas: nadie le debe a nadie.
                            </p>
                        ) : (
                            <ul className="flex flex-col gap-1">
                                {reparto.transferencias.map((t, i) => (
                                    <li key={i} className="bg-muted/40 rounded-lg px-3 py-2 text-sm font-medium">
                                        {t.de} le tiene que pasar a {t.a}{' '}
                                        <span className="tabular-nums">{formatPesos(t.monto)}</span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                )}

                {/* Últimos movimientos */}
                <section className="flex flex-col gap-3 rounded-xl border p-4">
                    <h2 className="font-medium">Movimientos</h2>
                    {movimientos.length === 0 ? (
                        <p className="text-muted-foreground text-sm">Todavía no hay movimientos.</p>
                    ) : (
                        <ul className="flex flex-col gap-2">
                            {movimientos.map((m) => {
                                const esCobro = m.tipo === 'cobro';
                                const abierto = expandidos.has(m.id);
                                const detalleLargo = (m.detalle?.length ?? 0) > DETALLE_LARGO;

                                return (
                                    <li key={m.id} className="rounded-lg border p-3">
                                        <div className="flex items-start justify-between gap-4">
                                            <div className="min-w-0">
                                                <p className="font-semibold">
                                                    {m.concepto || (esCobro ? 'Cobro' : 'Pago')}
                                                    {m.es_adelanto && (
                                                        <span className="text-muted-foreground"> · anticipo</span>
                                                    )}
                                                </p>
                                                <p className="text-foreground/70 mt-0.5 text-xs">
                                                    {formatFecha(m.fecha)} · {m.socio} ·{' '}
                                                    {m.medio === 'efectivo' ? 'Efectivo' : 'Transferencia'}
                                                </p>
                                            </div>
                                            <span
                                                className={`shrink-0 font-semibold tabular-nums ${
                                                    esCobro
                                                        ? 'text-green-600 dark:text-green-400'
                                                        : 'text-red-600 dark:text-red-400'
                                                }`}
                                            >
                                                {esCobro ? '+ ' : '− '}
                                                {formatPesos(m.monto)}
                                            </span>
                                        </div>

                                        {m.detalle && (
                                            <div className="text-muted-foreground mt-2 max-w-prose break-all break-words text-sm">
                                                <p className={!abierto && detalleLargo ? 'line-clamp-2' : ''}>
                                                    {m.detalle}
                                                </p>
                                                {detalleLargo && (
                                                    <button
                                                        type="button"
                                                        onClick={() => toggleDetalle(m.id)}
                                                        className="text-foreground/70 hover:text-foreground mt-0.5 text-xs underline"
                                                    >
                                                        {abierto ? 'Ver menos' : 'Ver más'}
                                                    </button>
                                                )}
                                            </div>
                                        )}
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Obras', href: obrasIndex() },
    { title: 'Detalle', href: '#' },
];

ObrasShow.layout = { breadcrumbs };
