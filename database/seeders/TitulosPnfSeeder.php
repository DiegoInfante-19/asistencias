<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TitulosPnfSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Matriz de relaciones: [Nombre PNF, Nombre Título Base, Nombre Comercial del Título, Nivel Tramo]
        $relaciones = [
            // Mantenimiento
            ['Mantenimiento', 'Certificado', 'ASISTENTE EN MANTENIMIENTO', 'TSU'],
            ['Mantenimiento', 'TSU', 'TSU EN MANTENIMIENTO', 'TSU'],
            ['Mantenimiento', 'Ingeniero', 'INGENIERO EN MANTENIMIENTO', 'Ingeniería'],
            
            // Orfebrería y Joyería
            ['Orfebrería y joyería', 'Certificado', 'TÉCNICO ARTÍSTICO DE JOYERÍA', 'TSU'],
            ['Orfebrería y joyería', 'TSU', 'TSU EN ORFEBRERÍA Y JOYERÍA', 'TSU'],
            ['Orfebrería y joyería', 'Licenciado', 'LICENCIADO EN ORFEBRERÍA Y JOYERÍA', 'Ingeniería'],
            
            // Mecánica
            ['Mecánica', 'TSU', 'TSU EN MECÁNICA', 'TSU'],
            ['Mecánica', 'Ingeniero', 'INGENIERO EN MECÁNICA', 'Ingeniería'],
            
            // Química
            ['Química', 'Certificado', 'ASISTENTE TÉCNICO DE ANÁLISIS FÍSICO QUÍMICO', 'TSU'],
            ['Química', 'TSU', 'TSU EN QUÍMICA', 'TSU'],
            ['Química', 'Licenciado', 'LICENCIADO EN QUÍMICA', 'Ingeniería'],
            
            // Sistemas de Calidad y Ambiente
            ['Sistemas de calidad y ambiente', 'TSU', 'TSU EN SISTEMAS DE CALIDAD Y AMBIENTE', 'TSU'],
            ['Sistemas de calidad y ambiente', 'Ingeniero', 'INGENIERO EN SISTEMAS DE CALIDAD Y AMBIENTE', 'Ingeniería'],
            
            // Agroalimentación
            ['Agroalimentación', 'Certificado', 'PROMOTOR PARA EL DESARROLLO AGROALIMENTARIO FAMILIAR', 'TSU'],
            ['Agroalimentación', 'TSU', 'TSU EN AGROALIMENTACIÓN', 'TSU'],
            ['Agroalimentación', 'Certificado', 'PROMOTOR PARA EL DESARROLLO AGROALIMENTARIO COMUNITARIO', 'Ingeniería'], // Trayecto III
            ['Agroalimentación', 'Ingeniero', 'INGENIERO EN AGROALIMENTACIÓN', 'Ingeniería'],
            
            // Informática
            ['Informática', 'Certificado', 'SOPORTE TÉCNICO A USUARIOS Y EQUIPOS', 'TSU'],
            ['Informática', 'TSU', 'TSU EN INFORMÁTICA', 'TSU'],
            ['Informática', 'Certificado', 'DESARROLLADOR DE APLICACIONES', 'Ingeniería'], // Trayecto III
            ['Informática', 'Ingeniero', 'INGENIERO EN INFORMÁTICA', 'Ingeniería'],
            
            // Ingeniería de materiales industriales
            ['Ingeniería de materiales industriales', 'Certificado', 'AUXILIAR DE TALLERES Y LABORATORIOS', 'TSU'],
            ['Ingeniería de materiales industriales', 'TSU', 'TSU EN CERÁMICA, METALURGIA, POLÍMEROS', 'TSU'],
            ['Ingeniería de materiales industriales', 'Certificado', 'ANALISTA DE MATERIALES INDUSTRIALES', 'Ingeniería'],
            ['Ingeniería de materiales industriales', 'Ingeniero', 'INGENIERO EN MATERIALES INDUSTRIALES', 'Ingeniería'],
            
            // Higiene y Seguridad Laboral
            ['Higiene y seguridad laboral', 'TSU', 'TSU EN HIGIENE Y SEGURIDAD LABORAL', 'TSU'],
            ['Higiene y seguridad laboral', 'Ingeniero', 'INGENIERO EN HIGIENE Y SEGURIDAD LABORAL', 'Ingeniería'],
            
            // Electricidad
            ['Electricidad', 'TSU', 'TSU EN ELECTRICIDAD', 'TSU'],
            ['Electricidad', 'Ingeniero', 'INGENIERO ELECTRICISTA', 'Ingeniería'],
            
            // Distribución y logística
            ['Distribución y logística', 'TSU', 'TSU EN DISTRIBUCIÓN Y LOGÍSTICA', 'TSU'],
            ['Distribución y logística', 'Licenciado', 'LICENCIADO EN DISTRIBUCIÓN Y LOGÍSTICA', 'Ingeniería'],
            
            // Electrónica
            ['Electrónica', 'TSU', 'TSU EN ELECTRÓNICA', 'TSU'],
            ['Electrónica', 'Ingeniero', 'INGENIERO EN ELECTRÓNICA', 'Ingeniería'],
            
            // Geociencias
            ['Geociencias', 'Certificado', 'ASISTENTE TÉCNICO EN GEOCIENCIAS', 'TSU'],
            ['Geociencias', 'TSU', 'TSU EN GEOCIENCIAS', 'TSU'],
            ['Geociencias', 'Ingeniero', 'INGENIERO EN GEOCIENCIAS', 'Ingeniería'],
            
            // Instrumentación y control
            ['Instrumentación y control', 'TSU', 'TSU EN INSTRUMENTACIÓN Y CONTROL', 'TSU'],
            ['Instrumentación y control', 'Ingeniero', 'INGENIERO EN INSTRUMENTACIÓN Y CONTROL', 'Ingeniería']
        ];

        // 2. Extraemos los catálogos a memoria para evitar múltiples consultas (Pluck)
        $pnfsDB = DB::table('pnfs')->pluck('id_pnf', 'nombre_pnf');
        $titulosDB = DB::table('titulos')->pluck('id_titulos', 'nombre_titulo_base');

        // 3. Proceso de inserción relacional
        foreach ($relaciones as $fila) {
            $nombrePnf = $fila[0];
            $nombreTituloBase = $fila[1];
            $nombreTituloPnf = $fila[2];
            $nivelTramo = $fila[3];

            if (isset($pnfsDB[$nombrePnf]) && isset($titulosDB[$nombreTituloBase])) {
                DB::table('titulos_pnf')->updateOrInsert(
                    [
                        'id_pnf' => $pnfsDB[$nombrePnf],
                        'id_titulo' => $titulosDB[$nombreTituloBase],
                        'nombre_titulo_pnf' => $nombreTituloPnf
                    ],
                    [
                        'nivel_tramo' => $nivelTramo,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]
                );
            }
        }
    }
}