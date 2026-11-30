<?php
/**
 * clase5/includes/formularios.php
 * Funciones de la Clase 5: captura, sanitización y validación de datos
 * recibidos por POST y GET.
 *
 * Pipeline que siguen todos los campos:
 *   1. Existencia  -> filter_input() devuelve null/false si la clave no llegó (no hay "Undefined array key")
 *   2. Sanitizar   -> trim(), se quitan caracteres de control, FILTER_SANITIZE_EMAIL, (int)/(float)
 *   3. Validar     -> empty(), largo, FILTER_VALIDATE_EMAIL / INT / FLOAT, listas blancas
 *   4. Escapar     -> htmlspecialchars() (función e()) justo antes de imprimir con echo
 */
require_once __DIR__ . '/../../includes/funciones.php';   // sesión, e(), CSRF, storage
require_once __DIR__ . '/../../includes/datos.php';        // catálogo de productos

/* ---------- 1. Captura (existencia) ---------- */

/**
 * Lee un campo de $_POST o $_GET con filter_input().
 * Devuelve '' si el campo no existe o si no es un texto (por ejemplo, un arreglo campo[]=x).
 */
function capturar(int $tipo, string $campo): string
{
    $valor = filter_input($tipo, $campo, FILTER_UNSAFE_RAW, FILTER_REQUIRE_SCALAR);

    return is_string($valor) ? $valor : '';
}

/* ---------- 2. Sanitización de entradas ---------- */

/** Texto libre: sin espacios en los extremos y sin caracteres de control (NUL, ESC, etc.). */
function limpiar_texto(string $texto, bool $multilinea = false): string
{
    $patron = $multilinea
        ? '/[^\P{C}\n]+/u'   // conserva solo el salto de línea
        : '/\p{C}+/u';       // elimina todo carácter de control

    $limpio = preg_replace($patron, '', str_replace("\r\n", "\n", $texto));

    // Si el texto no era UTF-8 válido, preg_replace devuelve null: se descarta
    return trim($limpio ?? '');
}

/** Correo: se quitan los caracteres que no pueden formar parte de una dirección. */
function limpiar_correo(string $correo): string
{
    return (string) filter_var(trim($correo), FILTER_SANITIZE_EMAIL);
}

/** Cantidad de caracteres de un texto (cuenta bien las tildes). */
function largo_texto(string $texto): int
{
    return mb_strlen($texto, 'UTF-8');
}

/* ---------- 3. Validación en el servidor ---------- */

/** true si el correo tiene un formato válido (RFC 822). */
function validar_correo(string $correo): bool
{
    return $correo !== '' && strlen($correo) <= 120
        && filter_var($correo, FILTER_VALIDATE_EMAIL) !== false;
}

/** Devuelve el entero validado dentro del rango, o null si no es válido. */
function validar_entero(string $valor, int $min, int $max): ?int
{
    $entero = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);

    return $entero === false ? null : $entero;
}

/** Devuelve el decimal validado dentro del rango, o null si no es válido. */
function validar_decimal(string $valor, float $min, float $max): ?float
{
    $decimal = filter_var(str_replace(',', '.', $valor), FILTER_VALIDATE_FLOAT);

    return ($decimal === false || $decimal < $min || $decimal > $max) ? null : (float) $decimal;
}

/* ---------- 4. Escapado de salida ---------- */
// e() está definida en config/env.php: htmlspecialchars($texto, ENT_QUOTES, 'UTF-8')

/** Valor escapado para volver a llenar un campo si hubo errores (persistencia). */
function valor(array $datos, string $campo): string
{
    return e($datos[$campo] ?? '');
}

/** Atributo "selected" si la opción coincide con el valor guardado. */
function seleccionado(array $datos, string $campo, string $opcion): string
{
    return ($datos[$campo] ?? '') === $opcion ? ' selected' : '';
}

/** Muestra el mensaje de error de un campo, si lo tiene. */
function error_campo(array $errores, string $campo): string
{
    if (!isset($errores[$campo])) {
        return '';
    }

    return '<small class="c5-error" id="error-' . e($campo) . '" role="alert">' . e($errores[$campo]) . '</small>';
}

/** Marca un campo como inválido para lectores de pantalla y para el estilo. */
function atributos_error(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? ' class="invalido" aria-invalid="true" aria-describedby="error-' . e($campo) . '"' : '';
}

/* ---------- Opiniones (formulario POST) ---------- */

/** Opciones válidas para "¿Sobre qué querés opinar?" (lista blanca). */
function temas_opinion(): array
{
    $temas = ['atencion' => 'Atención en el local', 'precios' => 'Precios', 'envios' => 'Envíos a domicilio'];

    foreach (obtener_categorias() as $clave => $categoria) {
        $temas['cat-' . $clave] = 'Productos: ' . $categoria['nombre'];
    }

    return $temas;
}

/** Guarda una opinión ya validada en storage/opiniones.log. */
function guardar_opinion(array $opinion): bool
{
    return storage_agregar_linea('opiniones.log', $opinion + ['fecha' => date('Y-m-d H:i:s')]);
}

/** Últimas opiniones guardadas (la más nueva primero). */
function ultimas_opiniones(int $cantidad = 5): array
{
    $ruta = storage_ruta('opiniones.log');

    if (!is_file($ruta)) {
        return [];
    }

    $lineas = file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    $opiniones = [];

    foreach (array_reverse(array_slice($lineas, -$cantidad)) as $linea) {
        $dato = json_decode($linea, true);

        if (is_array($dato)) {
            $opiniones[] = $dato;
        }
    }

    return $opiniones;
}

/* ---------- Búsqueda (formulario GET) ---------- */

/** Busca productos que cumplan los filtros ya validados. */
function buscar_productos(string $texto, string $categoria, ?float $precioMax, string $orden): array
{
    $encontrados = [];

    foreach (obtener_categorias() as $clave => $datosCategoria) {
        if ($categoria !== '' && $categoria !== $clave) {
            continue;
        }

        foreach ($datosCategoria['productos'] as $producto) {
            if ($texto !== '' && mb_stripos($producto['nombre'], $texto, 0, 'UTF-8') === false) {
                continue;
            }

            if ($precioMax !== null && $producto['precio'] > $precioMax) {
                continue;
            }

            $producto['categoria_nombre'] = $datosCategoria['nombre'];
            $encontrados[] = $producto;
        }
    }

    $comparar = [
        'nombre'      => static fn (array $a, array $b): int => strcasecmp($a['nombre'], $b['nombre']),
        'precio_asc'  => static fn (array $a, array $b): int => $a['precio'] <=> $b['precio'],
        'precio_desc' => static fn (array $a, array $b): int => $b['precio'] <=> $a['precio'],
    ];
    usort($encontrados, $comparar[$orden] ?? $comparar['nombre']);

    return $encontrados;
}
