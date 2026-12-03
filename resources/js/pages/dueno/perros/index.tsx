import AppLayout from '@/layouts/app-layout';
import { Head, Link } from '@inertiajs/react';

interface Perro {
    id: number;
    nombre: string;
    fecha_nacimiento: string;
    peso_kg: string;
    edad: string;
    raza: { nombre: string };
}

const botonPrimario = 'rounded-md bg-primary px-4 py-2 text-primary-foreground';
const botonSecundario = 'rounded-md border border-primary px-3 py-1 text-sm text-primary';

export default function Index({ perros, edades }: { perros: Perro[]; edades: Record<number, string> }) {
    return (
        <AppLayout>
            <Head title="Mis perros" />
            <div className="mx-auto w-full max-w-5xl p-4">
                <div className="rounded-xl border bg-card p-6 shadow-sm">
                    <div className="mb-2 flex items-center justify-between">
                        <h1 className="text-2xl font-bold">Mis perros</h1>
                        {perros.length < 2 ? (
                            <Link href={route('dueno.perros.create')} className={botonPrimario}>
                                Nuevo perro
                            </Link>
                        ) : (
                            <span className={`cursor-not-allowed bg-primary/40 ${botonPrimario}`} title="Máximo 2 perros">
                                Nuevo perro
                            </span>
                        )}
                    </div>
                    <p className="mb-6 text-sm opacity-70">
                        Registra a tus perros con su raza, fecha de nacimiento y peso. Puedes tener hasta 2 perros.
                    </p>

                    {perros.length === 0 ? (
                        <p>No hay perros registrados.</p>
                    ) : (
                        <div className="flex flex-col gap-4">
                            {perros.map((perro) => (
                                <div key={perro.id} className="rounded-lg border bg-background p-4">
                                    <h2 className="mb-2 text-lg font-semibold">{perro.nombre}</h2>
                                    <div className="mb-3 grid grid-cols-2 gap-2 text-sm sm:grid-cols-4">
                                        <p>Raza: {perro.raza.nombre}</p>
                                        <p>Edad: {edades[perro.id]}</p>
                                        <p>Nacimiento: {perro.fecha_nacimiento.slice(0, 10)}</p>
                                        <p>Peso: {perro.peso_kg} kg</p>
                                    </div>
                                    <div className="flex flex-wrap gap-2">
                                        <Link href={route('dueno.perros.edit', perro.id)} className={botonSecundario}>
                                            Editar
                                        </Link>
                                        <Link
                                            href={route('dueno.perros.enfermedades.index', perro.id)}
                                            className={botonSecundario}
                                        >
                                            Enfermedades
                                        </Link>
                                        <Link
                                            href={route('dueno.perros.destroy', perro.id)}
                                            method="delete"
                                            as="button"
                                            className={botonSecundario}
                                            onBefore={() => confirm('¿Seguro que quieres borrar a este perro?')}
                                        >
                                            Borrar
                                        </Link>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}