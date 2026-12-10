<?php

declare(strict_types=1);

namespace NexoTalento\Servicios;

use finfo;
use NexoTalento\Nucleo\Configuracion;

/**
 * Guarda y entrega archivos en Supabase Storage usando su API compatible con S3
 * (firma AWS Signature V4), que no depende de las claves JWT de la API.
 *
 * Variables de entorno:
 *   SUPABASE_URL                 https://TUREF.supabase.co  (también arma las URL públicas)
 *   SUPABASE_S3_ACCESS_KEY_ID    Storage > S3 Configuration > Access keys
 *   SUPABASE_S3_SECRET_ACCESS_KEY
 *   SUPABASE_S3_REGION           la región que muestra esa misma pantalla (p. ej. us-east-1)
 *   SUPABASE_S3_ENDPOINT         opcional; por defecto https://TUREF.storage.supabase.co/storage/v1/s3
 */
final class ArchivoServicio
{
    public const IMAGENES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    public const DOCUMENTOS = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

    private const RUTA = '#^(fotos|logotipos|certificaciones)/([a-f0-9]{32}\.[a-z]+)$#';
    private const TIPOS_POR_EXTENSION = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

    private readonly string $host;
    private readonly string $rutaBase;
    private readonly string $region;
    private readonly string $accesoId;
    private readonly string $accesoSecreto;

    public function __construct()
    {
        $origen = trim((string) getenv('SUPABASE_URL'));
        $endpoint = trim((string) getenv('SUPABASE_S3_ENDPOINT'));

        if ($endpoint === '') {
            $referencia = explode('.', (string) parse_url($origen, PHP_URL_HOST))[0];
            $endpoint = 'https://' . $referencia . '.storage.supabase.co/storage/v1/s3';
        }

        $this->host = (string) parse_url($endpoint, PHP_URL_HOST);
        $this->rutaBase = rtrim((string) parse_url($endpoint, PHP_URL_PATH), '/');
        $this->region = trim((string) getenv('SUPABASE_S3_REGION'));
        $this->accesoId = trim((string) getenv('SUPABASE_S3_ACCESS_KEY_ID'));
        $this->accesoSecreto = trim((string) getenv('SUPABASE_S3_SECRET_ACCESS_KEY'));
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
            $this->solicitar('DELETE', $partes[1], $partes[2]);
        } catch (ArchivoInvalido $error) {
            error_log($error->getMessage());
        }
    }

    /** @return array{tipo: string, cuerpo: string}|null */
    public function descargar(?string $ruta): ?array
    {
        if ($ruta === null || !preg_match(self::RUTA, $ruta, $partes)) {
            return null;
        }

        try {
            $cuerpo = $this->solicitar('GET', $partes[1], $partes[2]);
        } catch (ArchivoInvalido $error) {
            error_log($error->getMessage());

            return null;
        }

        $extension = substr($partes[2], strrpos($partes[2], '.') + 1);

        return ['tipo' => self::TIPOS_POR_EXTENSION[$extension] ?? 'application/octet-stream', 'cuerpo' => $cuerpo];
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

        $this->solicitar('PUT', $carpeta, $nombre, (string) file_get_contents($archivo['tmp_name']), $tipo);

        return $carpeta . '/' . $nombre;
    }

    private function solicitar(string $metodo, string $bucket, string $objeto, string $cuerpo = '', string $tipo = ''): string
    {
        $ruta = $this->rutaBase . '/' . $bucket . '/' . rawurlencode($objeto);
        $ahora = gmdate('Ymd\THis\Z');
        $hash = hash('sha256', $cuerpo);

        $cabeceras = ['host' => $this->host, 'x-amz-content-sha256' => $hash, 'x-amz-date' => $ahora];

        if ($tipo !== '') {
            $cabeceras['content-type'] = $tipo;
        }

        [$firmadas, $firma] = self::firmar($this->accesoSecreto, $this->region, $ahora, $metodo, $ruta, $cabeceras, $hash);

        $enviar = ['Expect:'];

        foreach ($cabeceras as $nombre => $valor) {
            if ($nombre !== 'host') {
                $enviar[] = $nombre . ': ' . $valor;
            }
        }

        $enviar[] = sprintf(
            'Authorization: AWS4-HMAC-SHA256 Credential=%s/%s/%s/s3/aws4_request, SignedHeaders=%s, Signature=%s',
            $this->accesoId,
            substr($ahora, 0, 8),
            $this->region,
            $firmadas,
            $firma
        );

        $curl = curl_init('https://' . $this->host . $ruta);
        $opciones = [
            CURLOPT_CUSTOMREQUEST => $metodo,
            CURLOPT_HTTPHEADER => $enviar,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
        ];

        if ($metodo === 'PUT') {
            $opciones[CURLOPT_POSTFIELDS] = $cuerpo;
        }

        curl_setopt_array($curl, $opciones);

        $respuesta = curl_exec($curl);
        $estado = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $fallo = curl_error($curl);
        curl_close($curl);

        if ($respuesta === false || $estado < 200 || $estado >= 300) {
            error_log("Storage S3 {$metodo} {$bucket}/{$objeto} respondió {$estado} {$fallo} " . (string) $respuesta);

            throw new ArchivoInvalido('No fue posible guardar el archivo.');
        }

        return (string) $respuesta;
    }

    /**
     * AWS Signature V4 para S3. Las claves de $cabeceras deben ir en minúsculas.
     *
     * @return array{0: string, 1: string} cabeceras firmadas y firma en hexadecimal
     */
    private static function firmar(string $secreto, string $region, string $ahora, string $metodo, string $ruta, array $cabeceras, string $hashCuerpo): array
    {
        ksort($cabeceras);

        $canonicas = '';

        foreach ($cabeceras as $nombre => $valor) {
            $canonicas .= $nombre . ':' . trim($valor) . "\n";
        }

        $firmadas = implode(';', array_keys($cabeceras));
        $solicitud = implode("\n", [
            $metodo,
            self::codificarRuta($ruta),
            '',
            $canonicas,
            $firmadas,
            $hashCuerpo,
        ]);

        $fecha = substr($ahora, 0, 8);
        $alcance = "{$fecha}/{$region}/s3/aws4_request";
        $paraFirmar = "AWS4-HMAC-SHA256\n{$ahora}\n{$alcance}\n" . hash('sha256', $solicitud);

        $llave = hash_hmac('sha256', 'aws4_request',
            hash_hmac('sha256', 's3',
                hash_hmac('sha256', $region,
                    hash_hmac('sha256', $fecha, 'AWS4' . $secreto, true), true), true), true);

        return [$firmadas, hash_hmac('sha256', $paraFirmar, $llave)];
    }

    private static function codificarRuta(string $ruta): string
    {
        return implode('/', array_map(static fn (string $parte): string => rawurlencode(rawurldecode($parte)), explode('/', $ruta)));
    }
}
