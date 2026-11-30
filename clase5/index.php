<?php
/**
 * clase5/index.php — Portada de la Clase 5: acceso a los dos formularios.
 */
require_once __DIR__ . '/includes/formularios.php';

$ruta_base     = '../';
$titulo_pagina = 'Clase 5 · Formularios';
$hojas_estilo  = ['css/style.css', 'clase5/css/clase5.css'];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>
    <main class="c5">
        <header class="c5-titulo">
            <h1>Clase 5 · Procesamiento de formularios y seguridad web</h1>
            <p>Dos formularios que capturan datos con <code>$_POST</code> y <code>$_GET</code>, los sanitizan, los validan en el servidor y los escapan antes de mostrarlos para evitar XSS.</p>
        </header>

        <div class="c5-tarjetas">
            <a class="c5-tarjeta" href="opiniones.php">
                <span class="c5-etiqueta c5-post">POST</span>
                <h2>Opiniones de clientes</h2>
                <p>Alta de información: nombre, correo, tema, puntaje y comentario. Muestra errores por campo y conserva lo escrito.</p>
            </a>
            <a class="c5-tarjeta" href="buscar.php">
                <span class="c5-etiqueta c5-get">GET</span>
                <h2>Buscador de productos</h2>
                <p>Consulta rápida con filtros por texto, categoría y precio máximo. Los parámetros quedan en la URL.</p>
            </a>
        </div>

        <section class="c5-lista">
            <h2>Cómo se protege cada campo</h2>
            <ol class="c5-pasos">
                <li><strong>Existencia:</strong> <code>filter_input()</code> + <code>isset()</code>/<code>empty()</code>, sin accesos directos a <code>$_POST['x']</code>.</li>
                <li><strong>Sanitización:</strong> <code>trim()</code>, eliminación de caracteres de control y <code>FILTER_SANITIZE_EMAIL</code>.</li>
                <li><strong>Validación:</strong> <code>FILTER_VALIDATE_EMAIL</code>, <code>FILTER_VALIDATE_INT</code> con rango y listas blancas para los selectores.</li>
                <li><strong>Salida:</strong> <code>htmlspecialchars(…, ENT_QUOTES, 'UTF-8')</code> en cada <code>echo</code>.</li>
            </ol>
        </section>
    </main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
