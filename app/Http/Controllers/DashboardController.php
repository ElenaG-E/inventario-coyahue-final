<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Equipo;
use App\Models\TipoEquipo;

class DashboardController extends Controller
{
    public function index()
    {
        // KPIs
        $totalEquipos = Equipo::count();

        $enMantencion = Equipo::whereHas('estadoEquipo', function ($q) {
            $q->where('nombre', 'Mantención');
        })->count();

        $disponibles = Equipo::whereHas('estadoEquipo', function ($q) {
            $q->where('nombre', 'Disponible');
        })->count();

        $dadosDeBaja = Equipo::whereHas('estadoEquipo', function ($q) {
            $q->where('nombre', 'Baja');
        })->count();

        $equiposAsignados = Equipo::has('asignaciones')->count();

        // Distribución por tipo
        $distribucion = TipoEquipo::withCount('equipos')->get();

        // Equipos recientemente agregados (últimos 5)
        $equiposRecientes = Equipo::with(['tipoEquipo', 'estadoEquipo', 'proveedor'])
            ->orderBy('fecha_registro', 'desc')
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'totalEquipos',
            'enMantencion',
            'disponibles',
            'dadosDeBaja',
            'equiposAsignados',
            'distribucion',
            'equiposRecientes'
        ));
    }
}