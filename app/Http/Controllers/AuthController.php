<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        // Validar que lleguen los datos
        $request->validate([
            'login' => 'required',
            'password' => 'required'
        ]);

        // Buscar al usuario activo 
        $usuario = DB::table('tblusuarios')
            ->where('login', $request->login)
            ->where('activo', 1)
            ->first();

        // Verificar contraseña 
        if ($usuario && $request->password === $usuario->password) {

            // Registrar en bitácora 
            DB::table('tblbitacoras')->insert([
                'id_Usuario' => $usuario->id_usuario,
                'cve_accion' => 1, // 1 es 'Login'
                'fecha' => now(),
                'movimiento' => 'El usuario inició sesión exitosamente.'
            ]);

            return response()->json([
                'res' => true,
                'usuario' => $usuario,
                'mensaje' => 'Acceso concedido'
            ]);
        }

        return response()->json([
            'res' => false,
            'mensaje' => 'Credenciales incorrectas o usuario inactivo'
        ], 401);
    }
}