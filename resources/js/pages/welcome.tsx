import { Head, Link, usePage } from '@inertiajs/react';
import {
    FileText,
    HardHat,
    ListChecks,
    Scale,
    Users,
    Wallet,
} from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { login } from '@/routes';
import { index as obras } from '@/routes/obras';

const features = [
    {
        icon: FileText,
        title: 'Presupuestos por rubro',
        description:
            'Elaborá presupuestos detallados por rubro e ítem, con cómputo de materiales y mano de obra. El beneficio, el anticipo y el IVA se calculan de forma automática.',
        color: 'text-rose-600 dark:text-rose-400',
        tint: 'bg-rose-500/10',
    },
    {
        icon: Users,
        title: 'Participantes por obra',
        description:
            'Definí quiénes participan de cada obra y su porcentaje de participación. El sistema admite múltiples participantes, no un número fijo.',
        color: 'text-rose-600 dark:text-rose-400',
        tint: 'bg-rose-500/10',
    },
    {
        icon: Wallet,
        title: 'Cobros y pagos',
        description:
            'Registrá los cobros al cliente y los pagos de la obra. Conocé en todo momento el total cobrado, el total pagado y el saldo pendiente.',
        color: 'text-rose-600 dark:text-rose-400',
        tint: 'bg-rose-500/10',
    },
    {
        icon: Scale,
        title: 'Reparto de la ganancia',
        description:
            'Al cierre de la obra, el sistema calcula la ganancia y la distribución entre los participantes según el porcentaje de cada uno.',
        color: 'text-amber-500 dark:text-amber-400',
        tint: 'bg-amber-500/10',
    },
    {
        icon: ListChecks,
        title: 'Estados de obra',
        description:
            'Seguí el ciclo completo de cada obra, desde el presupuesto inicial hasta la liquidación final, con cada estado bien diferenciado.',
        color: 'text-rose-600 dark:text-rose-400',
        tint: 'bg-rose-500/10',
    },
    {
        icon: HardHat,
        title: 'Visibilidad por participante',
        description:
            'Cada usuario accede únicamente a las obras en las que participa. La información sensible queda reservada a quienes corresponde.',
        color: 'text-rose-600 dark:text-rose-400',
        tint: 'bg-rose-500/10',
    },
];

export default function Welcome() {
    const { auth } = usePage().props;
    const cta = auth.user
        ? { href: obras(), label: 'Ir a mis obras' }
        : { href: login(), label: 'Ingresar' };

    return (
        <>
            <Head title="Cota — Gestión de obras y presupuestos" />

            <div className="relative min-h-screen overflow-hidden bg-background text-foreground">
                {/* Fondo con degradé blanco-rojo bien visible */}
                <div
                    aria-hidden
                    className="pointer-events-none absolute inset-0 -z-10 bg-gradient-to-br from-rose-200 via-rose-50 to-background dark:from-rose-950 dark:via-rose-950/40 dark:to-background"
                />
                <div
                    aria-hidden
                    className="pointer-events-none absolute -top-40 left-1/2 -z-10 size-[44rem] -translate-x-1/2 rounded-full bg-red-500/35 blur-3xl dark:bg-red-600/30"
                />
                <div
                    aria-hidden
                    className="pointer-events-none absolute top-24 -right-32 -z-10 size-96 rounded-full bg-rose-400/30 blur-3xl dark:bg-rose-700/25"
                />

                {/* Barra superior */}
                <header className="sticky top-0 z-10 border-b border-border/60 bg-background/60 backdrop-blur">
                    <div className="mx-auto flex h-16 w-full max-w-6xl items-center justify-between px-4">
                        <div className="flex items-center gap-2.5">
                            <div className="flex size-9 items-center justify-center rounded-md bg-white ring-1 ring-black/10">
                                <AppLogoIcon className="size-7" />
                            </div>
                            <span className="text-lg font-semibold tracking-tight">
                                <span className="text-rose-600 dark:text-rose-400">
                                    C
                                </span>
                                ota
                            </span>
                        </div>

                        <Button asChild>
                            <Link href={cta.href}>{cta.label}</Link>
                        </Button>
                    </div>
                </header>

                {/* Hero */}
                <main>
                    <section className="mx-auto w-full max-w-6xl px-4 py-16 sm:py-24">
                        <div className="mx-auto max-w-3xl text-center">
                            {auth.user ? (
                                <>
                                    <h1 className="text-4xl font-semibold tracking-tight text-balance sm:text-5xl">
                                        Bienvenido,{' '}
                                        <span className="text-rose-600 dark:text-rose-400">
                                            {auth.user.name}
                                        </span>
                                    </h1>
                                    <p className="mx-auto mt-5 max-w-2xl text-lg text-pretty text-muted-foreground">
                                        Entrá a tus obras para seguir
                                        presupuestos, cobros y pagos.
                                    </p>
                                </>
                            ) : (
                                <>
                                    <h1 className="text-4xl font-semibold tracking-tight text-balance sm:text-5xl">
                                        Presupuestá tus{' '}
                                        <span className="text-rose-600 dark:text-rose-400">
                                            obras
                                        </span>
                                        , controlá las cuentas y repartí{' '}
                                        <span className="text-amber-500 dark:text-amber-400">
                                            la ganancia
                                        </span>
                                    </h1>
                                    <p className="mx-auto mt-5 max-w-2xl text-lg text-pretty text-muted-foreground">
                                        Cota es el software para gestionar obras
                                        de principio a fin: presupuestos por
                                        rubro, cobros y pagos, estados de obra y
                                        el reparto entre los participantes. Todo
                                        en pesos y en un solo lugar.
                                    </p>
                                </>
                            )}
                            <div className="mt-8 flex flex-wrap items-center justify-center gap-3">
                                <Button asChild size="lg">
                                    <Link href={cta.href}>{cta.label}</Link>
                                </Button>
                            </div>
                        </div>
                    </section>

                    {/* Características */}
                    <section className="mx-auto w-full max-w-6xl px-4 pb-20">
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {features.map((feature) => (
                                <div
                                    key={feature.title}
                                    className="rounded-xl border border-border bg-card/70 p-6 text-card-foreground shadow-sm backdrop-blur transition-colors hover:border-primary/40"
                                >
                                    <div
                                        className={`flex size-10 items-center justify-center rounded-lg ${feature.tint} ${feature.color}`}
                                    >
                                        <feature.icon className="size-5" />
                                    </div>
                                    <h3 className="mt-4 font-semibold">
                                        {feature.title}
                                    </h3>
                                    <p className="mt-2 text-sm text-muted-foreground">
                                        {feature.description}
                                    </p>
                                </div>
                            ))}
                        </div>
                    </section>
                </main>

                {/* Pie */}
                <footer className="border-t border-border/60">
                    <div className="mx-auto flex w-full max-w-6xl flex-col items-center justify-between gap-2 px-4 py-6 text-sm text-muted-foreground sm:flex-row">
                        <span>© {new Date().getFullYear()} Cota</span>
                        <span>Acceso privado</span>
                    </div>
                </footer>
            </div>
        </>
    );
}
