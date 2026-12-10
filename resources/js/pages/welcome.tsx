import { Head, Link, usePage } from '@inertiajs/react';
import { ClipboardCheck, HeartHandshake, LogIn, Building2 } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import ThemeToggle from '@/components/theme-toggle';
import PoliticaPrivacidadModal from '@/components/politica-privacidad-modal';
import { Button } from '@/components/ui/button';
import { dashboard, login } from '@/routes';

const PASOS = [
    {
        titulo: 'Check-in diario',
        texto: 'Desde la app móvil, la persona trabajadora indica cómo se siente en su jornada. Toma menos de un minuto.',
    },
    {
        titulo: 'Triaje automático',
        texto: 'Reglas fijas clasifican cada situación en verde, amarillo o rojo. No diagnostican: solo avisan cuándo conviene apoyo.',
    },
    {
        titulo: 'Atención profesional',
        texto: 'Los casos amarillos y rojos llegan a este panel, donde el profesional designado, según corresponda, los toma, registra el acompañamiento y deriva. Las decisiones finales las toma la institución de prevención.',
    },
];

const DIRECTORIO = [
    {
        nombre: 'ACHS',
        detalle: 'Asociación Chilena de Seguridad.',
    },
    {
        nombre: 'Mutual de Seguridad CChC',
        detalle: 'Atención por origen laboral.',
    },
    {
        nombre: 'IST',
        detalle: 'Instituto de Seguridad del Trabajo.',
    },
];

export default function Welcome() {
    const { auth, name } = usePage().props;

    return (
        <>
            <Head title="Seguimiento y prevención del bienestar integral" />
            <div className="min-h-screen bg-background text-foreground">
                <header className="sticky top-0 z-10 border-b bg-background/90 backdrop-blur">
                    <nav className="mx-auto flex max-w-5xl items-center justify-between px-4 py-3">
                        <Link
                            href="/"
                            className="flex items-center gap-2 font-semibold"
                        >
                            <AppLogoIcon className="size-8 fill-teal-600" />
                            <span className="text-lg">{name}</span>
                        </Link>
                        <div className="flex items-center gap-2">
                            <ThemeToggle />
                            {auth.user ? (
                                <Button asChild>
                                    <Link href={dashboard()}>Ir al panel</Link>
                                </Button>
                            ) : (
                                <Button asChild>
                                    <Link href={login()}>
                                        <LogIn /> Ingresar
                                    </Link>
                                </Button>
                            )}
                        </div>
                    </nav>
                </header>

                <main className="mx-auto max-w-5xl space-y-16 px-4 py-12">
                    <section className="space-y-4 text-center">
                        <p className="text-sm font-medium tracking-wide text-teal-600 uppercase">
                            Programa de seguimiento y prevención
                        </p>
                        <h1 className="text-3xl font-semibold tracking-tight sm:text-4xl">
                            {name}: bienestar integral de la persona trabajadora
                        </h1>
                        <p className="mx-auto max-w-2xl text-muted-foreground">
                            {name} es un programa para el seguimiento y la
                            prevención del bienestar integral de quienes
                            trabajan. Conecta un check-in diario con un equipo
                            profesional que acompaña a quien lo necesita, y
                            apoya la gestión de cada caso con la institución de
                            prevención que corresponda (ACHS, Mutual de
                            Seguridad CChC o IST).
                        </p>
                        <p className="mx-auto max-w-2xl text-sm text-muted-foreground">
                            Versión preliminar, en etapa de pruebas.
                        </p>
                        <div className="flex flex-wrap justify-center gap-3">
                            {!auth.user && (
                                <Button size="lg" asChild>
                                    <Link href={login()}>
                                        <LogIn /> Ingresar al panel
                                    </Link>
                                </Button>
                            )}
                            <PoliticaPrivacidadModal className="h-10" />
                        </div>
                    </section>

                    <section className="space-y-6">
                        <h2 className="flex items-center gap-2 text-2xl font-semibold">
                            <ClipboardCheck className="text-teal-600" /> Cómo se
                            usa
                        </h2>
                        <ol className="grid gap-4 md:grid-cols-3">
                            {PASOS.map((p, i) => (
                                <li
                                    key={p.titulo}
                                    className="rounded-lg border p-4"
                                >
                                    <p className="text-sm font-medium text-teal-600">
                                        Paso {i + 1}
                                    </p>
                                    <h3 className="mt-1 font-semibold">
                                        {p.titulo}
                                    </h3>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        {p.texto}
                                    </p>
                                </li>
                            ))}
                        </ol>
                        <p className="text-sm text-muted-foreground">
                            Las personas trabajadoras usan la app móvil; los
                            profesionales y supervisores ingresan a este panel
                            con su correo y contraseña. La empresa o el
                            empleador nunca ve las respuestas individuales.
                        </p>
                    </section>

                    <section className="space-y-6">
                        <h2 className="flex items-center gap-2 text-2xl font-semibold">
                            <HeartHandshake className="text-teal-600" />{' '}
                            Instituciones de prevención
                        </h2>
                        <ul className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            {DIRECTORIO.map((d) => (
                                <li
                                    key={d.nombre}
                                    className="flex items-start gap-3 rounded-lg border p-4"
                                >
                                    <Building2 className="mt-0.5 size-4 shrink-0 text-teal-600" />
                                    <div>
                                        <p className="font-semibold">
                                            {d.nombre}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {d.detalle}
                                        </p>
                                    </div>
                                </li>
                            ))}
                        </ul>
                        <p className="text-sm text-muted-foreground">
                            {name} no reemplaza la atención de urgencia. La
                            decisión de cómo orientar y derivar cada situación
                            corresponde a la institución de prevención que
                            corresponda. Contacto: informaciones@raentech.cl.
                        </p>
                    </section>
                </main>

                <footer className="border-t py-6 text-center text-sm text-muted-foreground">
                    <p>
                        {name} · Raen Tech ·{' '}
                        <span className="inline-block">
                            <PoliticaPrivacidadModal className="h-auto border-0 p-0 text-sm font-normal underline shadow-none hover:bg-transparent" />
                        </span>
                    </p>
                </footer>
            </div>
        </>
    );
}
