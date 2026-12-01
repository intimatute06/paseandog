<?php

namespace App\Http\Controllers\Dueno;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ReporteController extends Controller
{
    public function index(Request $request)
    {
        $eventos = $request->user()->agenda()
            ->where('fecha', '>=', today()->subDays(6)->toDateString())
            ->where('fecha', '<=', today()->toDateString())
            ->with('agendaperro')
            ->get();

        //recorre cada evento y lo pone en el grupo que le toque, SEPARA eventos por dia
        $porDia = $eventos->groupBy(fn($e) => $e->fecha->toDateString());

        //recorrer los 7 dias 
        $dias = [];
        // de hace 6 dias hasta hoy en orden, para definir su estado
        for ($i = 6; $i >= 0; $i--) {
            $dia = today()->subDays($i);
            $clave = $dia->toDateString();

            $eventosDia = $porDia->get($clave, collect());

            //todos los estados de los perros de ese dia, JUNTA estados por dia
            $estados = $eventosDia->flatMap(fn($e) => $e->agendaperro->pluck('estado'));

            //estado del dia
            $esHoy = $dia->isToday();

            if ($estados->isEmpty()) {
                $estado = 'sin agenda';
            } elseif ($estados->contains('omitido') || (! $esHoy && $estados->contains('pendiente'))) {
                //un dia que ya paso y quedo pendiente
                $estado = 'no cumplido';
            } elseif ($esHoy && $estados->contains('pendiente')) {
                $estado = 'en curso';
            } elseif ($estados->contains('incompleto')) {
                $compensaciones = $eventosDia->where('tipo', 'compensacion');

                $compensado = $compensaciones->isNotEmpty(); // hay compensaciones

                foreach ($compensaciones as $e) {
                    foreach ($e->agendaperro as $ap) {
                        if ($ap->estado !== 'cumplido') {
                            $compensado = false; //si un perrono cumple  el dia no queda compensado
                        }
                    }
                }

                if ($compensado) {
                    $estado = 'compensado';
                } else {
                    $estado = 'incompleto';
                }
            } else {
                $estado = 'cumplido';
            }

            //conteo de eventos para el calculo
            $planificados = 0;
            $cumplidos = 0;
            $compensados = 0;

            foreach ($eventosDia as $e) {
                if ($e->tipo === 'compensacion') {
                    continue; //compensaciones no son planificados
                }
                $planificados++;

                //estados de los perros de este evento
                $estadosEven = $e->agendaperro->pluck('estado');

                //todos los perros de este evento estan cumplidos
                $todosCumplidos = true;
                foreach ($estadosEven as $s) {
                    if ($s !== 'cumplido') {
                        $todosCumplidos = false;
                    }
                }

                    if ($todosCumplidos) {
                        $cumplidos++;
                    } elseif ($estadosEven->contains('incompleto')) {
                        //busca la compensacion que compensa a un paseo incompleto por el id
                        $comp = $eventosDia->firstWhere('compensa_agenda_id', $e->id);
                        //si los dos perros cumplieron esta compensada
                        if ($comp && $comp->agendaperro->every(fn($ap) => $ap->estado === 'cumplido')) {
                            $compensados++;
                        }
                    }
                }
                //guardar ese dia con sus eventos
                $dias[] = [
                    'fecha'        => $clave,
                    'estado'       => $estado,
                    'planificados' => $planificados,
                    'cumplidos'    => $cumplidos,
                    'compensados'  => $compensados,
                ];
            }
        //sumar los numeros de la semana
        $totalPlanificados = 0;
        $totalCumplidos = 0;
        $totalCompensados = 0;

        foreach($dias as $d){
            $totalPlanificados += $d['planificados'];
            $totalCumplidos += $d['cumplidos'];
            $totalCompensados += $d['compensados'];
        }
        if($totalPlanificados > 0){
            $porcentaje = round(($totalCumplidos+$totalCompensados)/$totalPlanificados*100);

        }else{
            $porcentaje = 0; //no hay nada planificado
        }

        return Inertia::render('dueno/reporte',[
            'dias' => $dias,
            'porcentaje' => $porcentaje,
            'planificados' => $totalPlanificados,
            'cumplidos' => $totalCumplidos,
            'compensados' => $totalCompensados,
        ]);
    }

}
