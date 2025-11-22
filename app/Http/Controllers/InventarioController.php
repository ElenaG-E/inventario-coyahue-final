<?php

namespace App\Http\Controllers;

use App\Models\Equipo;
use App\Models\Insumo;
use App\Models\TipoEquipo;
use App\Models\EstadoEquipo;
use App\Models\Proveedor;
use App\Models\Sucursal;
use App\Models\Usuario;
use Illuminate\Http\Request;

class InventarioController extends Controller
{
    public function index(Request $request)
    {
        // Filtros
        $categoria   = $request->get('categoria', '');
        $tipo        = $request->get('tipo', '');
        $estado      = $request->get('estado', '');
        $usuario     = $request->get('usuario', '');
        $proveedor   = $request->get('proveedor', '');
        $sucursal    = $request->get('sucursal', '');
        $precioMin   = $request->get('precio_min', '');
        $precioMax   = $request->get('precio_max', '');
        $fechaTipo   = $request->get('fecha_tipo', 'registro');
        $fechaDesde  = $request->get('fecha_desde', '');
        $fechaHasta  = $request->get('fecha_hasta', '');
        $buscar      = $request->get('buscar', '');

        // Query equipos
        $equipos = Equipo::with(['tipoEquipo','estadoEquipo','proveedor','usuarioAsignado.usuario','sucursal'])
            ->when($tipo, fn($q) => $q->whereHas('tipoEquipo', fn($t) => $t->where('nombre', $tipo)))
            ->when($estado, function($q) use ($estado) {
                if ($estado === 'Baja') {
                    $q->whereHas('estadoEquipo', fn($e) => $e->where('nombre','Baja'));
                } elseif ($estado) {
                    $q->whereHas('estadoEquipo', fn($e) => $e->where('nombre',$estado));
                } else {
                    // Excluir baja por defecto
                    $q->whereHas('estadoEquipo', fn($e) => $e->where('nombre','!=','Baja'));
                }
            })
            ->when($usuario === 'Sin asignar', fn($q) => $q->whereDoesntHave('usuarioAsignado'))
            ->when($usuario && $usuario !== 'Sin asignar', fn($q) => $q->whereHas('usuarioAsignado.usuario', fn($u) => $u->where('nombre', $usuario)))
            ->when($proveedor, fn($q) => $q->whereHas('proveedor', fn($p) => $p->where('nombre', $proveedor)))
            ->when($sucursal, fn($q) => $q->whereHas('sucursal', fn($s) => $s->where('nombre', $sucursal)))
            ->when($precioMin, fn($q) => $q->where('precio', '>=', $precioMin))
            ->when($precioMax, fn($q) => $q->where('precio', '<=', $precioMax))
            ->when($fechaDesde, fn($q) => $q->whereDate($fechaTipo == 'compra' ? 'fecha_compra' : 'fecha_registro', '>=', $fechaDesde))
            ->when($fechaHasta, fn($q) => $q->whereDate($fechaTipo == 'compra' ? 'fecha_compra' : 'fecha_registro', '<=', $fechaHasta))
            ->when($buscar, function($q) use ($buscar) {
                $q->where(function($sub) use ($buscar) {
                    $sub->where('marca', 'like', "%$buscar%")
                        ->orWhere('modelo', 'like', "%$buscar%")
                        ->orWhere('numero_serie', 'like', "%$buscar%")
                        ->orWhereHas('tipoEquipo', fn($t) => $t->where('nombre','like',"%$buscar%"))
                        ->orWhereHas('estadoEquipo', fn($e) => $e->where('nombre','like',"%$buscar%"))
                        ->orWhereHas('proveedor', fn($p) => $p->where('nombre','like',"%$buscar%"))
                        ->orWhereHas('usuarioAsignado.usuario', fn($u) => $u->where('nombre','like',"%$buscar%"));
                });
            })
            ->orderBy('fecha_registro','desc')
            ->get();

        // Query insumos
        $insumos = Insumo::with(['estadoEquipo','proveedor','usuarioAsignado.usuario','sucursal'])
            ->when($tipo, fn($q) => $q->where('nombre', $tipo))
            ->when($estado, function($q) use ($estado) {
                if ($estado === 'Baja') {
                    $q->whereHas('estadoEquipo', fn($e) => $e->where('nombre','Baja'));
                } elseif ($estado) {
                    $q->whereHas('estadoEquipo', fn($e) => $e->where('nombre',$estado));
                } else {
                    $q->whereHas('estadoEquipo', fn($e) => $e->where('nombre','!=','Baja'));
                }
            })
            ->when($usuario === 'Sin asignar', fn($q) => $q->whereDoesntHave('usuarioAsignado'))
            ->when($usuario && $usuario !== 'Sin asignar', fn($q) => $q->whereHas('usuarioAsignado.usuario', fn($u) => $u->where('nombre', $usuario)))
            ->when($proveedor, fn($q) => $q->whereHas('proveedor', fn($p) => $p->where('nombre', $proveedor)))
            ->when($sucursal, fn($q) => $q->whereHas('sucursal', fn($s) => $s->where('nombre', $sucursal)))
            ->when($precioMin, fn($q) => $q->where('precio', '>=', $precioMin))
            ->when($precioMax, fn($q) => $q->where('precio', '<=', $precioMax))
            ->when($fechaDesde, fn($q) => $q->whereDate($fechaTipo == 'compra' ? 'fecha_compra' : 'fecha_registro', '>=', $fechaDesde))
            ->when($fechaHasta, fn($q) => $q->whereDate($fechaTipo == 'compra' ? 'fecha_compra' : 'fecha_registro', '<=', $fechaHasta))
            ->when($buscar, function($q) use ($buscar) {
                $q->where(function($sub) use ($buscar) {
                    $sub->where('nombre', 'like', "%$buscar%")
                        ->orWhereHas('estadoEquipo', fn($e) => $e->where('nombre','like',"%$buscar%"))
                        ->orWhereHas('usuarioAsignado.usuario', fn($u) => $u->where('nombre','like',"%$buscar%"))
                        ->orWhereHas('proveedor', fn($p) => $p->where('nombre','like',"%$buscar%"))
                        ->orWhereHas('sucursal', fn($s) => $s->where('nombre','like',"%$buscar%"));
                });
            })
            ->orderBy('fecha_registro','desc')
            ->get();

        // Datos auxiliares para filtros
        $tipos          = TipoEquipo::pluck('nombre');
        $nombresInsumos = Insumo::pluck('nombre')->unique();
        $estados        = EstadoEquipo::all();
        $usuarios       = Usuario::pluck('nombre');
        $proveedores    = Proveedor::all();
        $sucursales     = Sucursal::all();

        return view('inventario', compact(
            'equipos',
            'insumos',
            'tipos',
            'nombresInsumos',
            'estados',
            'usuarios',
            'proveedores',
            'sucursales',
            'categoria'
        ));
    }

