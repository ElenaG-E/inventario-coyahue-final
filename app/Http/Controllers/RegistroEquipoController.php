<?php

namespace App\Http\Controllers;

use App\Models\Equipo;
use App\Models\EspecificacionTecnica;
use App\Models\TipoEquipo;
use App\Models\Proveedor;
use App\Models\EstadoEquipo;
use App\Models\Documento;
use App\Models\Insumo;
use App\Models\Sucursal;
use App\Models\Usuario;
use App\Models\Asignacion;
use App\Models\AsignacionInsumo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class RegistroEquipoController extends Controller
{
    // Autocompletar nombres de insumos
    public function autocompleteInsumos(Request $request)
    {
        $termino = $request->get('term');

        $resultados = Insumo::where('nombre', 'LIKE', '%' . $termino . '%')
            ->select('nombre')
            ->distinct()
            ->take(10)
            ->get()
            ->pluck('nombre');

        return response()->json($resultados);
    }

    // Formulario de creación
    public function create()
    {
        $tipos              = TipoEquipo::all();
        $proveedores        = Proveedor::all();
        $estados            = EstadoEquipo::all();
        $facturas           = Documento::where('tipo', 'factura')->get();
        $garantias          = Documento::where('tipo', 'garantia')->get();
        $insumosExistentes  = Insumo::select('nombre')->distinct()->get();
        $sucursales         = Sucursal::all();
        $usuarios           = Usuario::all();

        return view('registro_equipo', compact(
            'tipos',
            'proveedores',
            'estados',
            'facturas',
            'garantias',
            'insumosExistentes',
            'sucursales',
            'usuarios'
        ));
    }

    // Eliminar insumo con confirmación de contraseña
    public function destroy(Request $request, $id)
    {
        $request->validate([
            'password_confirm' => 'required|string',
        ]);

        if (!Hash::check($request->password_confirm, auth()->user()->password)) {
            return redirect()->route('inventario')
                ->withErrors(['password_confirm' => 'La contraseña ingresada no es correcta']);
        }

        $insumo = Insumo::findOrFail($id);
        $insumo->delete();

        return redirect()->route('inventario')->with('success', 'Insumo eliminado correctamente.');
    }

    // Actualizar insumo o equipo
    public function update(Request $request, $id)
    {
        /* ============================================================
         *                      ACTUALIZAR INSUMO
         * ============================================================ */
        if ($request->categoria === 'insumo') {
            $insumo = Insumo::findOrFail($id);

            // Guardar sucursal anterior antes de actualizar
            $oldSucursal = $insumo->sucursal_id;

            $request->validate([
                'nombre'            => 'nullable|string|max:255',
                'cantidad'          => 'nullable|integer|min:0',
                'estado_equipo_id'  => 'nullable|exists:estados_equipo,id',
                'proveedor_id'      => 'nullable|exists:proveedores,id',
                'sucursal_id'       => 'nullable|exists:sucursales,id',
                'precio'            => 'nullable|numeric|min:0',
                'usuario_id'        => 'nullable|exists:usuarios,id',
                'cantidad_asignada' => 'nullable|integer|min:1',
                'motivo'            => 'nullable|string|max:255',
            ]);

            $insumo->update($request->only([
                'nombre',
                'cantidad',
                'estado_equipo_id',
                'proveedor_id',
                'sucursal_id',
                'precio',
            ]));

            // Registrar movimiento si cambió sucursal
            if ($request->filled('sucursal_id') && $oldSucursal != $request->sucursal_id) {
                $sucursalNombre = Sucursal::find($request->sucursal_id)?->nombre ?? 'N/A';
                $insumo->registrarMovimiento('Cambio de Sucursal', 'Sucursal cambiada a: ' . $sucursalNombre);
            }

            // Manejo de asignación
            if ($request->filled('usuario_id')) {
                // Cerrar asignación activa
                AsignacionInsumo::where('insumo_id', $insumo->id)->whereNull('fecha_fin')->update(['fecha_fin' => now()]);

                // Crear nueva asignación
                AsignacionInsumo::create([
                    'insumo_id'        => $insumo->id,
                    'usuario_id'       => $request->usuario_id,
                    'cantidad'         => $request->cantidad_asignada ?? 1,
                    'fecha_asignacion' => now(),
                    'motivo'           => $request->motivo ?? 'Cambio de Usuario',
                ]);
            } else {
                // Desasignar si se seleccionó "Sin asignar"
                AsignacionInsumo::where('insumo_id', $insumo->id)
                    ->whereNull('fecha_fin')
                    ->update([
                        'fecha_fin' => now(),
                        'motivo'    => $request->motivo ?? 'Desasignación de usuario'
                    ]);
            }

            return redirect()->route('inventario.insumo', $insumo->id)
                             ->with('success', 'Insumo actualizado correctamente.');
        }

        /* ============================================================
         *                      ACTUALIZAR EQUIPO
         * ============================================================ */
        $equipo = Equipo::findOrFail($id);

        // Guardar sucursal anterior antes de actualizar
        $oldSucursal = $equipo->sucursal_id;

        $request->validate([
            'marca'            => 'nullable|string|max:100',
            'modelo'           => 'nullable|string|max:100',
            'numero_serie'     => 'nullable|string|max:100|unique:equipos,numero_serie,' . $equipo->id,
            'estado_equipo_id' => 'nullable|exists:estados_equipo,id',
            'proveedor_id'     => 'nullable|exists:proveedores,id',
            'sucursal_id'      => 'nullable|exists:sucursales,id',
            'precio'           => 'nullable|numeric|min:0',
            'usuario_id'       => 'nullable|exists:usuarios,id',
            'motivo'           => 'nullable|string|max:255',
        ]);

        $equipo->update($request->only([
            'marca',
            'modelo',
            'numero_serie',
            'estado_equipo_id',
            'proveedor_id',
            'sucursal_id',
            'precio',
        ]));

        // Registrar movimiento si cambió sucursal
        if ($request->filled('sucursal_id') && $oldSucursal != $request->sucursal_id) {
            $sucursalNombre = Sucursal::find($request->sucursal_id)?->nombre ?? 'N/A';
            $equipo->registrarMovimiento('Cambio de Sucursal', 'Sucursal cambiada a: ' . $sucursalNombre);
        }

        // Registrar movimiento si se dio de baja
        if ($request->estado_equipo_id == 4) {
            $equipo->registrarMovimiento('Baja', 'Equipo dado de baja');
        }

        // Manejo de asignación
        if ($request->filled('usuario_id')) {
            // Cerrar asignación activa
            Asignacion::where('equipo_id', $equipo->id)->whereNull('fecha_fin')->update(['fecha_fin' => now()]);

            // Crear nueva asignación
            Asignacion::create([
                'equipo_id'        => $equipo->id,
                'usuario_id'       => $request->usuario_id,
                'fecha_asignacion' => now(),
                'motivo'           => $request->motivo ?? 'Cambio de Usuario',
            ]);
        } else {
            // Desasignar si se seleccionó "Sin asignar"
            Asignacion::where('equipo_id', $equipo->id)
                ->whereNull('fecha_fin')
                ->update([
                    'fecha_fin' => now(),
                    'motivo'    => $request->motivo ?? 'Desasignación de usuario'
                ]);
        }

        return redirect()->route('inventario.equipo', $equipo->id)
                         ->with('success', 'Equipo actualizado correctamente.');
    }

    /* ============================================================
     *                      STORE (EQUIPOS / INSUMOS)
     * ============================================================ */
    public function store(Request $request)
    {
        if ($request->categoria === 'equipo') {
            // Validación para equipo
            $request->validate([
                'tipo_equipo_id'   => 'required|exists:tipos_equipo,id',
                'proveedor_id'     => 'nullable|exists:proveedores,id',
                'estado_equipo_id' => 'nullable|exists:estados_equipo,id',
                'sucursal_id'      => 'nullable|exists:sucursales,id',
                'marca'            => 'nullable|string|max:100',
                'modelo'           => 'nullable|string|max:100',
                'numero_serie'     => 'nullable|string|max:100|unique:equipos,numero_serie',
                'precio'           => 'nullable|numeric|min:0',
                'fecha_compra'     => 'nullable|date',
                'fecha_registro'   => 'nullable|date',
                'usuario_id'       => 'nullable|exists:usuarios,id',
                'motivo'           => 'nullable|string|max:255',
            ]);

            $estadoDisponibleId = EstadoEquipo::where('nombre','Disponible')->first()->id;

            $equipo = Equipo::create([
                'tipo_equipo_id'   => $request->tipo_equipo_id,
                'proveedor_id'     => $request->proveedor_id,
                'estado_equipo_id' => $request->estado_equipo_id ?? $estadoDisponibleId,
                'sucursal_id'      => $request->sucursal_id,
                'marca'            => $request->marca,
                'modelo'           => $request->modelo,
                'numero_serie'     => $request->numero_serie,
                'precio'           => $request->precio,
                'fecha_compra'     => $request->fecha_compra,
                'fecha_registro'   => $request->fecha_registro ?? now(),
                'qr_code'          => $request->numero_serie ?? ('EQ-' . now()->format('YmdHis')),
            ]);

            $equipo->registrarMovimiento('Registro de Equipo', 'Equipo creado en el sistema');

            if ($request->filled('usuario_id')) {
                Asignacion::create([
                    'equipo_id'        => $equipo->id,
                    'usuario_id'       => $request->usuario_id,
                    'fecha_asignacion' => now(),
                    'motivo'           => $request->motivo ?? 'Asignación inicial',
                ]);
            }

            EspecificacionTecnica::create(
                array_merge(
                    ['equipo_id' => $equipo->id],
                    $request->only((new EspecificacionTecnica)->getFillable())
                )
            );

            return redirect()->route('registro_equipo.create')
                             ->with('success', 'Equipo registrado.')
                             ->with('qr_generado', true);
        }

        if ($request->categoria === 'insumo') {
            // Validación para insumo
            $request->validate([
                'nombre_insumo'    => 'required|string|max:255',
                'cantidad'         => 'required|integer|min:0',
                'estado_equipo_id' => 'nullable|exists:estados_equipo,id',
                'proveedor_id'     => 'nullable|exists:proveedores,id',
                'sucursal_id'      => 'nullable|exists:sucursales,id',
                'precio'           => 'nullable|numeric|min:0',
                'fecha_compra'     => 'nullable|date',
                'fecha_registro'   => 'nullable|date',
                'usuario_id'       => 'nullable|exists:usuarios,id',
                'cantidad_asignada'=> 'nullable|integer|min:1',
                'motivo'           => 'nullable|string|max:255',
            ]);

            $estadoDisponibleId = EstadoEquipo::where('nombre','Disponible')->first()->id;

            $insumo = Insumo::create([
                'nombre'           => $request->nombre_insumo,
                'cantidad'         => $request->cantidad,
                'estado_equipo_id' => $request->estado_equipo_id ?? $estadoDisponibleId,
                'proveedor_id'     => $request->proveedor_id,
                'sucursal_id'      => $request->sucursal_id,
                'precio'           => $request->precio,
                'fecha_compra'     => $request->fecha_compra,
                'fecha_registro'   => $request->fecha_registro ?? now(),
            ]);

            $insumo->registrarMovimiento('Registro de Insumo', 'Insumo creado en el sistema');

            if ($request->filled('usuario_id')) {
                AsignacionInsumo::create([
                    'insumo_id'        => $insumo->id,
                    'usuario_id'       => $request->usuario_id,
                    'cantidad'         => $request->cantidad_asignada ?? 1,
                    'fecha_asignacion' => now(),
                    'motivo'           => $request->motivo ?? 'Asignación inicial',
                ]);
            }

            return redirect()->route('registro_equipo.create')
                             ->with('success', 'Insumo registrado.');
        }
    }
}