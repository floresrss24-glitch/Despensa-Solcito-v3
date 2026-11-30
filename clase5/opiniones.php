<?php
/**
 * clase5/opiniones.php  —  Formulario con envío por POST
 * Captura, sanitiza, valida y guarda la opinión de un cliente.
 */
require_once __DIR__ . '/includes/formularios.php';

$ruta_base = '../';
$temas   = temas_opinion();
$errores = [];                                   // errores por campo
$datos   = ['nombre' => '', 'correo' => '', 'tema' => '', 'puntaje' => '', 'comentario' => ''];

// Resumen de la última opinión enviada (se guarda en sesión por el patrón Post/Redirect/Get)
$resumen = $_SESSION['clase5_resumen'] ?? null;
unset($_SESSION['clase5_resumen']);

// 1) Solo se procesa si la página fue pedida por POST (no por navegación directa)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {

    // 2) Captura + sanitización de cada campo (nada se usa "crudo")
    $datos['nombre']     = limpiar_texto(capturar(INPUT_POST, 'nombre'));
    $datos['correo']     = limpiar_correo(capturar(INPUT_POST, 'correo'));
    $datos['tema']       = limpiar_texto(capturar(INPUT_POST, 'tema'));
    $datos['puntaje']    = limpiar_texto(capturar(INPUT_POST, 'puntaje'));
    $datos['comentario'] = limpiar_texto(capturar(INPUT_POST, 'comentario'), true);

    // 3) Validación en el servidor
    if (!csrf_valido()) {
        $errores['general'] = 'La sesión expiró. Volvé a enviar el formulario.';
    }

    if (empty($datos['nombre'])) {
        $errores['nombre'] = 'El nombre es obligatorio.';
    } elseif (largo_texto($datos['nombre']) < 2 || largo_texto($datos['nombre']) > 80) {
        $errores['nombre'] = 'El nombre debe tener entre 2 y 80 caracteres.';
    }

    if (empty($datos['correo'])) {
        $errores['correo'] = 'El correo electrónico es obligatorio.';
    } elseif (!validar_correo($datos['correo'])) {
        $errores['correo'] = 'Ingresá un correo válido, por ejemplo nombre@dominio.com.';
    }

    if (empty($datos['tema'])) {
        $errores['tema'] = 'Elegí sobre qué querés opinar.';
    } elseif (!isset($temas[$datos['tema']])) {
        $errores['tema'] = 'El tema elegido no es válido.';
    }

    $puntaje = validar_entero($datos['puntaje'], 1, 5);
    if (empty($datos['puntaje'])) {
        $errores['puntaje'] = 'Elegí un puntaje del 1 al 5.';
    } elseif ($puntaje === null) {
        $errores['puntaje'] = 'El puntaje debe ser un número entero entre 1 y 5.';
    }

    if (empty($datos['comentario'])) {
        $errores['comentario'] = 'El comentario es obligatorio.';
    } elseif (largo_texto($datos['comentario']) < 10 || largo_texto($datos['comentario']) > 500) {
        $errores['comentario'] = 'El comentario debe tener entre 10 y 500 caracteres.';
    }

    // 4) Sin errores: se guarda y se redirige (evita reenviar el formulario al recargar)
    if (count($errores) === 0) {
        $opinion = [
            'nombre'     => $datos['nombre'],
            'correo'     => $datos['correo'],
            'tema'       => $datos['tema'],
            'puntaje'    => $puntaje,
            'comentario' => $datos['comentario'],
        ];

        if (guardar_opinion($opinion)) {
            $_SESSION['clase5_resumen'] = $opinion;
            redirigir('opiniones.php');
        }

        $errores['general'] = 'No pudimos guardar tu opinión. Intentá de nuevo más tarde.';
    }
}

$titulo_pagina = 'Opiniones (POST)';
$hojas_estilo  = ['css/style.css', 'clase5/css/clase5.css'];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>
    <main class="c5">
        <p class="c5-ruta"><a href="index.php">Clase 5</a> › Formulario POST</p>

        <header class="c5-titulo">
            <span class="c5-etiqueta c5-post">POST</span>
            <h1>Dejanos tu opinión</h1>
            <p>Contanos cómo fue tu experiencia en <?= e(APP_NAME) ?>. Los datos viajan en el cuerpo de la petición y se validan en el servidor.</p>
        </header>

