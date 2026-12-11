import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Download, Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatPesos } from '@/lib/format';
import { show as obrasShow } from '@/routes/obras';
import {
    destroy as presupuestoDestroy,
    edit as presupuestoEdit,
    pdf as presupuestoPdf,
} from '@/routes/presupuestos';
import type { BreadcrumbItem } from '@/types';

const ESTADOS: Record<string, { label: string; className: string }> = {
    borrador: {
        label: 'Borrador',
        className: 'bg-slate-500/15 text-slate-700 dark:text-slate-300',
    },
    en_revision: {
        label: 'En revisión',
        className: 'bg-amber-500/15 text-amber-700 dark:text-amber-400',
    },
    aprobado: {
        label: 'Aprobado',
        className: 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400',
    },
};

interface Item {
    id: number;
    tipo: string;
    descripcion: string;
    unidad: string;
    cantidad: string;
    precio_unitario: string;
    bonificado: boolean;
    contratista_nombre: string | null;
}

interface Rubro {
    id: number;
    nombre: string;
    descripcion: string | null;
    items: Item[];
}

interface Presupuesto {
    id: number;
    numero: number;
    version: number;
    estado: string;
    porc_beneficio: string;
    porc_anticipo: string;
    con_iva: boolean;
    validez_dias: number;
    notas: string | null;
    obra: { id: number; direccion: string };
    rubros: Rubro[];
}

interface Totales {
    costo_material: string;
    costo_mano_obra: string;
    costo: string;
    ganancia: string;
    precio_sin_iva: string;
    iva: string;
    precio: string;
    anticipo: string;
    rubros: { id: number; costo: string; precio: string }[];
}

function Tarjeta({
    titulo,
    valor,
    fuerte,
}: {
    titulo: string;
    valor: string;
    fuerte?: boolean;
}) {
    return (
        <div className="flex flex-col gap-1 rounded-xl border bg-muted/40 p-4">
            <span className="text-sm text-muted-foreground">{titulo}</span>
            <span
                className={`tabular-nums ${fuerte ? 'text-lg font-semibold' : 'font-medium'}`}
            >
                {valor}
            </span>
        </div>
    );
}

