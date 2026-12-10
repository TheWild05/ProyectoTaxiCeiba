<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Process;

class RespaldoBaseDatos
{
    private const ZONA_HORARIA = 'America/Tegucigalpa';

    // Lugares donde suele estar mysqldump cuando no esta en el PATH
    private const RUTAS_COMUNES = [
        'C:/xampp/mysql/bin/mysqldump.exe',
        'C:/laragon/bin/mysql/*/bin/mysqldump.exe',
        'C:/wamp64/bin/mysql/*/bin/mysqldump.exe',
        'C:/wamp64/bin/mariadb/*/bin/mysqldump.exe',
        'C:/Program Files/MySQL/MySQL Server */bin/mysqldump.exe',
        '/usr/bin/mysqldump',
        '/usr/local/bin/mysqldump',
        '/opt/homebrew/bin/mysqldump',
        '/Applications/XAMPP/xamppfiles/bin/mysqldump',
    ];

    public function carpeta(): string
    {
        $carpeta = storage_path('app/respaldos');

        if (!is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }

        return $carpeta;
    }

    // Crea un respaldo completo. Devuelve ['ok' => bool, 'archivo' => ?string, 'mensaje' => string]
    public function crear(): array
    {
        $conexion = config('database.default');
        $datos = config('database.connections.' . $conexion);

        if (!in_array($datos['driver'] ?? '', ['mysql', 'mariadb'])) {
            return $this->error('Los respaldos solo funcionan con MySQL o MariaDB');
        }

        $mysqldump = $this->buscarMysqldump();

        if (!$mysqldump) {
            return $this->error('No se encontró mysqldump. Pon su ruta en MYSQLDUMP_PATH dentro del archivo .env');
        }

        $nombre = 'respaldo_' . now(self::ZONA_HORARIA)->format('Y-m-d_His') . '.sql';
        $ruta = $this->carpeta() . DIRECTORY_SEPARATOR . $nombre;

        $variables = [];

        // La contraseña va por variable de entorno para que no aparezca en el comando
        if (!empty($datos['password'])) {
            $variables['MYSQL_PWD'] = $datos['password'];
        }

        // En Windows, con artisan serve el proceso hijo no hereda SystemRoot y mysqldump
        // falla con el error 10106 al abrir el socket, por eso se le pasa de forma explicita
        if (PHP_OS_FAMILY === 'Windows') {
            $variables['SystemRoot'] = getenv('SystemRoot') ?: 'C:\\Windows';
            $variables['windir'] = $variables['SystemRoot'];
        }

        $proceso = Process::timeout(120)->env($variables);

        $resultado = $proceso->run([
            $mysqldump,
            '--host=' . $datos['host'],
            '--port=' . $datos['port'],
            '--user=' . $datos['username'],
            '--single-transaction',
            '--routines',
            '--no-tablespaces',
            '--default-character-set=utf8mb4',
            '--result-file=' . $ruta,
            $datos['database'],
        ]);

        if (!$resultado->successful() || !is_file($ruta) || filesize($ruta) === 0) {
            if (is_file($ruta)) {
                unlink($ruta);
            }

            return $this->error('No se pudo crear el respaldo: ' . trim(substr($resultado->errorOutput(), 0, 300)));
        }

        $this->limpiar();

        return ['ok' => true, 'archivo' => $nombre, 'mensaje' => 'Respaldo creado: ' . $nombre];
    }

    // Respaldos guardados, del mas nuevo al mas viejo
    public function listar(): array
    {
        $archivos = glob($this->carpeta() . '/respaldo_*.sql') ?: [];

        // El nombre lleva la fecha, asi que ordenar por nombre es ordenar por fecha
        rsort($archivos);

        return array_map(fn ($archivo) => [
            'nombre' => basename($archivo),
            'bytes' => filesize($archivo),
            'tamano' => $this->formatoTamano(filesize($archivo)),
            'fecha' => Carbon::createFromTimestamp(filemtime($archivo), self::ZONA_HORARIA),
        ], $archivos);
    }

    // Ruta de un respaldo por su nombre, o null si el nombre no es de un respaldo
    public function ruta(string $nombre): ?string
    {
        if (!preg_match('/^respaldo_[0-9_-]+\.sql$/', $nombre)) {
            return null;
        }

        $ruta = $this->carpeta() . DIRECTORY_SEPARATOR . $nombre;

        return is_file($ruta) ? $ruta : null;
    }

    // Borra los respaldos que sobran, dejando los mas nuevos
    private function limpiar(): void
    {
        $sobrantes = array_slice($this->listar(), max(1, config('respaldos.conservar')));

        foreach ($sobrantes as $respaldo) {
            unlink($this->carpeta() . DIRECTORY_SEPARATOR . $respaldo['nombre']);
        }
    }

    private function buscarMysqldump(): ?string
    {
        $configurado = config('respaldos.mysqldump');

        if ($configurado) {
            return is_file($configurado) ? $configurado : null;
        }

        // Primero se prueba si esta en el PATH
        if (Process::run(['mysqldump', '--version'])->successful()) {
            return 'mysqldump';
        }

        foreach (self::RUTAS_COMUNES as $patron) {
            $encontrados = glob($patron);

            if ($encontrados) {
                rsort($encontrados);

                return $encontrados[0];
            }
        }

        return null;
    }

    private function formatoTamano(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }

        return number_format(max($bytes, 1) / 1024, 1) . ' KB';
    }

    private function error(string $mensaje): array
    {
        return ['ok' => false, 'archivo' => null, 'mensaje' => $mensaje];
    }
}
