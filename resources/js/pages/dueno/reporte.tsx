import AppLayout from '@/layouts/app-layout';
import { Head } from '@inertiajs/react';

// cómo es UN día del reporte (lo que arma el controlador en $dias[] = [...])
interface Dia {
    fecha: string;
    estado: string;
    planificados: number;
    cumplidos: number;
    compensados: number;
}

interface Props {
    dias: Dia[];
    porcentaje: number;
    planificados: number;
    cumplidos: number;
    compensados: number;
}

// color de la etiqueta según el estado del día (regla 9)
const colores: Record<string, string> = {
    cumplido: 'bg-green-100 text-green-800',
    compensado: 'bg-emerald-100 text-emerald-800',
    incompleto: 'bg-yellow-100 text-yellow-800',
    'no cumplido': 'bg-red-100 text-red-800',
    'en curso': 'bg-blue-100 text-blue-800',
    'sin agenda': 'bg-gray-100 text-gray-600',
};

// "2026-11-25" → "mié 25"
function nombreDia(fecha: string) {
    return new Date(fecha + 'T00:00').toLocaleDateString('es', { weekday: 'short', day: 'numeric' });
}

export default function Reporte({ dias, porcentaje, planificados, cumplidos, compensados }: Props) {
    return (
        <AppLayout>
            <Head title="Reporte" />
            <div className="mx-auto w-full max-w-5xl p-4">
                <div className="rounded-xl border bg-card p-6 shadow-sm">
                <h1 className="mb-1 text-2xl font-bold">Reporte de cumplimiento</h1>
                <p className="mb-5 text-sm text-muted-foreground">Compara lo planificado con lo realizado en los últimos 7 días.</p>

                {/* tarjetas de resumen de la semana */}
                <div className="mb-6 grid grid-cols-2 gap-3 md:grid-cols-4">
                    {[
                        ['Cumplimiento', `${porcentaje} %`],
                        ['Cumplidos', cumplidos],
                        ['Compensados', compensados],
                        ['No cumplidos', planificados - cumplidos - compensados],
                    ].map(([titulo, valor]) => (
                        <div key={String(titulo)} className="rounded-lg border bg-card p-4">
                            <p className="text-xs text-muted-foreground">{titulo}</p>
                            <p className="text-2xl font-bold" style={{ fontFamily: 'var(--font-display)' }}>{valor}</p>
                        </div>
                    ))}
                </div>

                <h2 className="mb-2 font-semibold">Detalle por día</h2>
                {/* tabla de los 7 días */}
                <table className="w-full text-left text-sm">
                    <thead className="bg-muted/60">
                        <tr>
                            <th className="p-2">Día</th>
                            <th className="p-2">Estado</th>
                            <th className="p-2">Cumplidos</th>
                            <th className="p-2">Compensados</th>
                            <th className="p-2">Planificados</th>
                            <th className="p-2">No cumplidos</th>
                        </tr>
                    </thead>
                    <tbody>
                        {dias.map((d) => (
                            <tr key={d.fecha} className="border-b">
                                <td className="p-2 capitalize">{nombreDia(d.fecha)}</td>
                                <td className="p-2">
                                    <span className={`rounded px-2 py-1 text-sm capitalize ${colores[d.estado] ?? ''}`}>
                                        {d.estado}
                                    </span>
                                </td>
                                <td className="p-2">{d.cumplidos}</td>
                                <td className="p-2">{d.compensados}</td>
                                <td className="p-2">{d.planificados}</td>
                                <td className="p-2">{d.planificados - d.cumplidos - d.compensados}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>

                {/* la fórmula, como en el wireframe */}
                <p className="mt-4 text-xs text-muted-foreground">
                    Cumplimiento = ({cumplidos} cumplidos + {compensados} compensados) ÷ {planificados} planificados × 100 = {porcentaje} %
                </p>
                </div>
            </div>
        </AppLayout>
    );
}
