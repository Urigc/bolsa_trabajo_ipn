# Bolsa de Trabajo IPN

Proyecto de la materia de Desarrollo Web: una bolsa de trabajo donde **estudiantes**, **empresas** y **administración** interactúan (perfiles, vacantes, postulaciones, certificaciones y cálculo de afinidad entre estudiante y vacante).

Está hecha en **PHP** sin framework. JavaScript se usa solo para detalles visuales (por ejemplo, los modales).

Este documento explica **cómo está armado el proyecto hoy** y, sobre todo, **cómo se pasó** de una máquina virtual Debian con MariaDB y carpetas locales a un despliegue en la nube con Render, Supabase y Docker. Está escrito para que cualquier integrante del equipo pueda entender las decisiones y repetir el proceso.

---

## 1. Resumen de la arquitectura

| Pieza | Antes (máquina virtual Debian) | Ahora (producción) |
|---|---|---|
| Servidor web y PHP | Apache + PHP instalados en la VM | Apache + PHP 8.3 dentro de un contenedor **Docker** en **Render** |
| Base de datos | MariaDB 11.8 | **PostgreSQL** en **Supabase** |
| Archivos subidos (fotos, logotipos, PDF) | Carpeta `cargas/` en el disco de la VM (permisos 775) | **Supabase Storage** (buckets) |
| Código | Carpeta del proyecto en la VM | Repositorio en **GitHub**; Render lo despliega desde ahí |
| Configuración | Constantes en el código | **Variables de entorno** en Render |

```mermaid
flowchart LR
    U[Navegador] --> R[Render<br/>contenedor Docker<br/>Apache + PHP 8.3]
    R -- "PDO pgsql (SSL)" --> P[(Supabase<br/>PostgreSQL)]
    R -- "API S3 firmada (cURL)" --> S[Supabase Storage<br/>buckets]
    U -- "fotos y logotipos<br/>(URL pública)" --> S
    G[GitHub] -- "deploy automático" --> R
```

La VM Debian se conserva como entorno de desarrollo y como respaldo de la entrega original. El profesor pide que el proyecto funcione tanto en la VM como desplegado en un dominio propio.

---

## 2. Estructura del repositorio

```
.
├── Dockerfile              # Imagen para Render (PHP 8.3 + Apache + pdo_pgsql)
├── index.php, login.php, registro.php, registro-empresa.php, cerrar-sesion.php
├── certificacion.php       # Entrega de certificados privados (verifica permisos)
├── admin/                  # Pantallas de administración
├── empresa/                # Pantallas de empresa
├── estudiante/             # Pantallas de estudiante
├── assets/                 # css, js, img
└── app/                    # Lógica de la aplicación (Apache la bloquea desde fuera)
    ├── arranque.php        # Autoload, conexión, sesión y manejo de errores
    ├── conexion.php        # Clase Conexion (PDO a PostgreSQL)
    ├── configuracion.php   # Parámetros (tamaños máximos de archivos, etc.)
    ├── funciones.php       # Ayudantes de vistas (url(), archivo_url(), ...)
    ├── src/
    │   ├── Nucleo/         # Peticion, Ruta, Vista, Configuracion, ManejadorErrores
    │   ├── Seguridad/      # Sesion, Acceso (roles ADMIN, ESTUDIANTE, EMPRESA)
    │   ├── Repositorios/   # Consultas SQL por entidad
    │   ├── Servicios/      # ArchivoServicio, RegistroServicio, AutenticacionServicio
    │   ├── Datos/          # Conexion y consultas de afinidad
    │   └── Validacion/
    └── vistas/             # Plantillas HTML
```

---

## 3. Paso 1: Render y el Dockerfile

**Problema.** Render no ofrece un entorno nativo de PHP. Sus servicios web nativos cubren otros lenguajes, así que para ejecutar PHP hay que entregarle una **imagen Docker** que ya traiga todo lo necesario.

**Solución.** El `Dockerfile` del repositorio parte de la imagen oficial `php:8.3-apache` y la ajusta:

- **Extensión `pdo_pgsql`** (con `libpq-dev`), porque la base de datos ahora es PostgreSQL. La imagen ya incluye cURL, que se usa para hablar con Storage.
- **Puerto.** Render indica el puerto con la variable `PORT`. Se configura `ENV PORT=10000` y se cambia Apache para que escuche en `${PORT}` en lugar del 80.
- **HTTPS detrás del proxy de Render.** Render termina el HTTPS y reenvía como HTTP; `SetEnvIf X-Forwarded-Proto "https" HTTPS=on` hace que PHP sepa que la conexión original era segura (cookies de sesión `secure`, enlaces correctos).
- **Seguridad.** La carpeta `app/` se bloquea con `Require all denied`, de modo que nadie pueda abrir su código por URL.
- **Límites de subida.** `upload_max_filesize=6M` y `post_max_size=12M` (la aplicación aplica además sus propios límites de 2 MB para imágenes y 5 MB para documentos).
- `COPY . /var/www/html/` copia el código dentro de la imagen.