<?php if ($resumen !== null): ?>
        <section class="c5-alerta c5-exito" role="status">
            <h2>¡Gracias, <?= e($resumen['nombre']) ?>! Recibimos tu opinión.</h2>
            <p>Esto es lo que procesó el servidor (ya sanitizado y escapado):</p>
            <dl class="c5-resumen">
                <dt>Correo</dt><dd><?= e($resumen['correo']) ?></dd>
                <dt>Tema</dt><dd><?= e($temas[$resumen['tema']] ?? $resumen['tema']) ?></dd>
                <dt>Puntaje</dt><dd><?= e($resumen['puntaje']) ?> / 5</dd>
                <dt>Comentario</dt><dd><?= nl2br(e($resumen['comentario'])) ?></dd>
            </dl>
        </section>
<?php endif; ?>

<?php if ($errores): ?>
        <section class="c5-alerta c5-fallo" role="alert">
            <h2>No pudimos enviar el formulario</h2>
            <p>Revisá los siguientes puntos (tus datos se conservaron):</p>
            <ul>
<?php foreach ($errores as $mensaje): ?>
                <li><?= e($mensaje) ?></li>
<?php endforeach; ?>
            </ul>
        </section>
<?php endif; ?>

        <form class="c5-form" method="post" action="opiniones.php" novalidate>
            <?= csrf_campo() ?>

            <div class="c5-campo">
                <label for="nombre">Nombre completo</label>
                <input type="text" id="nombre" name="nombre" maxlength="80" autocomplete="name" value="<?= valor($datos, 'nombre') ?>"<?= atributos_error($errores, 'nombre') ?>>
                <?= error_campo($errores, 'nombre') ?>
            </div>

            <div class="c5-campo">
                <label for="correo">Correo electrónico</label>
                <input type="text" inputmode="email" id="correo" name="correo" maxlength="120" autocomplete="email" placeholder="nombre@dominio.com" value="<?= valor($datos, 'correo') ?>"<?= atributos_error($errores, 'correo') ?>>
                <?= error_campo($errores, 'correo') ?>
            </div>

            <div class="c5-fila">
                <div class="c5-campo">
                    <label for="tema">¿Sobre qué querés opinar?</label>
                    <select id="tema" name="tema"<?= atributos_error($errores, 'tema') ?>>
                        <option value="">— Elegí una opción —</option>
<?php foreach ($temas as $clave => $texto): ?>
                        <option value="<?= e($clave) ?>"<?= seleccionado($datos, 'tema', $clave) ?>><?= e($texto) ?></option>
<?php endforeach; ?>
                    </select>
                    <?= error_campo($errores, 'tema') ?>
                </div>

                <div class="c5-campo">
                    <label for="puntaje">Puntaje (1 a 5)</label>
                    <select id="puntaje" name="puntaje"<?= atributos_error($errores, 'puntaje') ?>>
                        <option value="">— Elegí —</option>
<?php for ($i = 5; $i >= 1; $i--): ?>
                        <option value="<?= $i ?>"<?= seleccionado($datos, 'puntaje', (string) $i) ?>><?= $i ?> <?= str_repeat('★', $i) ?></option>
<?php endfor; ?>
                    </select>
                    <?= error_campo($errores, 'puntaje') ?>
                </div>
            </div>

            <div class="c5-campo">
                <label for="comentario">Comentario</label>
                <textarea id="comentario" name="comentario" rows="5" maxlength="500"<?= atributos_error($errores, 'comentario') ?>><?= valor($datos, 'comentario') ?></textarea>
                <?= error_campo($errores, 'comentario') ?>
            </div>

            <button type="submit" class="c5-boton">Enviar opinión</button>
        </form>

<?php $ultimas = ultimas_opiniones(5); ?>
<?php if ($ultimas): ?>
        <section class="c5-lista">
            <h2>Últimas opiniones recibidas</h2>
            <p class="c5-nota">Todo lo que ingresó el usuario se imprime con <code>htmlspecialchars()</code>: si alguien escribe código HTML o JavaScript, se muestra como texto y no se ejecuta.</p>
<?php foreach ($ultimas as $o): ?>
            <article class="c5-opinion">
                <header>
                    <strong><?= e($o['nombre'] ?? '') ?></strong>
                    <span class="c5-estrellas" aria-label="Puntaje <?= e($o['puntaje'] ?? 0) ?> de 5"><?= str_repeat('★', (int) ($o['puntaje'] ?? 0)) ?></span>
                </header>
                <p class="c5-meta"><?= e($temas[$o['tema'] ?? ''] ?? ($o['tema'] ?? '')) ?> · <?= e($o['fecha'] ?? '') ?></p>
                <p><?= nl2br(e($o['comentario'] ?? '')) ?></p>
            </article>
<?php endforeach; ?>
        </section>
<?php endif; ?>
    </main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
