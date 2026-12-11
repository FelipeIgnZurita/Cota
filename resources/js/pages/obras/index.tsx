import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';

import { Progreso } from '@/components/progreso';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatFecha } from '@/lib/format';
import { estadoObra } from '@/lib/obras';
import {
    create as obrasCreate,
    index as obrasIndex,
    show as obrasShow,
} from '@/routes/obras';
import type { BreadcrumbItem } from '@/types';

interface ObraListItem {
    id: number;
    direccion: string;
    estado: string;
    cliente: string;
    participantes: string[];
    avance: number | null;
    fecha_alta: string;
    fecha_terminada: string | null;
}

interface Resumen {
    total: number;
    completadas: number;
    en_curso: number;
    canceladas: number;
}

function mostrarParticipantes(nombres: string[]): string {
    if (nombres.length <= 2) {
        return nombres.join(', ');
    }

    return `${nombres.length} participantes`;
}

export default function ObrasIndex({
    obras,
    resumen,
}: {
    obras: ObraListItem[];
    resumen: Resumen;
}) {
    return (
        <>
            <Head title="Obras" />

            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-xl font-semibold">Obras</h1>
                        <p className="text-sm text-muted-foreground">
                            {resumen.total === 0
                                ? 'Sin obras cargadas'
                                : `${resumen.total} ${resumen.total === 1 ? 'obra' : 'obras'} · ${resumen.completadas} completadas · ${resumen.en_curso} en curso · ${resumen.canceladas} canceladas`}
                        </p>
                    </div>
                    <Button asChild size="sm">
                        <Link href={obrasCreate()}>
                            <Plus className="size-4" />
                            Nueva obra
                        </Link>
                    </Button>
                </div>

                {obras.length === 0 ? (
                    <div className="flex flex-1 flex-col items-center justify-center gap-2 rounded-xl border border-dashed p-12 text-center">
                        <p className="font-medium">Todavía no hay obras</p>
                        <p className="text-sm text-muted-foreground">
                            Cuando crees una obra va a aparecer acá.
                        </p>
                        <Button asChild size="sm" className="mt-2">
                            <Link href={obrasCreate()}>
                                <Plus className="size-4" />
                                Nueva obra
                            </Link>
                        </Button>
                    </div>
                ) : (
                    <div className="rounded-xl border">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Obra</TableHead>
                                    <TableHead>Cliente</TableHead>
                                    <TableHead>Estado</TableHead>
                                    <TableHead>Avance</TableHead>
                                    <TableHead>Participantes</TableHead>
                                    <TableHead>Alta</TableHead>
                                    <TableHead>Fin</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {obras.map((obra) => {
                                    const estado = estadoObra(obra.estado);

                                    return (
                                        <TableRow key={obra.id}>
                                            <TableCell className="font-medium">
                                                <Link
                                                    href={obrasShow(obra.id)}
                                                    className="hover:underline"
                                                >
                                                    {obra.direccion}
                                                </Link>
                                            </TableCell>
                                            <TableCell className="text-muted-foreground">
                                                {obra.cliente}
                                            </TableCell>
                                            <TableCell>
                                                <Badge
                                                    variant="secondary"
                                                    className={estado.className}
                                                >
                                                    {estado.label}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="w-32">
                                                {obra.avance !== null ? (
                                                    <div className="flex items-center gap-2">
                                                        <Progreso
                                                            valor={obra.avance}
                                                            className="w-20"
                                                        />
                                                        <span className="text-xs text-muted-foreground tabular-nums">
                                                            {obra.avance}%
                                                        </span>
                                                    </div>
                                                ) : (
                                                    <span className="text-muted-foreground">
                                                        —
                                                    </span>
                                                )}
                                            </TableCell>
                                            <TableCell className="text-muted-foreground">
                                                {mostrarParticipantes(
                                                    obra.participantes,
                                                )}
                                            </TableCell>
                                            <TableCell className="text-muted-foreground tabular-nums">
                                                {formatFecha(obra.fecha_alta)}
                                            </TableCell>
                                            <TableCell className="text-muted-foreground tabular-nums">
                                                {obra.fecha_terminada ? (
                                                    formatFecha(
                                                        obra.fecha_terminada,
                                                    )
                                                ) : (
                                                    <span className="text-muted-foreground">
                                                        —
                                                    </span>
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    );
                                })}
                            </TableBody>
                        </Table>
                    </div>
                )}
            </div>
        </>
    );
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Obras', href: obrasIndex() }];

ObrasIndex.layout = { breadcrumbs };