**En Render** se crea un *Web Service* con entorno **Docker**, conectado al repositorio de GitHub y a la rama de despliegue. Cada `git push` a esa rama genera un despliegue nuevo.

> **Importante: el disco del contenedor es efímero.** Todo lo que se escriba dentro del contenedor (por ejemplo, subir archivos a una carpeta) **se pierde en cada despliegue o reinicio**. Esa es la razón principal por la que los archivos tuvieron que salir del servidor, como se explica en la sección 5.

---

## 4. Paso 2: de MariaDB a PostgreSQL en Supabase

**Por qué.** La VM usaba MariaDB, pero Supabase ofrece PostgreSQL administrado, accesible desde internet y con respaldo, que es lo que el despliegue en la nube necesita.

**Qué se hizo.**

1. Se exportó la base original de MariaDB (`.sql` de phpMyAdmin) y se recreó el esquema y los datos en Supabase.
2. Se cambió la clase `Conexion` para usar **PDO con `pgsql`** y `sslmode=require`. Los datos de conexión salen de variables de entorno (sección 6), no del código.
3. Se **reescribieron las consultas SQL** que usaban sintaxis exclusiva de MySQL/MariaDB. Los casos típicos:

| MariaDB / MySQL | PostgreSQL |
|---|---|
| `SUM(condicion)` | `COUNT(*) FILTER (WHERE condicion)` |
| `NOW() - INTERVAL 7 DAY` | `NOW() - INTERVAL '7 days'` |
| `LIKE` sin distinguir mayúsculas | `ILIKE` |
| `LAST_INSERT_ID()` | `SELECT lastval()` |
| Conversión implícita de tipos | `CAST(x AS bigint)`, `x::int` |
| `AUTO_INCREMENT` | secuencias / identidad |
| `ENUM(...)` | texto con restricción CHECK o tipo enumerado |

4. Se **recrearon los triggers** del esquema original. Son tres reglas de negocio que protegen los datos:
   - `trg_postulaciones_before_insert`: solo permite postularse a vacantes abiertas, con empresa y estudiante activos.
   - `trg_postulaciones_before_update`: impide cambiar la vacante o el estudiante de una postulación, reabrir una retirada o modificar una ya seleccionada.
   - `trg_vacantes_before_update`: exige un sueldo neto mayor a cero.

   La aplicación reconoce estos errores en `Conexion::esReglaNegocio()` (códigos `45000` de MariaDB y `P0001` de PostgreSQL) y muestra el mensaje al usuario.

   Para comprobar que existen en Supabase:
   ```sql
   SELECT tgname, tgrelid::regclass FROM pg_trigger WHERE NOT tgisinternal;
   ```
5. **Revisión posterior.** Al probar cada pantalla aparecieron errores que no se ven al migrar solo los datos. Todos fueron del código, no de Supabase:
   - Un paréntesis faltante en una consulta de completitud del perfil.
   - `SUM()` y `INTERVAL` de MySQL en el resumen de empresa.
   - Una columna (`total_carreras`) que la vista pedía y la consulta ya no devolvía.

> **Lección:** migrar una base no termina cuando los datos están cargados. Hay que **recorrer todas las pantallas de todos los roles** y revisar el log de Render.

**Pendientes de verificar al migrar datos de ejemplo:**
- Las **secuencias** de los identificadores deben quedar después del mayor `id` importado; si no, un registro nuevo falla con `23505`. Se ajustan con `setval(pg_get_serial_sequence('tabla','id'), (SELECT MAX(id) FROM tabla))`.
- Las restricciones `CHECK` del esquema original deben existir también en PostgreSQL.

---

## 5. Paso 3: de la carpeta `cargas/` a Supabase Storage

### 5.1 Cómo era antes

En la VM, al subir una foto o un PDF, PHP lo guardaba con `move_uploaded_file()` en la carpeta `cargas/` (con `mkdir` y permisos `775`) y la base guardaba una ruta como `cargas/fotos/<nombre>.jpg`. Eso funciona en una VM porque el disco es persistente, pero **no sirve en Render**, donde el disco del contenedor se borra en cada despliegue.

