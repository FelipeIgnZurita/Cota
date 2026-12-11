import { Head, Link, useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { type FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { index as obrasIndex, store as obrasStore } from '@/routes/obras';
import type { BreadcrumbItem } from '@/types';

const TIPOS_TRABAJO = [
    'Pintura',
    'Mampostería',
    'Impermeabilización',
    'Revoque',
    'Cambio de piso',
    'Carpintería',
    'Instalación sanitaria',
    'Instalación eléctrica',
];

interface Socio {
    id: number;
    name: string;
}

interface ParticipanteInput {
    user_id: string;
    porcentaje: string;
}

interface TrabajoInput {
    nombre: string;
    superficie_m2: string;
    custom: boolean;
}

function hoyISO(): string {
    return new Date().toISOString().slice(0, 10);
}

export default function ObrasCreate({ socios, usuarioActualId }: { socios: Socio[]; usuarioActualId: number }) {
    const { data, setData, post, processing, errors, transform } = useForm<{
        cliente_nombre: string;
        cliente_contacto: string;
        cliente_cuit: string;
        direccion: string;
        descripcion: string;
        fecha_alta: string;
        tiempo_estimado_dias: string;
        trabajos: TrabajoInput[];
        participantes: ParticipanteInput[];
    }>({
        cliente_nombre: '',
        cliente_contacto: '',
        cliente_cuit: '',
        direccion: '',
        descripcion: '',
        fecha_alta: hoyISO(),
        tiempo_estimado_dias: '',
        trabajos: [],
        // El que crea la obra arranca ya cargado como participante.
        participantes: [{ user_id: String(usuarioActualId), porcentaje: '' }],
    });

    const fieldErrors = errors as Record<string, string>;

    const sumaPorcentajes = data.participantes.reduce(
        (total, p) => total + (parseFloat(p.porcentaje) || 0),
        0,
    );
    const sumaOk = Math.round(sumaPorcentajes * 100) / 100 === 100;

    function updateParticipante(index: number, field: keyof ParticipanteInput, value: string) {
        setData(
            'participantes',
            data.participantes.map((p, i) => (i === index ? { ...p, [field]: value } : p)),
        );
    }

    function addParticipante() {
        setData('participantes', [...data.participantes, { user_id: '', porcentaje: '' }]);
    }

    function removeParticipante(index: number) {
        if (data.participantes.length === 1) {
            return;
        }
        setData(
            'participantes',
            data.participantes.filter((_, i) => i !== index),
        );
    }

    function estaFijo(nombre: string): boolean {
        return data.trabajos.some((t) => !t.custom && t.nombre === nombre);
    }

    function toggleFijo(nombre: string) {
        if (estaFijo(nombre)) {
            setData(
                'trabajos',
                data.trabajos.filter((t) => !(t.nombre === nombre && !t.custom)),
            );
        } else {
            setData('trabajos', [...data.trabajos, { nombre, superficie_m2: '', custom: false }]);
        }
    }

    function updateTrabajo(index: number, campo: 'nombre' | 'superficie_m2', valor: string) {
        setData(
            'trabajos',
            data.trabajos.map((t, i) => (i === index ? { ...t, [campo]: valor } : t)),
        );
    }

    function addCustom() {
        setData('trabajos', [...data.trabajos, { nombre: '', superficie_m2: '', custom: true }]);
    }

    function removeTrabajo(index: number) {
        setData(
            'trabajos',
            data.trabajos.filter((_, i) => i !== index),
        );
    }

    function submit(e: FormEvent) {
        e.preventDefault();
        // Limpia la bandera interna y descarta trabajos sin nombre.
        transform((d) => ({
            ...d,
            trabajos: d.trabajos
                .filter((t) => t.nombre.trim() !== '')
                .map((t) => ({ nombre: t.nombre, superficie_m2: t.superficie_m2 })),
        }));
        post(obrasStore.url());
    }

    return (
        <>
            <Head title="Nueva obra" />

            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <h1 className="text-xl font-semibold">Nueva obra</h1>

                <form onSubmit={submit} className="flex max-w-2xl flex-col gap-6">
                    {/* Cliente */}
                    <section className="flex flex-col gap-4 rounded-xl border p-4">
                        <h2 className="font-medium">Cliente</h2>
                        <div className="grid gap-2">
                            <Label htmlFor="cliente_nombre">Nombre</Label>
                            <Input
                                id="cliente_nombre"
                                value={data.cliente_nombre}
                                onChange={(e) => setData('cliente_nombre', e.target.value)}
                                placeholder="Nombre y apellido"
                            />
                            {fieldErrors.cliente_nombre && (
                                <p className="text-destructive text-sm">{fieldErrors.cliente_nombre}</p>
                            )}
                            <p className="text-muted-foreground text-xs">
                                Si ya existe un cliente con ese nombre, se reutiliza.
                            </p>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="cliente_contacto">Contacto (opcional)</Label>
                                <Input
                                    id="cliente_contacto"
                                    value={data.cliente_contacto}
                                    onChange={(e) => setData('cliente_contacto', e.target.value)}
                                    placeholder="Teléfono o email"
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="cliente_cuit">CUIT (opcional)</Label>
                                <Input
                                    id="cliente_cuit"
                                    value={data.cliente_cuit}
                                    onChange={(e) => setData('cliente_cuit', e.target.value)}
                                    placeholder="20-12345678-9"
                                />
                            </div>
                        </div>
                    </section>

                    {/* Obra */}
                    <section className="flex flex-col gap-4 rounded-xl border p-4">
                        <h2 className="font-medium">Obra</h2>
                        <div className="grid gap-2">
                            <Label htmlFor="direccion">Dirección</Label>
                            <Input
                                id="direccion"
                                value={data.direccion}
                                onChange={(e) => setData('direccion', e.target.value)}
                                placeholder="Calle y número"
                            />
                            {fieldErrors.direccion && (
                                <p className="text-destructive text-sm">{fieldErrors.direccion}</p>
                            )}
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="fecha_alta">Fecha de alta</Label>
                                <Input
                                    id="fecha_alta"
                                    type="date"
                                    max={hoyISO()}
                                    value={data.fecha_alta}
                                    onChange={(e) => setData('fecha_alta', e.target.value)}
                                />
                                {fieldErrors.fecha_alta && (
                                    <p className="text-destructive text-sm">{fieldErrors.fecha_alta}</p>
                                )}
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="tiempo_estimado_dias">Tiempo estimado (días, opcional)</Label>
                                <Input
                                    id="tiempo_estimado_dias"
                                    type="number"
                                    min={1}
                                    value={data.tiempo_estimado_dias}
                                    onChange={(e) => setData('tiempo_estimado_dias', e.target.value)}
                                    placeholder="30"
                                />
                                {fieldErrors.tiempo_estimado_dias && (
                                    <p className="text-destructive text-sm">{fieldErrors.tiempo_estimado_dias}</p>
                                )}
                            </div>
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="descripcion">Descripción / notas (opcional)</Label>
                            <Textarea
                                id="descripcion"
                                value={data.descripcion}
                                onChange={(e) => setData('descripcion', e.target.value)}
                                placeholder="Detalle general de la obra"
                            />
                        </div>
                    </section>

                    {/* Trabajos */}
                    <section className="flex flex-col gap-3 rounded-xl border p-4">
                        <h2 className="font-medium">Tipos de trabajo (opcional)</h2>
                        <p className="text-muted-foreground text-xs">
                            Tildá los que correspondan y, si querés, poné los m² de cada uno.
                        </p>

                        <div className="flex flex-col gap-2">
                            {TIPOS_TRABAJO.map((nombre) => {
                                const marcado = estaFijo(nombre);
                                const index = data.trabajos.findIndex((t) => !t.custom && t.nombre === nombre);

                                return (
                                    <div key={nombre} className="flex items-center gap-2">
                                        <label className="flex flex-1 items-center gap-2 text-sm">
                                            <Checkbox checked={marcado} onCheckedChange={() => toggleFijo(nombre)} />
                                            {nombre}
                                        </label>
                                        {marcado && (
                                            <Input
                                                type="number"
                                                min={0}
                                                step="0.01"
                                                className="w-28"
                                                value={data.trabajos[index]?.superficie_m2 ?? ''}
                                                onChange={(e) => updateTrabajo(index, 'superficie_m2', e.target.value)}
                                                placeholder="m²"
                                            />
                                        )}
                                    </div>
                                );
                            })}

                            {/* Trabajos personalizados */}
                            {data.trabajos.map((trabajo, index) =>
                                trabajo.custom ? (
                                    <div key={`custom-${index}`} className="flex items-center gap-2">
                                        <Input
                                            className="flex-1"
                                            value={trabajo.nombre}
                                            onChange={(e) => updateTrabajo(index, 'nombre', e.target.value)}
                                            placeholder="Nombre del trabajo"
                                        />
                                        <Input
                                            type="number"
                                            min={0}
                                            step="0.01"
                                            className="w-28"
                                            value={trabajo.superficie_m2}
                                            onChange={(e) => updateTrabajo(index, 'superficie_m2', e.target.value)}
                                            placeholder="m²"
                                        />
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            onClick={() => removeTrabajo(index)}
                                            aria-label="Quitar trabajo"
                                        >
                                            <Trash2 className="size-4" />
                                        </Button>
                                    </div>
                                ) : null,
                            )}
                        </div>

                        <div>
                            <Button type="button" variant="outline" size="sm" onClick={addCustom}>
                                <Plus className="size-4" />
                                Otro
                            </Button>
                        </div>
                    </section>

                    {/* Participantes */}
                    <section className="flex flex-col gap-4 rounded-xl border p-4">
                        <div className="flex items-center justify-between">
                            <h2 className="font-medium">Participantes y reparto</h2>
                            <span
                                className={
                                    sumaOk
                                        ? 'text-sm font-medium text-green-600 dark:text-green-400'
                                        : 'text-destructive text-sm font-medium'
                                }
                            >
                                Suma: {sumaPorcentajes}%
                            </span>
                        </div>

                        {data.participantes.map((participante, index) => (
                            <div key={index} className="flex items-end gap-2">
                                <div className="grid flex-1 gap-2">
                                    {index === 0 && <Label>Socio</Label>}
                                    <Select
                                        value={participante.user_id}
                                        onValueChange={(value) => updateParticipante(index, 'user_id', value)}
                                    >
                                        <SelectTrigger>
                                            <SelectValue placeholder="Elegí un socio" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {socios.map((socio) => (
                                                <SelectItem key={socio.id} value={String(socio.id)}>
                                                    {socio.name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div className="grid w-28 gap-2">
                                    {index === 0 && <Label>%</Label>}
                                    <Input
                                        type="number"
                                        min={0}
                                        max={100}
                                        step="0.01"
                                        value={participante.porcentaje}
                                        onChange={(e) => updateParticipante(index, 'porcentaje', e.target.value)}
                                        placeholder="50"
                                    />
                                </div>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    onClick={() => removeParticipante(index)}
                                    disabled={data.participantes.length === 1}
                                    aria-label="Quitar participante"
                                >
                                    <Trash2 className="size-4" />
                                </Button>
                            </div>
                        ))}

                        {fieldErrors.participantes && (
                            <p className="text-destructive text-sm">{fieldErrors.participantes}</p>
                        )}

                        <div>
                            <Button type="button" variant="outline" size="sm" onClick={addParticipante}>
                                <Plus className="size-4" />
                                Agregar participante
                            </Button>
                        </div>
                    </section>

                    <div className="flex items-center justify-end gap-2">
                        <Button type="button" variant="ghost" asChild>
                            <Link href={obrasIndex()}>Cancelar</Link>
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Guardando…' : 'Crear obra'}
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Obras', href: obrasIndex() },
    { title: 'Nueva obra', href: '#' },
];

ObrasCreate.layout = { breadcrumbs };