    public function autocomplete(Request $request)
    {
        $q = $request->get('q','');
        $categoria = $request->get('categoria','');

        $resultados = [];

        // 🔎 Equipos
        if($categoria == 'Equipo' || $categoria == ''){
            $equipos = Equipo::with('tipoEquipo')
                ->where(function($query) use ($q) {
                    $query->where('marca','like',"%$q%")
                          ->orWhere('modelo','like',"%$q%")
                          ->orWhere('numero_serie','like',"%$q%")
                          ->orWhereHas('tipoEquipo', fn($t) => $t->where('nombre','like',"%$q%"));
                })
                ->limit(10)->get();

            foreach($equipos as $e){
                $tipoNombre = $e->tipoEquipo ? $e->tipoEquipo->nombre : '-';

                $resultados[] = [
                    'label' => "Equipo: {$e->marca} {$e->modelo} ({$tipoNombre})",
                    'value' => "{$e->marca} {$e->modelo}"
                ];
            }
        }

        // 📦 Insumos
        if($categoria == 'Insumo' || $categoria == ''){
            $insumos = Insumo::where('nombre','like',"%$q%")
                ->limit(10)->get();

            foreach($insumos as $i){
                $resultados[] = [
                    'label' => "Insumo: {$i->nombre}",
                    'value' => $i->nombre
                ];
            }
        }

        return response()->json($resultados);
    }

    public function detalleEquipo($id)
    {
        $equipo = Equipo::with([
            'tipoEquipo',
            'estadoEquipo',
            'proveedor',
            'usuarioAsignado.usuario', // usuario actual asignado
            'sucursal',
            'movimientos',
            'especificacionesTecnicas',
            'asignaciones.usuario'     // historial completo
        ])->findOrFail($id);

        $estados     = EstadoEquipo::all();
        $usuarios    = Usuario::all();
        $sucursales  = Sucursal::all();
        $proveedores = Proveedor::all();

        return view('detalle_equipo', compact('equipo', 'estados', 'usuarios', 'sucursales', 'proveedores'));
    }

    public function detalleInsumo($id)
    {
        $insumo = Insumo::with([
            'estadoEquipo',
            'proveedor',
            'usuarioAsignado.usuario', // usuario actual asignado
            'sucursal',
            'movimientos',
            'asignaciones.usuario'     // historial completo
        ])->findOrFail($id);

        $estados     = EstadoEquipo::all();
        $usuarios    = Usuario::all();
        $sucursales  = Sucursal::all();
        $proveedores = Proveedor::all();

        return view('detalle_insumo', compact('insumo', 'estados', 'usuarios', 'sucursales', 'proveedores'));
    }
}