### 5.2 Cómo es ahora

Los archivos viven en **Supabase Storage**, organizados en **tres buckets** con el mismo nombre que tenían las carpetas:

| Bucket | Acceso | Límite | Tipos permitidos |
|---|---|---|---|
| `fotos` | público | 2 MB | jpeg, png, webp |
| `logotipos` | público | 2 MB | jpeg, png, webp |
| `certificaciones` | **privado** | 5 MB | pdf, jpeg, png |

Se crean en el *SQL Editor* de Supabase:

```sql
INSERT INTO storage.buckets (id, name, public, file_size_limit, allowed_mime_types) VALUES
  ('fotos', 'fotos', true, 2097152, ARRAY['image/jpeg','image/png','image/webp']),
  ('logotipos', 'logotipos', true, 2097152, ARRAY['image/jpeg','image/png','image/webp']),
  ('certificaciones', 'certificaciones', false, 5242880, ARRAY['application/pdf','image/jpeg','image/png'])
ON CONFLICT (id) DO NOTHING;
```

**Decisiones de diseño:**

- **La base guarda solo `bucket/archivo`**, por ejemplo `fotos/ab12...f3.jpg`. La URL completa se calcula en `archivo_url()` (`app/funciones.php`) a partir de `SUPABASE_URL`. Así no se guardan direcciones que dependan del proyecto.
- **Nombres aleatorios** (32 caracteres hexadecimales): evitan colisiones y no revelan el nombre original.
- **Fotos y logotipos son públicos**: se muestran con una URL directa de Supabase, sin pasar por PHP.
- **Los certificados son privados** porque contienen datos personales. No tienen URL pública: el enlace "Ver documento" apunta a `certificacion.php?id=...`, que verifica la sesión, que la cuenta esté activa y que un estudiante solo abra **sus propios** documentos (empresas y administración pueden ver cualquiera). Si está permitido, PHP descarga el archivo de Storage y se lo entrega al navegador.
- **El servidor valida antes de subir**: tamaño máximo y tipo real del archivo (con `finfo`, no por la extensión).
- **Rollback**: si el registro de un usuario falla después de subir su foto, el código elimina el archivo recién subido.
- No se usó un trigger de base de datos para guardar la ruta automáticamente: los certificados necesitan datos del formulario (título, institución, fecha) que el bucket no conoce, y se perdería el control del rollback.

### 5.3 Por qué se usa la API S3 (y no la API REST de Storage)

La primera implementación subía archivos con la **API REST** de Storage usando una clave de Supabase. No funcionó, y los errores del log fueron guiando la solución:

| Intento | Error en el log | Qué significaba |
|---|---|---|
| Clave nueva `sb_secret_...` en `apikey` | `401 No access token provided` | Storage exige un token en `Authorization` |
| La misma clave también en `Authorization` | `401 JWT could not be decoded` | La clave nueva no es un JWT y Storage no la entiende |
| Clave legacy `service_role` | `401 JWT failed verification` | La firma de esa clave no era válida para el proyecto |

Como la API REST dependía de claves JWT, se cambió al **endpoint compatible con S3** de Supabase Storage. Este usa su propio par de credenciales (Access Key ID y Secret Access Key), pensado para uso en servidores, y no depende de las claves JWT del proyecto.

`app/src/Servicios/ArchivoServicio.php` implementa las operaciones necesarias (subir, descargar y eliminar) con **cURL** y firma las peticiones con **AWS Signature V4**, sin instalar ninguna librería. La firma se verificó contra los ejemplos de la documentación de AWS.

El último error que apareció fue `400 Project not specified`. La causa era la variable `SUPABASE_URL`: el servicio deduce el proyecto a partir de ella para construir la dirección `https://<ref>.storage.supabase.co/storage/v1/s3`. Si la variable está vacía, no tiene `https://` o no es la URL del proyecto, la petición no sabe a qué proyecto va.

> **Lección:** ante un error de una API externa, lo primero es leer el **código y el mensaje exactos** del log. En este caso cada mensaje apuntaba a una causa distinta.

---

## 6. Variables de entorno (Render → *Environment*)

**Nunca se suben al repositorio.** Solo se configuran en Render (y en el entorno de Apache si se prueba en la VM).

