<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Configuracion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Crear usuario administrador
        User::create([
            'name' => 'Administrador',
            'email' => 'admin@sorteo.com',
            'password' => Hash::make('admin123'),
            'email_verified_at' => now(),
        ]);

        // Configuraciones iniciales del sistema
        $configuraciones = [
            [
                'clave' => 'empresa_nombre',
                'valor' => 'Sistema de Rifas',
                'tipo' => 'texto',
                'descripcion' => 'Nombre de la empresa',
            ],
            [
                'clave' => 'empresa_telefono',
                'valor' => '+51 999 999 999',
                'tipo' => 'texto',
                'descripcion' => 'Teléfono de contacto',
            ],
            [
                'clave' => 'empresa_email',
                'valor' => 'contacto@sorteo.com',
                'tipo' => 'texto',
                'descripcion' => 'Email de contacto',
            ],
            [
                'clave' => 'empresa_direccion',
                'valor' => 'Lima, Perú',
                'tipo' => 'texto',
                'descripcion' => 'Dirección de la empresa',
            ],
            [
                'clave' => 'whatsapp_numero',
                'valor' => '+51999999999',
                'tipo' => 'texto',
                'descripcion' => 'Número de WhatsApp Business',
            ],
            [
                'clave' => 'facebook_page',
                'valor' => 'https://facebook.com/sorteos',
                'tipo' => 'texto',
                'descripcion' => 'Página de Facebook',
            ],
            [
                'clave' => 'instagram_page',
                'valor' => 'https://instagram.com/sorteos',
                'tipo' => 'texto',
                'descripcion' => 'Página de Instagram',
            ],
            [
                'clave' => 'metodos_pago',
                'valor' => json_encode([
                    [
                        'nombre' => 'YAPE',
                        'numero' => '999999999',
                        'titular' => 'Sistema de Rifas',
                    ],
                    [
                        'nombre' => 'PLIN',
                        'numero' => '999999999',
                        'titular' => 'Sistema de Rifas',
                    ],
                    [
                        'nombre' => 'Transferencia Bancaria',
                        'banco' => 'BCP',
                        'cuenta' => '123-456-789',
                        'cci' => '00212345678901234567',
                        'titular' => 'Sistema de Rifas',
                    ],
                ]),
                'tipo' => 'json',
                'descripcion' => 'Métodos de pago disponibles',
            ],
            [
                'clave' => 'terminos_condiciones',
                'valor' => 'Términos y condiciones del sistema de rifas...',
                'tipo' => 'texto',
                'descripcion' => 'Términos y condiciones',
            ],
            [
                'clave' => 'politicas_privacidad',
                'valor' => 'Políticas de privacidad del sistema...',
                'tipo' => 'texto',
                'descripcion' => 'Políticas de privacidad',
            ],
            [
                'clave' => 'ticket_inicial',
                'valor' => '100000',
                'tipo' => 'numero',
                'descripcion' => 'Número inicial para generar tickets',
            ],
            [
                'clave' => 'whatsapp_activo',
                'valor' => '0',
                'tipo' => 'booleano',
                'descripcion' => 'Activar notificaciones por WhatsApp',
            ],
            [
                'clave' => 'email_activo',
                'valor' => '1',
                'tipo' => 'booleano',
                'descripcion' => 'Activar notificaciones por Email',
            ],
            [
                'clave' => 'auto_verificacion',
                'valor' => '0',
                'tipo' => 'booleano',
                'descripcion' => 'Verificación automática de compras',
            ],
            [
                'clave' => 'tiempo_verificacion',
                'valor' => '48',
                'tipo' => 'numero',
                'descripcion' => 'Horas para verificación manual (antes de auto-verificar)',
            ],
        ];

        foreach ($configuraciones as $config) {
            Configuracion::create($config);
        }

        echo "✓ Usuario admin creado: admin@sorteo.com / admin123\n";
        echo "✓ Configuraciones iniciales cargadas\n";
    }
}

