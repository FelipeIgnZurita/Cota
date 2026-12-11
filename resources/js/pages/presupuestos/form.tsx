import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Plus, Trash2 } from 'lucide-react';
import { useEffect, type FormEvent } from 'react';

import { MoneyInput } from '@/components/money-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { formatPesos } from '@/lib/format';
import { show as obrasShow } from '@/routes/obras';
import { store as presupuestoStore, update as presupuestoUpdate } from '@/routes/presupuestos';
import type { BreadcrumbItem } from '@/types';

interface ItemInput {
    tipo: string;
    descripcion: string;
    unidad: string;
    cantidad: string;
    precio_unitario: string;
    contratista_nombre: string;
    bonificado: boolean;
}

interface RubroInput {
    nombre: string;
    descripcion: string;
    items: ItemInput[];
}

interface PresupuestoData {
    porc_beneficio: string;
    porc_anticipo: string;
    con_iva: boolean;
    validez_dias: string;
    notas: string;
    rubros: RubroInput[];
}

interface Props {
    obra: { id: number; direccion: string };
    presupuesto:
        | (PresupuestoData & {
              id: number;
              rubros: (RubroInput & { items: (ItemInput & { contratista_nombre: string | null })[] })[];
          })
        | null;
}

function itemVacio(): ItemInput {
    return {
        tipo: 'material',
        descripcion: '',
        unidad: 'U',
        cantidad: '',
        precio_unitario: '',
        contratista_nombre: '',
        bonificado: false,
    };
}

function rubroVacio(): RubroInput {
    return { nombre: '', descripcion: '', items: [itemVacio()] };
}

function aCentavos(valor: string): number {
    const n = parseFloat(valor);

    return Number.isFinite(n) ? Math.round(n * 100) : 0;
}

