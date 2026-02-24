<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConfiguracionController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'proporcion' => 'required|integer',
            'diferencia' => 'required|integer',
            'anio' => 'required|integer',
        ]);

        DB::table('tblconfiguracioncarga')->insert([
            'proporcion' => $request->proporcion,
            'diferencia' => $request->diferencia,
            'anio' => $request->anio,
            'activa' => 1
        ]);

        // Guardamos en bitácora
        DB::table('tblbitacoras')->insert([
            'id_Usuario' => 1,
            'cve_accion' => 4, // 4 = Configuración
            'fecha' => now(),
            'movimiento' => "Se actualizó la configuración de carga para el año " . $request->anio
        ]);

        return response()->json(['res' => true, 'mensaje' => 'Configuración guardada']);
    }
}