export default function PresupuestoShow({
    presupuesto,
    totales,
    editable,
}: {
    presupuesto: Presupuesto;
    totales: Totales;
    editable: boolean;
}) {
    const estado = ESTADOS[presupuesto.estado] ?? {
        label: presupuesto.estado,
        className: 'bg-muted text-muted-foreground',
    };
    const precioPorRubro = new Map(totales.rubros.map((r) => [r.id, r]));
    const [confirmandoBorrar, setConfirmandoBorrar] = useState(false);

    function borrar() {
        router.delete(presupuestoDestroy(presupuesto.id).url);
    }

    return (
        <>
            <Head title={`Presupuesto N° ${presupuesto.numero}`} />

            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                {/* Encabezado */}
                <div className="flex flex-wrap items-start justify-between gap-2">
                    <div className="flex items-start gap-2">
                        <Button
                            asChild
                            variant="ghost"
                            size="icon"
                            aria-label="Volver a la obra"
                        >
                            <Link href={obrasShow(presupuesto.obra.id)}>
                                <ArrowLeft className="size-4" />
                            </Link>
                        </Button>
                        <div>
                            <h1 className="text-xl font-semibold">
                                Presupuesto N° {presupuesto.numero}
                                <span className="font-normal text-muted-foreground">
                                    {' '}
                                    · v{presupuesto.version}
                                </span>
                            </h1>
                            <Link
                                href={obrasShow(presupuesto.obra.id)}
                                className="text-sm text-muted-foreground hover:underline"
                            >
                                {presupuesto.obra.direccion}
                            </Link>
                        </div>
                    </div>
                    <div className="flex items-center gap-2">
                        <Badge variant="secondary" className={estado.className}>
                            {estado.label}
                        </Badge>
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button size="sm" variant="outline">
                                    <Download className="size-4" />
                                    Descargar PDF
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end">
                                <DropdownMenuItem asChild>
                                    <a
                                        href={
                                            presupuestoPdf(presupuesto.id, {
                                                query: { modo: 'comun' },
                                            }).url
                                        }
                                    >
                                        Común (para el cliente)
                                    </a>
                                </DropdownMenuItem>
                                <DropdownMenuItem asChild>
                                    <a
                                        href={
                                            presupuestoPdf(presupuesto.id, {
                                                query: { modo: 'itemizado' },
                                            }).url
                                        }
                                    >
                                        Itemizado (con precios)
                                    </a>
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                        {editable && (
                            <Button asChild size="sm" variant="outline">
                                <Link href={presupuestoEdit(presupuesto.id)}>
                                    <Pencil className="size-4" />
                                    Editar
                                </Link>
                            </Button>
                        )}
                        {confirmandoBorrar ? (
                            <>
                                <Button
                                    size="sm"
                                    variant="destructive"
                                    onClick={borrar}
                                >
                                    Borrar
                                </Button>
                                <Button
                                    size="sm"
                                    variant="ghost"
                                    onClick={() => setConfirmandoBorrar(false)}
                                >
                                    No
                                </Button>
                            </>
                        ) : (
                            <Button
                                size="sm"
                                variant="ghost"
                                onClick={() => setConfirmandoBorrar(true)}
                                aria-label="Borrar presupuesto"
                            >
                                <Trash2 className="size-4" />
                            </Button>
                        )}
                    </div>
                </div>

                {/* Totales */}
                <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    <Tarjeta
                        titulo="Costo"
                        valor={formatPesos(totales.costo)}
                    />
                    <Tarjeta
                        titulo="Ganancia"
                        valor={formatPesos(totales.ganancia)}
                    />
                    <Tarjeta
                        titulo="Precio"
                        valor={formatPesos(totales.precio)}
                        fuerte
                    />
                    <Tarjeta
                        titulo="Anticipo"
                        valor={formatPesos(totales.anticipo)}
                    />
                </div>
                {Number(totales.iva) > 0 && (
                    <p className="text-sm text-muted-foreground">
                        Precio sin IVA: {formatPesos(totales.precio_sin_iva)} ·
                        IVA (21%): {formatPesos(totales.iva)}
                    </p>
                )}

                {/* Rubros */}
                {presupuesto.rubros.map((rubro) => (
                    <section
                        key={rubro.id}
                        className="flex flex-col gap-2 rounded-xl border p-4"
                    >
                        <div className="flex items-start justify-between gap-4">
                            <div>
                                <h2 className="font-medium">{rubro.nombre}</h2>
                                {rubro.descripcion && (
                                    <p className="text-sm text-muted-foreground">
                                        {rubro.descripcion}
                                    </p>
                                )}
                            </div>
                            <div className="text-right">
                                <p className="text-xs text-muted-foreground">
                                    Costo del rubro
                                </p>
                                <span className="font-semibold tabular-nums">
                                    {formatPesos(
                                        precioPorRubro.get(rubro.id)?.costo ??
                                            '0',
                                    )}
                                </span>
                            </div>
                        </div>

                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Descripción</TableHead>
                                    <TableHead>Tipo</TableHead>
                                    <TableHead className="text-right">
                                        Cant.
                                    </TableHead>
                                    <TableHead className="text-right">
                                        P. unitario
                                    </TableHead>
                                    <TableHead className="text-right">
                                        Subtotal
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {rubro.items.map((item) => (
                                    <TableRow key={item.id}>
                                        <TableCell>
                                            {item.descripcion}
                                            {item.bonificado && (
                                                <span className="text-muted-foreground">
                                                    {' '}
                                                    · bonificado
                                                </span>
                                            )}
                                            {item.contratista_nombre && (
                                                <span className="text-muted-foreground">
                                                    {' '}
                                                    · {item.contratista_nombre}
                                                </span>
                                            )}
                                        </TableCell>
                                        <TableCell className="text-muted-foreground">
                                            {item.tipo === 'mano_obra'
                                                ? 'Mano de obra'
                                                : 'Material'}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {item.tipo === 'mano_obra'
                                                ? '—'
                                                : `${Number(item.cantidad)} ${item.unidad}`}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {formatPesos(item.precio_unitario)}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {item.bonificado
                                                ? '—'
                                                : formatPesos(
                                                      Number(item.cantidad) *
                                                          Number(
                                                              item.precio_unitario,
                                                          ),
                                                  )}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </section>
                ))}

                {/* Condiciones */}
                <section className="flex flex-col gap-1 rounded-xl border p-4 text-sm text-muted-foreground">
                    <p>
                        Beneficio: {Number(presupuesto.porc_beneficio)}% ·
                        Anticipo: {Number(presupuesto.porc_anticipo)}% ·
                        Validez: {presupuesto.validez_dias} días ·{' '}
                        {presupuesto.con_iva ? 'Con IVA' : 'Sin IVA'}
                    </p>
                    {presupuesto.notas && <p>Notas: {presupuesto.notas}</p>}
                </section>
            </div>
        </>
    );
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Presupuesto', href: '#' }];

PresupuestoShow.layout = { breadcrumbs };
