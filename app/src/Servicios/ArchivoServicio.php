<?php

declare(strict_types=1);

namespace NexoTalento\Servicios;

use finfo;
use NexoTalento\Nucleo\Configuracion;

final class ArchivoServicio
{
    public const IMAGENES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    public const DOCUMENTOS = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

    private readonly string $directorio;
    private readonly string $url;

    public function __construct()
    {
        $this->directorio = rtrim(str_replace('\\', '/', Configuracion::obtener('cargas.directorio')), '/');
        $this->url = trim(Configuracion::obtener('cargas.url'), '/');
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
        if ($ruta === null || !str_starts_with($ruta, $this->url . '/')) {
            return;
        }

        $archivo = realpath($this->directorio . '/' . substr($ruta, strlen($this->url) + 1));

        if ($archivo !== false && str_starts_with(str_replace('\\', '/', $archivo), $this->directorio . '/') && is_file($archivo)) {
            unlink($archivo);
        }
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

        $destino = $this->directorio . '/' . $carpeta;

        if (!is_dir($destino) && !mkdir($destino, 0775, true) && !is_dir($destino)) {
            throw new ArchivoInvalido('No fue posible preparar la carpeta de archivos.');
        }

        $nombre = bin2hex(random_bytes(16)) . '.' . $tipos[$tipo];

        if (!move_uploaded_file($archivo['tmp_name'], $destino . '/' . $nombre)) {
            throw new ArchivoInvalido('No fue posible guardar el archivo.');
        }

        return $this->url . '/' . $carpeta . '/' . $nombre;
    }
}
