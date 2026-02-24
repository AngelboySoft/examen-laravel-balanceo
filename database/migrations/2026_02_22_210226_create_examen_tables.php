<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration 
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Grupos de sistema 
        Schema::create('tblgrupos_sistema', function (Blueprint $table) {
            $table->id('cve_grupo_sistema');
            $table->string('descripcion_grupo', 250);
            $table->integer('activo')->default(1);
        });

        // 2. Usuarios 
        Schema::create('tblusuarios', function (Blueprint $table) {
            $table->id('id_usuario');
            $table->string('nombre', 100);
            $table->string('paterno', 100);
            $table->string('materno', 100);
            $table->string('login', 250)->unique();
            $table->string('password', 250);
            $table->integer('activo')->default(1);
            $table->unsignedBigInteger('cve_grupo');
            $table->foreign('cve_grupo')->references('cve_grupo_sistema')->on('tblgrupos_sistema');
        });

        // 3. Configuración de Carga 
        Schema::create('tblconfiguracioncarga', function (Blueprint $table) {
            $table->id('id_Configuracion_Carga');
            $table->integer('proporcion');
            $table->integer('diferencia');
            $table->integer('anio');
            $table->integer('activa')->default(1);
        });

        // 4. Solicitudes 
        Schema::create('tblsolicitudes', function (Blueprint $table) {
            $table->id('id_solicitud');
            $table->unsignedBigInteger('id_Usuario_Asignado');
            $table->string('nombre_Solicitante', 100);
            $table->string('paterno_Solicitante', 100);
            $table->string('materno_Solicitante', 100);
            $table->integer('activo')->default(1);
            $table->dateTime('fecha_Solicitud');
            $table->foreign('id_Usuario_Asignado')->references('id_usuario')->on('tblusuarios');
        });

        // 5. Control de Carga 
        Schema::create('tblcontrolcarga', function (Blueprint $table) {
            $table->id('id_Control_Carga');
            $table->unsignedBigInteger('id_Usuario');
            $table->integer('anio');
            $table->integer('total');
            $table->foreign('id_Usuario')->references('id_usuario')->on('tblusuarios');
        });

        // 6. Bitácoras 
        Schema::create('tblbitacoras', function (Blueprint $table) {
            $table->id('id_Bitacora');
            $table->unsignedBigInteger('id_Usuario');
            $table->integer('cve_accion');
            $table->dateTime('fecha');
            $table->mediumText('movimiento');
            $table->foreign('id_Usuario')->references('id_usuario')->on('tblusuarios');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('examen_tables');
    }
};
