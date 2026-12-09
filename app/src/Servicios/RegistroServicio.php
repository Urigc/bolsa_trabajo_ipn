<?php

declare(strict_types=1);

namespace NexoTalento\Servicios;

use NexoTalento\Datos\Conexion;
use NexoTalento\Repositorios\AcademicoRepositorio;
use NexoTalento\Repositorios\EmpresaRepositorio;
use NexoTalento\Repositorios\EstudianteRepositorio;
use NexoTalento\Repositorios\UsuarioRepositorio;
use NexoTalento\Seguridad\Acceso;
use NexoTalento\Seguridad\Sesion;
use PDOException;

final class RegistroServicio
{
    private readonly Conexion $bd;
    private readonly UsuarioRepositorio $usuarios;
    private readonly ArchivoServicio $archivos;

    public function __construct()
    {
        $this->bd = Conexion::obtener();
        $this->usuarios = new UsuarioRepositorio($this->bd);
        $this->archivos = new ArchivoServicio();
    }

    public function registrarEstudiante(array $datos, ?array $foto): array
    {
        $estudiantes = new EstudianteRepositorio($this->bd);
        $errores = $this->erroresDeCorreo($datos['correo']);

        if ($datos['no_boleta'] !== null && $estudiantes->existeBoleta($datos['no_boleta'])) {
            $errores[] = 'Ya existe una cuenta con ese número de boleta.';
        }

        if (!(new AcademicoRepositorio($this->bd))->carreraDisponible($datos['carrera_id'])) {
            $errores[] = 'La carrera seleccionada no está disponible.';
        }

        return $errores === [] ? $this->registrar(Acceso::ESTUDIANTE, $datos, $foto, 'fotos', $estudiantes->crear(...)) : $errores;
    }

    public function registrarEmpresa(array $datos, ?array $logotipo): array
    {
        $empresas = new EmpresaRepositorio($this->bd);
        $errores = $this->erroresDeCorreo($datos['correo']);

        if ($empresas->existeRfc($datos['rfc'])) {
            $errores[] = 'Ya existe una empresa registrada con ese RFC.';
        }

        return $errores === [] ? $this->registrar(Acceso::EMPRESA, $datos, $logotipo, 'logotipos', $empresas->crear(...)) : $errores;
    }

    private function erroresDeCorreo(string $correo): array
    {
        return $this->usuarios->existeCorreo($correo) ? ['Ya existe una cuenta con ese correo electrónico.'] : [];
    }

    private function registrar(string $rol, array $datos, ?array $imagen, string $carpeta, callable $crearPerfil): array
    {
        $fotoUrl = null;

        try {
            $fotoUrl = $imagen === null ? null : $this->archivos->guardarImagen($imagen, $carpeta);
        } catch (ArchivoInvalido $error) {
            return [$error->getMessage()];
        }

        $perfil = array_diff_key($datos, array_flip(['correo', 'contrasena']));

        try {
            [$usuarioId, $perfilId] = $this->bd->transaccion(function () use ($rol, $datos, $fotoUrl, $perfil, $crearPerfil): array {
                $usuarioId = $this->usuarios->crear($rol, $datos['correo'], password_hash($datos['contrasena'], PASSWORD_DEFAULT), $fotoUrl);

                return [$usuarioId, $crearPerfil($usuarioId, $perfil)];
            });
        } catch (PDOException $error) {
            $this->archivos->eliminar($fotoUrl);

            if (Conexion::esDuplicado($error)) {
                return ['El correo, la boleta o el RFC ya están registrados.'];
            }

            throw $error;
        }

        Sesion::autenticar($usuarioId, $rol, $perfilId);

        return [];
    }
}