export default function PresupuestoForm({ obra, presupuesto }: Props) {
    const esEdicion = presupuesto !== null;

    const { data, setData, post, put, processing, errors } = useForm<PresupuestoData>(
        presupuesto
            ? {
                  porc_beneficio: presupuesto.porc_beneficio,
                  porc_anticipo: presupuesto.porc_anticipo,
                  con_iva: presupuesto.con_iva,
                  validez_dias: String(presupuesto.validez_dias),
                  notas: presupuesto.notas ?? '',
                  rubros: presupuesto.rubros.map((r) => ({
                      nombre: r.nombre,
                      descripcion: r.descripcion ?? '',
                      items: r.items.map((i) => ({
                          tipo: i.tipo,
                          descripcion: i.descripcion,
                          unidad: i.unidad,
                          cantidad: String(i.cantidad),
                          precio_unitario: String(i.precio_unitario),
                          contratista_nombre: i.contratista_nombre ?? '',
                          bonificado: i.bonificado,
                      })),
                  })),
              }
            : {
                  porc_beneficio: '20',
                  porc_anticipo: '50',
                  con_iva: false,
                  validez_dias: '10',
                  notas: '',
                  rubros: [rubroVacio()],
              },
    );

    const fieldErrors = errors as Record<string, string>;

    // Borrador local: si salís sin guardar, al volver seguís donde estabas (solo al crear).
    const draftKey = `cota:draft-presupuesto:obra:${obra.id}`;

    useEffect(() => {
        if (esEdicion) {
            return;
        }
        try {
            const guardado = localStorage.getItem(draftKey);
            if (guardado) {
                setData(JSON.parse(guardado) as PresupuestoData);
            }
        } catch {
            // Ignoramos: el borrador es solo una comodidad.
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    useEffect(() => {
        if (esEdicion) {
            return;
        }
        try {
            localStorage.setItem(draftKey, JSON.stringify(data));
        } catch {
            // Ignoramos.
        }
    }, [data, esEdicion, draftKey]);

    function limpiarBorrador() {
        try {
            localStorage.removeItem(draftKey);
        } catch {
            // Ignoramos.
        }
    }

    // Vista previa en centavos enteros (los cálculos oficiales los hace el servidor).
    let costoCentavos = 0;
    for (const rubro of data.rubros) {
        for (const item of rubro.items) {
            if (item.bonificado) {
                continue;
            }
            const cantidad = parseFloat(item.cantidad) || 0;
            costoCentavos += Math.round(cantidad * aCentavos(item.precio_unitario));
        }
    }
    const precioCentavos = Math.round(costoCentavos * (1 + (parseFloat(data.porc_beneficio) || 0) / 100));
    const anticipoCentavos = Math.round(precioCentavos * ((parseFloat(data.porc_anticipo) || 0) / 100));
    const gananciaCentavos = precioCentavos - costoCentavos;


    function setRubros(rubros: RubroInput[]) {
        setData('rubros', rubros);
    }

    function updateRubro(ri: number, campo: 'nombre' | 'descripcion', valor: string) {
        setRubros(data.rubros.map((r, i) => (i === ri ? { ...r, [campo]: valor } : r)));
    }

    function updateItem(ri: number, ii: number, campo: keyof ItemInput, valor: string | boolean) {
        setRubros(
            data.rubros.map((r, i) =>
                i === ri
                    ? { ...r, items: r.items.map((it, j) => (j === ii ? { ...it, [campo]: valor } : it)) }
                    : r,
            ),
        );
    }

    // La mano de obra es un precio global (lo pasa el contratista, sin cantidad/unidad).
    function cambiarTipoItem(ri: number, ii: number, tipo: string) {
        setRubros(
            data.rubros.map((r, i) =>
                i === ri
                    ? {
                          ...r,
                          items: r.items.map((it, j) =>
                              j === ii
                                  ? {
                                        ...it,
                                        tipo,
                                        unidad: tipo === 'mano_obra' ? 'global' : 'U',
                                        cantidad: tipo === 'mano_obra' ? '1' : it.cantidad,
                                    }
                                  : it,
                          ),
                      }
                    : r,
            ),
        );
    }

    function addRubro() {
        setRubros([...data.rubros, rubroVacio()]);
    }

    function removeRubro(ri: number) {
        if (data.rubros.length === 1) {
            return;
        }
        setRubros(data.rubros.filter((_, i) => i !== ri));
    }

    function addItem(ri: number) {
        setRubros(data.rubros.map((r, i) => (i === ri ? { ...r, items: [...r.items, itemVacio()] } : r)));
    }

    function removeItem(ri: number, ii: number) {
        setRubros(
            data.rubros.map((r, i) =>
                i === ri && r.items.length > 1 ? { ...r, items: r.items.filter((_, j) => j !== ii) } : r,
            ),
        );
    }

    function submit(e: FormEvent) {
        e.preventDefault();
        if (esEdicion && presupuesto) {
            put(presupuestoUpdate(presupuesto.id).url);
        } else {
            post(presupuestoStore(obra.id).url, { onSuccess: limpiarBorrador });
        }
    }

    return (
        <>
            <Head title={esEdicion ? 'Editar presupuesto' : 'Nuevo presupuesto'} />

            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex items-start gap-2">
                    <Button asChild variant="ghost" size="icon" aria-label="Volver a la obra">
                        <Link href={obrasShow(obra.id)}>
                            <ArrowLeft className="size-4" />
                        </Link>
                    </Button>
                    <div>
                        <h1 className="text-xl font-semibold">
                            {esEdicion ? 'Editar presupuesto' : 'Nuevo presupuesto'}
                        </h1>
                        <p className="text-muted-foreground text-sm">{obra.direccion}</p>
                    </div>
                </div>

                <form onSubmit={submit} className="flex flex-col gap-4">
                    {/* Rubros */}
                    {data.rubros.map((rubro, ri) => (
                        <section key={ri} className="flex flex-col gap-4 rounded-xl border p-4">
                            <div className="flex items-start gap-2">
                                <div className="grid flex-1 gap-2">
                                    <Label>Rubro</Label>
                                    <Input
                                        value={rubro.nombre}
                                        onChange={(e) => updateRubro(ri, 'nombre', e.target.value)}
                                        placeholder="Nombre del rubro (ej: Pintura)"
                                    />
                                    {fieldErrors[`rubros.${ri}.nombre`] && (
                                        <p className="text-destructive text-sm">
                                            {fieldErrors[`rubros.${ri}.nombre`]}
                                        </p>
                                    )}
                                    <Textarea
                                        value={rubro.descripcion}
                                        onChange={(e) => updateRubro(ri, 'descripcion', e.target.value)}
                                        placeholder="Descripción (opcional)"
                                    />
                                </div>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    className="mt-6"
                                    onClick={() => removeRubro(ri)}
                                    disabled={data.rubros.length === 1}
                                    aria-label="Quitar rubro"
                                >
                                    <Trash2 className="size-4" />
                                </Button>
                            </div>

                            {/* Ítems del rubro */}
                            <div className="flex flex-col gap-3">
                                {rubro.items.map((item, ii) => (
                                    <div key={ii} className="flex flex-col gap-2 rounded-lg border p-3">
                                        <div className="flex items-center justify-between gap-2">
                                            <ToggleGroup
                                                type="single"
                                                variant="outline"
                                                size="sm"
                                                value={item.tipo}
                                                onValueChange={(v) => v && cambiarTipoItem(ri, ii, v)}
                                            >
                                                <ToggleGroupItem value="material">Material</ToggleGroupItem>
                                                <ToggleGroupItem value="mano_obra">Mano de obra</ToggleGroupItem>
                                            </ToggleGroup>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                onClick={() => removeItem(ri, ii)}
                                                disabled={rubro.items.length === 1}
                                                aria-label="Quitar línea"
                                            >
                                                <Trash2 className="size-4" />
                                            </Button>
                                        </div>

                                        <Textarea
                                            value={item.descripcion}
                                            onChange={(e) => updateItem(ri, ii, 'descripcion', e.target.value)}
                                            placeholder="Descripción de la línea"
                                        />
                                        {fieldErrors[`rubros.${ri}.items.${ii}.descripcion`] && (
                                            <p className="text-destructive text-sm">
                                                {fieldErrors[`rubros.${ri}.items.${ii}.descripcion`]}
                                            </p>
                                        )}

                                        {item.tipo === 'material' ? (
                                            <div className="grid gap-2 sm:grid-cols-3">
                                                <Input
                                                    value={item.unidad}
                                                    onChange={(e) => updateItem(ri, ii, 'unidad', e.target.value)}
                                                    placeholder="Unidad"
                                                />
                                                <Input
                                                    type="number"
                                                    min={0}
                                                    step="0.01"
                                                    value={item.cantidad}
                                                    onChange={(e) => updateItem(ri, ii, 'cantidad', e.target.value)}
                                                    placeholder="Cantidad"
                                                />
                                                <MoneyInput
                                                    value={item.precio_unitario}
                                                    onChange={(raw) => updateItem(ri, ii, 'precio_unitario', raw)}
                                                    placeholder="Precio unit."
                                                />
                                            </div>
                                        ) : (
                                            <>
                                                <MoneyInput
                                                    value={item.precio_unitario}
                                                    onChange={(raw) => updateItem(ri, ii, 'precio_unitario', raw)}
                                                    placeholder="Precio (lo pasa el contratista)"
                                                />
                                                <Input
                                                    value={item.contratista_nombre}
                                                    onChange={(e) =>
                                                        updateItem(ri, ii, 'contratista_nombre', e.target.value)
                                                    }
                                                    placeholder="Contratista (opcional)"
                                                />
                                            </>
                                        )}

                                        {(fieldErrors[`rubros.${ri}.items.${ii}.cantidad`] ||
                                            fieldErrors[`rubros.${ri}.items.${ii}.precio_unitario`]) && (
                                            <p className="text-destructive text-sm">
                                                {fieldErrors[`rubros.${ri}.items.${ii}.cantidad`] ??
                                                    fieldErrors[`rubros.${ri}.items.${ii}.precio_unitario`]}
                                            </p>
                                        )}

                                        <label className="flex items-center gap-2 text-sm">
                                            <Checkbox
                                                checked={item.bonificado}
                                                onCheckedChange={(v) => updateItem(ri, ii, 'bonificado', v === true)}
                                            />
                                            Bonificado{' '}
                                            <span className="text-muted-foreground">(no se cobra)</span>
                                        </label>
                                    </div>
                                ))}

                                <Button type="button" variant="outline" size="sm" onClick={() => addItem(ri)}>
                                    <Plus className="size-4" />
                                    Agregar línea
                                </Button>
                            </div>
                        </section>
                    ))}

                    {fieldErrors.rubros && <p className="text-destructive text-sm">{fieldErrors.rubros}</p>}

                    <div>
                        <Button type="button" variant="outline" size="sm" onClick={addRubro}>
                            <Plus className="size-4" />
                            Agregar rubro
                        </Button>
                    </div>

                    {/* Condiciones + vista previa */}
                    <section className="grid gap-4 rounded-xl border p-4 lg:grid-cols-2">
                        <div className="flex flex-col gap-4">
                            <h2 className="font-medium">Condiciones</h2>
                            <div className="grid grid-cols-2 gap-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="porc_beneficio">% Beneficio</Label>
                                    <Input
                                        id="porc_beneficio"
                                        type="number"
                                        min={0}
                                        step="0.01"
                                        value={data.porc_beneficio}
                                        onChange={(e) => setData('porc_beneficio', e.target.value)}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="porc_anticipo">% Anticipo</Label>
                                    <Input
                                        id="porc_anticipo"
                                        type="number"
                                        min={0}
                                        max={100}
                                        step="0.01"
                                        value={data.porc_anticipo}
                                        onChange={(e) => setData('porc_anticipo', e.target.value)}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="validez_dias">Validez (días)</Label>
                                    <Input
                                        id="validez_dias"
                                        type="number"
                                        min={1}
                                        value={data.validez_dias}
                                        onChange={(e) => setData('validez_dias', e.target.value)}
                                    />
                                </div>
                                <label className="mt-6 flex items-center gap-2 text-sm">
                                    <Checkbox
                                        checked={data.con_iva}
                                        onCheckedChange={(v) => setData('con_iva', v === true)}
                                    />
                                    Con IVA
                                </label>
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="notas">Notas (opcional)</Label>
                                <Textarea
                                    id="notas"
                                    value={data.notas}
                                    onChange={(e) => setData('notas', e.target.value)}
                                />
                            </div>
                        </div>

                        <div className="bg-muted/40 flex flex-col gap-2 rounded-xl border p-4">
                            <h2 className="font-medium">Vista previa</h2>
                            <div className="flex justify-between text-sm">
                                <span className="text-muted-foreground">Costo</span>
                                <span className="tabular-nums">{formatPesos(costoCentavos / 100)}</span>
                            </div>
                            <div className="flex justify-between text-sm">
                                <span className="text-muted-foreground">Se cobrá</span>
                                <span className="font-semibold tabular-nums">{formatPesos(precioCentavos / 100)}</span>
                            </div>
                            <div className="flex justify-between text-sm">
                                <span className="text-muted-foreground">Ganancia</span>
                                <span className="tabular-nums">{formatPesos(gananciaCentavos / 100)}</span>
                            </div>

                            <div className="flex justify-between text-sm">
                                <span className="text-muted-foreground">Anticipo</span>
                                <span className="tabular-nums">{formatPesos(anticipoCentavos / 100)}</span>
                            </div>
                        </div>
                    </section>

                    <div className="flex items-center justify-end gap-2">
                        <Button type="button" variant="ghost" asChild>
                            <Link href={obrasShow(obra.id)}>Cancelar</Link>
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Guardando…' : esEdicion ? 'Guardar cambios' : 'Crear presupuesto'}
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Presupuesto', href: '#' }];

PresupuestoForm.layout = { breadcrumbs };
