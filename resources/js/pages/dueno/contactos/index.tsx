import AppLayout from '@/layouts/app-layout';
import { Head, Link } from '@inertiajs/react';

interface Contacto {
    id: number;
    nombre: string;
    relacion: string;
    telefono: string;
    predeterminado: boolean;
}

export default function Index({ contactos }: { contactos: Contacto[] }) {
    return (
        <AppLayout>
            <Head title="Mis contactos" />
            <div className="mx-auto w-full max-w-5xl p-4">
                <div className="rounded-xl border bg-card p-6 shadow-sm">
                    <div className="mb-2 flex items-center justify-between">
                        <h1 className="text-2xl font-bold">Contactos de apoyo</h1>
                        {contactos.length < 3 ? (
                            <Link href={route('dueno.contactos.create')} className="rounded-md bg-primary px-4 py-2 text-primary-foreground">
                                + Agregar contacto
                            </Link>
                        ) : (
                            <span className="cursor-not-allowed rounded-md bg-primary/40 px-4 py-2 text-primary-foreground" title="Máximo 3 contactos">
                                + Agregar contacto
                            </span>
                        )}
                    </div>
                    <p className="mb-4 text-sm opacity-70">
                        Personas de confianza que pueden cubrir salidas o comidas cuando no estás en casa. Puedes registrar hasta 3.
                    </p>
                    <p className="mb-4 text-sm">{contactos.length} de 3 contactos</p>

                    {contactos.length === 0 ? (
                        <p>No hay contactos registrados</p>
                    ) : (
                        <table className="w-full text-left">
                            <thead>
                                <tr className="border-b">
                                    <th className="p-2">Nombre</th>
                                    <th className="p-2">Relación</th>
                                    <th className="p-2">Teléfono</th>
                                    <th className="p-2">Principal</th>
                                    <th className="p-2">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                {contactos.map((contacto) => (
                                    <tr key={contacto.id} className="border-b">
                                        <td className="p-2">{contacto.nombre}</td>
                                        <td className="p-2">{contacto.relacion}</td>
                                        <td className="p-2">{contacto.telefono}</td>
                                        <td className="p-2">
                                            {contacto.predeterminado && (
                                                <span className="rounded-full bg-primary/20 px-3 py-0.5 text-xs">Principal</span>
                                            )}
                                        </td>
                                        <td className="p-2">
                                            <div className="flex items-center gap-2">
                                                <Link href={route('dueno.contactos.edit', contacto.id)}>Editar</Link>
                                                <span>·</span>
                                                <Link
                                                    href={route('dueno.contactos.destroy', contacto.id)}
                                                    method="delete"
                                                    as="button"
                                                    onBefore={() => confirm('¿Seguro que quieres borrar a este contacto?')}
                                                >
                                                    Eliminar
                                                </Link>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}

                    <div className="mt-6 rounded-lg border bg-background p-4">
                        <p className="mb-1 font-semibold">¿Cómo se usan?</p>
                        <p className="text-sm opacity-70">
                            Los contactos no tienen cuenta: tú marcas los eventos que les delegas. Si hay un contacto principal, los eventos que no puedes cubrir se le asignan automáticamente; si no, quedan «por delegar» hasta que elijas a quién.
                        </p>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
