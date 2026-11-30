<?php
/**
 * clase5/buscar.php  —  Formulario con envío por GET
 * Buscador de productos: los filtros viajan en la URL (?q=...&categoria=...).
 */
require_once __DIR__ . '/includes/formularios.php';

$ruta_base  = '../';
$categorias = obtener_categorias();
$ordenes    = ['nombre' => 'Nombre (A-Z)', 'precio_asc' => 'Precio: menor a mayor', 'precio_desc' => 'Precio: mayor a menor'];
$errores    = [];
$datos      = ['q' => '', 'categoria' => '', 'precio_max' => '', 'orden' => 'nombre'];
$resultados = null;     // null = todavía no se buscó nada

// Se busca solo si llegó al menos un parámetro del formulario
$buscando = isset($_GET['q']) || isset($_GET['categoria']) || isset($_GET['precio_max']) || isset($_GET['orden']);

if ($buscando) {
    // Captura + sanitización
    $datos['q']          = limpiar_texto(capturar(INPUT_GET, 'q'));
    $datos['categoria']  = limpiar_texto(capturar(INPUT_GET, 'categoria'));
    $datos['precio_max'] = limpiar_texto(capturar(INPUT_GET, 'precio_max'));
    $datos['orden']      = limpiar_texto(capturar(INPUT_GET, 'orden')) ?: 'nombre';

    // Validación en el servidor
    if (largo_texto($datos['q']) > 60) {
        $errores['q'] = 'El texto a buscar no puede superar los 60 caracteres.';
    }

    if ($datos['categoria'] !== '' && !isset($categorias[$datos['categoria']])) {
        $errores['categoria'] = 'La categoría elegida no existe.';
    }

    $precioMax = null;
    if ($datos['precio_max'] !== '') {
        $precioMax = validar_decimal($datos['precio_max'], 0.01, 100000);

        if ($precioMax === null) {
            $errores['precio_max'] = 'El precio máximo debe ser un número mayor a 0 (por ejemplo 10 o 7.50).';
        }
    }

    if (!isset($ordenes[$datos['orden']])) {
        $errores['orden'] = 'El orden elegido no es válido.';
    }

    if (!$errores) {
        $resultados = buscar_productos($datos['q'], $datos['categoria'], $precioMax, $datos['orden']);
    }
}

$titulo_pagina = 'Buscador (GET)';
$hojas_estilo  = ['css/style.css', 'clase5/css/clase5.css'];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>
    <main class="c5">
        <p class="c5-ruta"><a href="index.php">Clase 5</a> › Formulario GET</p>

        <header class="c5-titulo">
            <span class="c5-etiqueta c5-get">GET</span>
            <h1>Buscador de productos</h1>
            <p>Los filtros se envían en la URL, por eso se puede copiar o guardar el enlace de una búsqueda.</p>
        </header>

<?php if ($errores): ?>
        <section class="c5-alerta c5-fallo" role="alert">
            <h2>La búsqueda tiene errores</h2>
            <ul>
<?php foreach ($errores as $mensaje): ?>
                <li><?= e($mensaje) ?></li>
<?php endforeach; ?>
            </ul>
        </section>
<?php endif; ?>

        <form class="c5-form" method="get" action="buscar.php" novalidate>
            <div class="c5-fila">
                <div class="c5-campo c5-ancho">
                    <label for="q">¿Qué producto buscás?</label>
                    <input type="search" id="q" name="q" maxlength="60" placeholder="Ej.: leche, arroz, papas" value="<?= valor($datos, 'q') ?>"<?= atributos_error($errores, 'q') ?>>
                    <?= error_campo($errores, 'q') ?>
                </div>

                <div class="c5-campo">
                    <label for="categoria">Categoría</label>
                    <select id="categoria" name="categoria"<?= atributos_error($errores, 'categoria') ?>>
                        <option value="">Todas</option>
<?php foreach ($categorias as $clave => $categoria): ?>
                        <option value="<?= e($clave) ?>"<?= seleccionado($datos, 'categoria', $clave) ?>><?= e($categoria['nombre']) ?></option>
<?php endforeach; ?>
                    </select>
                    <?= error_campo($errores, 'categoria') ?>
                </div>
            </div>

            <div class="c5-fila">
                <div class="c5-campo">
                    <label for="precio_max">Precio máximo ($)</label>
                    <input type="text" inputmode="decimal" id="precio_max" name="precio_max" maxlength="10" placeholder="Sin límite" value="<?= valor($datos, 'precio_max') ?>"<?= atributos_error($errores, 'precio_max') ?>>
                    <?= error_campo($errores, 'precio_max') ?>
                </div>

                <div class="c5-campo">
                    <label for="orden">Ordenar por</label>
                    <select id="orden" name="orden"<?= atributos_error($errores, 'orden') ?>>
<?php foreach ($ordenes as $clave => $texto): ?>
                        <option value="<?= e($clave) ?>"<?= seleccionado($datos, 'orden', $clave) ?>><?= e($texto) ?></option>
<?php endforeach; ?>
                    </select>
                    <?= error_campo($errores, 'orden') ?>
                </div>
            </div>

            <div class="c5-acciones">
                <button type="submit" class="c5-boton">Buscar</button>
                <a href="buscar.php" class="c5-enlace">Limpiar filtros</a>
            </div>
        </form>

<?php if ($resultados !== null): ?>
        <section class="c5-lista" aria-live="polite">
            <h2>
<?php if (count($resultados) > 0): ?>
                <?= count($resultados) ?> resultado<?= count($resultados) === 1 ? '' : 's' ?>
<?php else: ?>
                Sin resultados
<?php endif; ?>
<?php if ($datos['q'] !== ''): ?>
                para «<?= e($datos['q']) ?>»
<?php endif; ?>
            </h2>

<?php if (count($resultados) === 0): ?>
            <p class="c5-nota">No encontramos productos con esos filtros. Probá con otro texto o quitá algún filtro.</p>
<?php else: ?>
            <ul class="c5-productos">
<?php foreach ($resultados as $producto): ?>
                <li>
                    <span>
                        <strong><?= e($producto['nombre']) ?></strong>
                        <small><?= e($producto['categoria_nombre']) ?></small>
                    </span>
                    <span class="c5-precio"><?= e(formato_precio($producto['precio'])) ?></span>
                </li>
<?php endforeach; ?>
            </ul>
<?php endif; ?>
        </section>
<?php endif; ?>
    </main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
