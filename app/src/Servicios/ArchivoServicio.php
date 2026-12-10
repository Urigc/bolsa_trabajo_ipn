<?php

declare(strict_types=1);

namespace NexoTalento\Servicios;

use finfo;
use NexoTalento\Nucleo\Configuracion;

final class ArchivoServicio
{
    public const IMAGENES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    public const DOCUMENTOS = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

    private const RUTA = '#^(fotos|logotipos|certificaciones)/([a-f0-9]{32}\.[a-z]+)$#';

    private readonly string $origen;
    private readonly string $llave;

    public function __construct()
    {
        $this->origen = rtrim((string) getenv('SUPABASE_URL'), '/');
        $this->llave = (string) getenv('SUPABASE_SECRET_KEY');
    }

    public function guardarImagen(array $archivo, string $carpeta): string
    {
        return $this->guardar($archivo, $carpeta, self::IMAGENES, Configuracion::obtener('cargas.imagen_maxima'));
    }

    public function guardarDocumento(array $archivo, string $carpeta): string
    {
        return $this->guardar($archivo, $carpeta, self::DOCUMENTOS, Configuracion::obtener('cargas.documento_maximo'));
    }

    public function eliminar(?string $ruta): void
    {
        if ($ruta === null || !preg_match(self::RUTA, $ruta, $partes)) {
            return;
        }

        try {
            $this->solicitar('DELETE', '/object/' . $partes[1], json_encode(['prefixes' => [$partes[2]]]), 'application/json');
        } catch (ArchivoInvalido $error) {
            error_log($error->getMessage());
        }
    }

    public function urlFirmada(?string $ruta, int $segundos = 120): string
    {
        if ($ruta === null || !preg_match(self::RUTA, $ruta, $partes)) {
            return '';
        }

        try {
            $respuesta = $this->solicitar('POST', '/object/sign/' . $partes[1] . '/' . $partes[2], json_encode(['expiresIn' => $segundos]), 'application/json');
        } catch (ArchivoInvalido $error) {
            error_log($error->getMessage());

            return '';
        }

        $firmada = (string) ($respuesta['signedURL'] ?? '');

        return match (true) {
            $firmada === '' => '',
            str_starts_with($firmada, 'http') => $firmada,
            str_starts_with($firmada, '/storage/v1') => $this->origen . $firmada,
            default => $this->origen . '/storage/v1' . $firmada,
        };
    }

    private function guardar(array $archivo, string $carpeta, array $tipos, int $maximo): string
    {
        $error = $archivo['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || ($archivo['size'] ?? 0) > $maximo) {
            throw new ArchivoInvalido('El archivo supera el tamaño máximo de ' . intdiv($maximo, 1024 * 1024) . ' MB.');
        }

        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'] ?? '')) {
            throw new ArchivoInvalido('No pudimos recibir el archivo. Inténtalo de nuevo.');
        }

        $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);

        if (!isset($tipos[$tipo])) {
            throw new ArchivoInvalido('El tipo de archivo no está permitido. Usa ' . strtoupper(implode(', ', array_unique($tipos))) . '.');
        }

        $nombre = bin2hex(random_bytes(16)) . '.' . $tipos[$tipo];

        $this->solicitar('POST', "/object/{$carpeta}/{$nombre}", (string) file_get_contents($archivo['tmp_name']), $tipo);

        return $carpeta . '/' . $nombre;
    }

    private function solicitar(string $metodo, string $ruta, string $cuerpo, string $tipo): array
    {
        $cabeceras = ['apikey: ' . $this->llave, 'Content-Type: ' . $tipo];

        if (str_starts_with($this->llave, 'eyJ')) {
            $cabeceras[] = 'Authorization: Bearer ' . $this->llave;
        }

        $curl = curl_init($this->origen . '/storage/v1' . $ruta);
        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $metodo,
            CURLOPT_POSTFIELDS => $cuerpo,
            CURLOPT_HTTPHEADER => $cabeceras,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
        ]);

        $respuesta = curl_exec($curl);
        $estado = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $fallo = curl_error($curl);
        curl_close($curl);

        if ($respuesta === false || $estado < 200 || $estado >= 300) {
            error_log("Storage {$metodo} {$ruta} respondió {$estado} {$fallo} " . (string) $respuesta);

            throw new ArchivoInvalido('No fue posible guardar el archivo.');
        }

        $datos = json_decode((string) $respuesta, true);

        return is_array($datos) ? $datos : [];
    }
}