| Variable | Para qué sirve |
|---|---|
| `NEXO_DB_HOST` | Servidor de PostgreSQL (Supabase) |
| `NEXO_DB_PUERTO` | Puerto de la base de datos |
| `NEXO_DB_NOMBRE` | Nombre de la base de datos |
| `NEXO_DB_USUARIO` | Usuario de la base de datos |
| `NEXO_DB_CONTRASENA` | Contraseña de la base de datos |
| `SUPABASE_URL` | URL del proyecto, **con `https://`**: `https://TUREF.supabase.co` |
| `SUPABASE_S3_ACCESS_KEY_ID` | Access Key ID de *Storage → S3 Configuration* |
| `SUPABASE_S3_SECRET_ACCESS_KEY` | Secret Access Key (solo se muestra al crearla) |
| `SUPABASE_S3_REGION` | Región que muestra esa pantalla, por ejemplo `us-east-1` |
| `SUPABASE_S3_ENDPOINT` | Opcional. Solo si el endpoint no es el estándar `https://TUREF.storage.supabase.co/storage/v1/s3` |

Si una credencial se expone (por ejemplo, en un chat o en un commit), debe **revocarse y generarse otra**.

---

## 7. Cómo desplegar desde cero

1. **Supabase:** crear el proyecto, cargar el esquema y los datos, y comprobar los triggers y las secuencias (sección 4).
2. **Supabase:** crear los tres buckets con el SQL de la sección 5.2. No crear políticas RLS sobre `storage.objects`: la aplicación sube con credenciales S3 de servidor y sin políticas nadie más puede subir ni listar.
3. **Supabase:** en *Storage → S3 Configuration*, crear un par de credenciales y anotar la región.
4. **Render:** crear un *Web Service* con entorno Docker, conectar el repositorio y agregar las variables de la sección 6.
5. Hacer `git push` y esperar el despliegue.
6. **Probar** (sección 8).

Las líneas `GET /assets/img/logo.svg ... "Render/1.0"` que aparecen en el log son las comprobaciones de estado de Render, no son errores.

---

## 8. Lista de pruebas después de desplegar

1. Entrar con un usuario de cada rol (administrador, empresa, estudiante) y abrir **todas** sus pantallas.
2. Registrar un estudiante con foto: el archivo debe aparecer en *Storage → fotos* y el avatar debe verse.
3. En el perfil, agregar un certificado en PDF: debe aparecer en el bucket `certificaciones` y "Ver documento" debe abrirlo.
4. Quitar el certificado: el objeto debe desaparecer del bucket.
5. Como empresa, abrir un certificado desde *Candidatos*.
6. Como otro estudiante, intentar abrir el certificado de alguien más: debe responder "Documento no disponible".

**Datos de ejemplo antiguos:** las rutas que empiezan con `cargas/` se convierten con `UPDATE ... regexp_replace(ruta, '^cargas/', '')`, pero los archivos físicos no se migran solos. Las rutas del tipo `uploads/...` de los datos de prueba no existen en Storage, por lo que mostrarán "Documento no disponible" hasta subir un archivo real.

---

## 9. Cómo diagnosticar un error: ¿código o Supabase?

El log de Render (*Logs*) dice casi siempre dónde está el problema:

| Lo que aparece | Dónde buscar |
|---|---|
| `Undefined array key "x"` | Código: la consulta no devuelve esa columna |
| `SQLSTATE 42601` (sintaxis) | Código: SQL escrito para MySQL |
| `42703` columna inexistente, `42P01` tabla inexistente | Esquema de Supabase |
| `23505` duplicado, `23503` llave foránea | Datos o secuencias |
| `P0001` | Un trigger rechazó la operación (regla de negocio esperada) |
| `Storage S3 ... respondió 403` | Credenciales o región S3 incorrectas |
| `Storage S3 ... respondió 400/404` | `SUPABASE_URL`, endpoint o bucket incorrectos |
| `SUPABASE_URL no es válida` | Revisar esa variable en Render |
| Error de conexión a la base | Variables `NEXO_DB_*` |

---

## 10. Guía para documentar una migración (para el equipo)

Al documentar un cambio de infraestructura, conviene responder siempre estas preguntas, en este orden:

1. **Qué teníamos y por qué ya no sirve** (por ejemplo: el disco del contenedor es efímero).
2. **Qué elegimos y qué alternativas se descartaron**, con la razón.
3. **Qué cambió exactamente** en el código, la base de datos y la configuración.
4. **Qué problemas aparecieron** y cómo se identificó la causa (guardar el mensaje de error literal ayuda mucho).
5. **Cómo se prueba** que funciona.
6. **Qué queda pendiente o fuera de lo verificado.**

Y estas reglas prácticas:

- Nunca escribir contraseñas ni claves en el README ni en el código; solo el **nombre** de la variable.
- Anotar qué se **comprobó realmente** y qué se supone.
- Mantener este documento actualizado cuando cambie el proceso de despliegue.
