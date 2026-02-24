<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SolicitudController extends Controller
{
    // CONSULTA: Lista las solicitudes activas
    public function index()
    {
        return DB::table('tblsolicitudes')
            ->where('activo', 1)
            ->orderBy('fecha_Solicitud', 'desc')
            ->paginate(5);
    }

    // ALTA: Registra y asigna mediante balanceo
    public function store(Request $request)
    {
        $request->validate([
            'nombre_solicitante' => 'required|string|max:100',
            'paterno_solicitante' => 'required|string|max:100',
            'materno_solicitante' => 'required|string|max:100',
        ]);

        return DB::transaction(function () use ($request) {
            $anioActual = date('Y');

            // 1. Balanceo: Buscar al asesor de ventas (cve_grupo=1) con MENOS carga
            $asesor = DB::table('tblusuarios')
                ->leftJoin('tblcontrolcarga', function ($join) use ($anioActual) {
                $join->on('tblusuarios.id_usuario', '=', 'tblcontrolcarga.id_Usuario')
                    ->where('tblcontrolcarga.anio', '=', $anioActual);
            }
            )
                ->where('tblusuarios.cve_grupo', 1)
                ->where('tblusuarios.activo', 1)
                ->select('tblusuarios.id_usuario', DB::raw('IFNULL(tblcontrolcarga.total, 0) as total_carga'))
                ->orderBy('total_carga', 'asc')
                ->first();

            if (!$asesor) {
                return response()->json(['res' => false, 'mensaje' => 'No hay asesores disponibles'], 404);
            }

            // 2. Registrar la solicitud
            $idSolicitud = DB::table('tblsolicitudes')->insertGetId([
                'id_Usuario_Asignado' => $asesor->id_usuario,
                'nombre_Solicitante' => $request->nombre_solicitante,
                'paterno_Solicitante' => $request->paterno_solicitante,
                'materno_Solicitante' => $request->materno_solicitante,
                'activo' => 1,
                'fecha_Solicitud' => now()
            ]);

            // 3. Sumar carga al asesor en tblcontrolcarga
            DB::table('tblcontrolcarga')->updateOrInsert(
            ['id_Usuario' => $asesor->id_usuario, 'anio' => $anioActual],
            ['total' => $asesor->total_carga + 1]
            );

            // 4. Bitácora de Alta
            DB::table('tblbitacoras')->insert([
                'id_Usuario' => $asesor->id_usuario,
                'cve_accion' => 2, // 2 = Alta
                'fecha' => now(),
                'movimiento' => "Se registró la solicitud ID: $idSolicitud y se asignó al asesor."
            ]);

            return response()->json(['res' => true, 'mensaje' => 'Solicitud asignada con éxito']);
        });
    }

    // BAJA: Cancela y descuenta la carga
    public function cancelar($id)
    {
        return DB::transaction(function () use ($id) {
            $solicitud = DB::table('tblsolicitudes')->where('id_solicitud', $id)->first();
            if (!$solicitud) {
                return response()->json(['res' => false, 'mensaje' => 'Solicitud no encontrada'], 404);
            }


            DB::table('tblsolicitudes')->where('id_solicitud', $id)->update(['activo' => 0]);

            $anioSolicitud = date('Y', strtotime($solicitud->fecha_Solicitud));
            DB::table('tblcontrolcarga')
                ->where('id_Usuario', $solicitud->id_Usuario_Asignado)
                ->where('anio', $anioSolicitud)
                ->decrement('total');

            // Bitácora de Baja
            DB::table('tblbitacoras')->insert([
                'id_Usuario' => $solicitud->id_Usuario_Asignado,
                'cve_accion' => 3, // 3 = Cancelación
                'fecha' => now(),
                'movimiento' => "Se canceló la solicitud ID: $id"
            ]);

            return response()->json(['res' => true, 'mensaje' => 'Cancelada y carga descontada']);
        });
    }

    // REPORTE EXCEL
    public function reporteExcel()
    {
        $solicitudes = DB::table('tblsolicitudes as s')
            ->join('tblusuarios as u', 's.id_Usuario_Asignado', '=', 'u.id_usuario')
            ->select('u.nombre as Asesor', 's.nombre_Solicitante', 's.fecha_Solicitud', 's.activo')
            ->get();

        $csvData = "Asesor,Solicitante,Fecha,Estatus\n";
        foreach ($solicitudes as $row) {
            $estatus = $row->activo ? 'Activa' : 'Cancelada';
            $csvData .= "{$row->Asesor},{$row->nombre_Solicitante},{$row->fecha_Solicitud},{$estatus}\n";
        }

        return response($csvData)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="reporte_solicitudes.csv"');
    }


    public function reporteHTML()
    {

        $solicitudes = DB::table('tblsolicitudes as s')
            ->join('tblusuarios as u', 's.id_Usuario_Asignado', '=', 'u.id_usuario')
            ->select('u.nombre as Asesor', 'u.paterno as AsesorPaterno', 's.nombre_Solicitante', 's.paterno_Solicitante', 's.fecha_Solicitud', 's.activo')
            ->orderBy('u.id_usuario')
            ->orderBy('s.fecha_Solicitud', 'desc')
            ->get();


        $html = '<!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <title>Reporte de Solicitudes por Asesor</title>
            <style>
                body { font-family: Arial, sans-serif; padding: 20px; background-color: #f8f9fa; }
                h2 { color: #343a40; text-align: center; }
                table { width: 100%; border-collapse: collapse; margin-top: 20px; background-color: #fff; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
                th, td { border: 1px solid #dee2e6; padding: 12px; text-align: left; }
                th { background-color: #212529; color: white; }
                tr:nth-child(even) { background-color: #f2f2f2; }
                .inactivo { color: #dc3545; font-weight: bold; }
                .activo { color: #198754; font-weight: bold; }
            </style>
        </head>
        <body>
            <h2>Reporte de Cargas y Solicitudes por Usuario</h2>
            <table>
                <thead>
                    <tr>
                        <th>Asesor Asignado</th>
                        <th>Solicitante</th>
                        <th>Fecha de Solicitud</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>';

        foreach ($solicitudes as $row) {
            $estado = $row->activo ? '<span class="activo">Activa</span>' : '<span class="inactivo">Cancelada (Baja)</span>';
            $html .= "<tr>
                        <td>{$row->Asesor} {$row->AsesorPaterno}</td>
                        <td>{$row->nombre_Solicitante} {$row->paterno_Solicitante}</td>
                        <td>{$row->fecha_Solicitud}</td>
                        <td>{$estado}</td>
                      </tr>";
        }

        $html .= '</tbody></table></body></html>';

        // Registro en Bitácora de la generación del reporte 
        DB::table('tblbitacoras')->insert([
            'id_Usuario' => 1,
            'cve_accion' => 5, // 5 = Consulta de Reporte HTML
            'fecha' => now(),
            'movimiento' => "Se generó el reporte HTML de solicitudes por usuario."
        ]);

        return response($html)->header('Content-Type', 'text/html');
    }
}