<?php
// Se incluye justo después de <body>, con $conexion y funciones.php cargados.

$clienteSesion = $_SESSION["cliente"] ?? null;
$totalCarrito = 0;
$tieneMembresia = false;

if ($clienteSesion) {
    $tieneMembresia = (bool)sincronizarMembresia($conexion, $clienteSesion["id_cliente"]);

    $consultaCarrito = $conexion->prepare("SELECT COALESCE(SUM(cantidad),0) FROM carrito WHERE id_cliente = ?");
    $consultaCarrito->execute([$clienteSesion["id_cliente"]]);
    $totalCarrito = (int)$consultaCarrito->fetchColumn();
}
$categoriasMenu = $conexion->query("SELECT id_categoria_negocio, nombre FROM categorias_negocio ORDER BY id_categoria_negocio")->fetchAll();
$paginaActual = basename($_SERVER["SCRIPT_NAME"] ?? "");
$marcar = fn(...$paginas) => in_array($paginaActual, $paginas, true) ? "activo" : "";
?>
<?php mostrarAviso(); ?>
<header class="header">
    <div class="contenedor header-contenido">
        <a href="<?php echo BASE_URL; ?>/index.php" class="logo">
            <img class="logo-icon" src="<?php echo BASE_URL; ?>/img/logo.svg" alt=""><span>Conecta<b>Almoloya</b></span>
        </a>

        <form class="buscador" action="<?php echo BASE_URL; ?>/index.php" method="GET" role="search">
            <input type="search" name="q" value="<?php echo escapar(is_string($_GET["q"] ?? null) ? $_GET["q"] : ""); ?>"
                   placeholder="Buscar productos, negocios y más…" aria-label="Buscar">
            <button type="submit" aria-label="Buscar">Buscar</button>
        </form>

        <a href="<?php echo BASE_URL; ?>/carrito/ver.php" class="icono-carrito" aria-label="Carrito">🛒 <span class="texto">Carrito</span>
            <span class="badge-carrito" data-contador-carrito style="<?php echo $totalCarrito > 0 ? "" : "display:none;"; ?>"><?php echo $totalCarrito; ?></span>
        </a>
        <button class="menu-movil" id="menuMovil" aria-label="Abrir menú" aria-controls="menu" aria-expanded="false">☰</button>
    </div>

    <div class="contenedor barra-nav">
        <nav class="nav" id="menu">
            <a href="<?php echo BASE_URL; ?>/index.php" class="<?php echo $marcar("index.php"); ?>">Inicio</a>
            <a href="<?php echo BASE_URL; ?>/directorio.php" class="<?php echo $marcar("directorio.php"); ?>">Directorio</a>
            <a href="<?php echo BASE_URL; ?>/index.php#promociones">Promociones</a>
            <a href="<?php echo BASE_URL; ?>/favoritos.php" class="<?php echo $marcar("favoritos.php"); ?>">♡ Favoritos</a>
            <span class="nav-espacio"></span>
            <?php if ($clienteSesion): ?>
                <a href="<?php echo BASE_URL; ?>/cliente/mis_pedidos.php" class="<?php echo $marcar("mis_pedidos.php"); ?>">Mis pedidos</a>
                <a href="<?php echo BASE_URL; ?>/cliente/membresia.php">Membresía<?php if ($tieneMembresia): ?> <span class="insignia-membresia">★ Socio</span><?php endif; ?></a>
                <a href="<?php echo BASE_URL; ?>/cliente/perfil.php">👤 <?php echo escapar($clienteSesion["nombre"]); ?></a>
                <a href="<?php echo BASE_URL; ?>/cliente/logout.php">Salir</a>
            <?php else: ?>
                <a href="<?php echo BASE_URL; ?>/cliente/registro.php">Crea tu cuenta</a>
                <a href="<?php echo BASE_URL; ?>/cliente/login.php">Ingresa</a>
            <?php endif; ?>
            <a href="<?php echo BASE_URL; ?>/comerciante/registro.php" class="btn-vender">Vender</a>
        </nav>
    </div>
</header>

<nav class="barra-inferior" aria-label="Accesos principales">
    <a href="<?php echo BASE_URL; ?>/index.php" class="<?php echo $marcar("index.php"); ?>"><span class="ico"><?php echo icono("inicio"); ?></span>Inicio</a>
    <a href="<?php echo BASE_URL; ?>/directorio.php" class="<?php echo $marcar("directorio.php", "negocio.php"); ?>"><span class="ico"><?php echo icono("tienda"); ?></span>Negocios</a>
    <a href="<?php echo BASE_URL; ?>/carrito/ver.php" class="<?php echo $marcar("ver.php", "confirmar.php"); ?>"><span class="ico"><?php echo icono("carrito"); ?><span class="badge-carrito" data-contador-carrito style="<?php echo $totalCarrito > 0 ? "" : "display:none;"; ?>"><?php echo $totalCarrito; ?></span></span>Carrito</a>
    <a href="<?php echo BASE_URL; ?>/cliente/mis_pedidos.php" class="<?php echo $marcar("mis_pedidos.php", "ticket.php"); ?>"><span class="ico"><?php echo icono("pedidos"); ?></span>Pedidos</a>
    <a href="<?php echo BASE_URL; ?>/cliente/<?php echo $clienteSesion ? "perfil.php" : "login.php"; ?>" class="<?php echo $marcar("perfil.php", "membresia.php"); ?>"><span class="ico"><?php echo icono("usuario"); ?></span><?php echo $clienteSesion ? "Mi cuenta" : "Ingresar"; ?></a>
</nav>
