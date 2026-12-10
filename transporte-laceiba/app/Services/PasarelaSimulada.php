<?php

namespace App\Services;

use DateTimeImmutable;

// Simula una pasarela de pago. No hace llamadas externas.
// Del numero de tarjeta solo se conserva la marca, los ultimos cuatro digitos y un token.
class PasarelaSimulada
{
    // Tarjetas de prueba que se comportan distinto al cobrar
    private const TARJETAS_PRUEBA = [
        '4000000000000002' => 'rechazada',
        '4000000000009995' => 'fondos',
    ];

    private const MENSAJES = [
        'rechazada' => 'La tarjeta fue rechazada por el banco',
        'fondos' => 'Fondos insuficientes',
    ];

    public function guardarTarjeta(string $numero, int $mes, int $anio, string $cvv): array
    {
        $numero = preg_replace('/\D/', '', $numero);

        $marca = $this->marca($numero);

        if ($marca === null) {
            return $this->error('Solo se aceptan tarjetas Visa y Mastercard de 16 digitos');
        }

        if (!$this->luhn($numero)) {
            return $this->error('El numero de la tarjeta no es valido');
        }

        // La tarjeta vale hasta el ultimo dia del mes de vencimiento
        $vence = new DateTimeImmutable(sprintf('%04d-%02d-01', $anio, $mes));
        $vence = $vence->modify('last day of this month 23:59:59');

        if ($vence < new DateTimeImmutable()) {
            return $this->error('La tarjeta esta vencida');
        }

        if (!preg_match('/^\d{3}$/', $cvv)) {
            return $this->error('El codigo de seguridad no es valido');
        }

        // El comportamiento al cobrar queda dentro del token
        $comportamiento = self::TARJETAS_PRUEBA[$numero] ?? 'aprobada';

        return [
            'ok' => true,
            'marca' => $marca,
            'ultimos_cuatro' => substr($numero, -4),
            'token' => 'tok_' . $comportamiento . '_' . bin2hex(random_bytes(15)),
        ];
    }

    public function cobrar(string $token, float $monto): array
    {
        // Una espera corta para que parezca que se procesa
        usleep(700000);

        $referencia = 'TX-' . strtoupper(bin2hex(random_bytes(6)));

        if ($monto <= 0) {
            return ['aprobado' => false, 'referencia' => $referencia, 'mensaje' => 'El monto no es valido'];
        }

        // Los tokens que no vienen de guardarTarjeta (datos de ejemplo) se aprueban
        $partes = explode('_', $token);
        $comportamiento = ($partes[0] === 'tok' && isset(self::MENSAJES[$partes[1] ?? '']))
            ? $partes[1]
            : 'aprobada';

        if ($comportamiento !== 'aprobada') {
            return ['aprobado' => false, 'referencia' => $referencia, 'mensaje' => self::MENSAJES[$comportamiento]];
        }

        return ['aprobado' => true, 'referencia' => $referencia, 'mensaje' => 'Pago aprobado'];
    }

    // Devuelve dinero a la tarjeta con la que se hizo el pago
    public function reembolsar(string $referencia, float $monto): array
    {
        usleep(500000);

        if ($monto <= 0) {
            return ['ok' => false, 'mensaje' => 'El monto del reembolso no es valido'];
        }

        return [
            'ok' => true,
            'referencia' => 'RF-' . strtoupper(bin2hex(random_bytes(6))),
            'mensaje' => 'Reembolso aprobado',
        ];
    }

    private function marca(string $numero): ?string
    {
        if (strlen($numero) !== 16) {
            return null;
        }

        if ($numero[0] === '4') {
            return 'Visa';
        }

        $dos = (int) substr($numero, 0, 2);
        $cuatro = (int) substr($numero, 0, 4);

        if (($dos >= 51 && $dos <= 55) || ($cuatro >= 2221 && $cuatro <= 2720)) {
            return 'Mastercard';
        }

        return null;
    }

    // Algoritmo de Luhn: detecta numeros de tarjeta mal escritos
    private function luhn(string $numero): bool
    {
        $suma = 0;
        $doblar = false;

        for ($i = strlen($numero) - 1; $i >= 0; $i--) {
            $digito = (int) $numero[$i];

            if ($doblar) {
                $digito *= 2;

                if ($digito > 9) {
                    $digito -= 9;
                }
            }

            $suma += $digito;
            $doblar = !$doblar;
        }

        return $suma % 10 === 0;
    }

    private function error(string $mensaje): array
    {
        return ['ok' => false, 'mensaje' => $mensaje];
    }
}
