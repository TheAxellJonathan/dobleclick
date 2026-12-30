<?php
$u = usuario_actual();
$rol = $u['rol'] ?? null;
$tema = (($_COOKIE['tema'] ?? '') === 'oscuro') ? 'dark' : 'light';   // cookie solo de preferencia visual
$titulo = $titulo ?? 'DobleClick.exe';
$activo = basename($_SERVER['SCRIPT_NAME'] ?? '');
$claseAutenticacion = !empty($paginaAutenticacion) ? ' auth-screen' : '';
function nav_item(string $ruta, string $texto, string $activo): string {
    $a = basename($ruta) === $activo ? ' active" aria-current="page' : '';
    return '<li class="nav-item"><a class="nav-link' . $a . '" href="' . e(url($ruta)) . '">' . e($texto) . '</a></li>';
}
?>
<!doctype html>
<html lang="es" data-bs-theme="<?= e($tema) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?> | DobleClick.exe</title>
  <meta name="description" content="DobleClick.exe: plataforma para contratar servicios de programación, diseño y soporte técnico con pago por etapas.">
  <link rel="icon" href="<?= e(url('assets/img/logodbc.png')) ?>?v=20261208" type="image/png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(url('assets/css/estilo.css')) ?>?v=20261228-1" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100<?= $claseAutenticacion ?>">
<a class="visually-hidden-focusable" href="#contenido">Saltar al contenido</a>
<header>
  <nav class="navbar navbar-expand-lg navbar-dc" aria-label="Navegación principal">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center gap-2" href="<?= e(url('index.php')) ?>">
        <img src="<?= e(url('assets/img/logodbc.png')) ?>?v=20261208" width="42" height="42" alt="">
        <span>DobleClick<span class="ext">.exe</span></span>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#menu" aria-controls="menu" aria-label="Abrir menú">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="offcanvas offcanvas-lg offcanvas-end navbar-menu" tabindex="-1" id="menu" aria-labelledby="menuTitulo">
        <div class="offcanvas-header">
          <span class="offcanvas-title" id="menuTitulo">Menú principal</span>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Cerrar menú"></button>
        </div>
        <div class="offcanvas-body">
          <div class="navbar-menu-content d-lg-flex align-items-lg-center w-100">
            <ul class="navbar-nav me-lg-auto mb-2 mb-lg-0">
              <?= nav_item('index.php', 'Inicio', $activo) ?>
              <?= nav_item('catalogo.php', 'Catálogo', $activo) ?>
              <?= nav_item('quiero-contratar.php', 'Quiero contratar', $activo) ?>
              <li class="nav-item"><a class="nav-link<?= $activo === 'sobre-nosotros.php' ? ' active' : '' ?>" href="<?= e(url('sobre-nosotros.php')) ?>"<?= $activo === 'sobre-nosotros.php' ? ' aria-current="page"' : '' ?>>Sobre nosotros</a></li>
              <?php if ($rol === 'cliente' || $rol === 'profesional'):
                $rutasEspacio = $rol === 'cliente'
                  ? ['cliente/panel.php', 'cliente/solicitudes.php', 'cliente/contratos.php', 'documentos.php']
                  : ['profesional/panel.php', 'profesional/servicios.php', 'profesional/solicitudes.php', 'profesional/contratos.php', 'profesional/perfil.php', 'documentos.php'];
                $activoEspacio = in_array($activo, array_map('basename', $rutasEspacio), true);
              ?>
                <li class="nav-item dropdown">
                  <a class="nav-link dropdown-toggle<?= $activoEspacio ? ' active' : '' ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <?= $rol === 'cliente' ? 'Mi actividad' : 'Mi espacio' ?>
                  </a>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <?php if ($rol === 'cliente'): ?>
                      <li><a class="dropdown-item" href="<?= e(url('cliente/panel.php')) ?>">Mi panel</a></li>
                      <li><a class="dropdown-item" href="<?= e(url('cliente/solicitudes.php')) ?>">Mis solicitudes</a></li>
                      <li><a class="dropdown-item" href="<?= e(url('cliente/contratos.php')) ?>">Mis contratos</a></li>
                      <li><a class="dropdown-item" href="<?= e(url('documentos.php')) ?>">Mis documentos PDF</a></li>
                    <?php else: ?>
                      <li><a class="dropdown-item" href="<?= e(url('profesional/panel.php')) ?>">Mi panel</a></li>
                      <li><a class="dropdown-item" href="<?= e(url('profesional/servicios.php')) ?>">Mis servicios</a></li>
                      <li><a class="dropdown-item" href="<?= e(url('profesional/solicitudes.php')) ?>">Solicitudes</a></li>
                      <li><a class="dropdown-item" href="<?= e(url('profesional/contratos.php')) ?>">Mis proyectos</a></li>
                      <li><a class="dropdown-item" href="<?= e(url('documentos.php')) ?>">Mis documentos PDF</a></li>
                      <li><a class="dropdown-item" href="<?= e(url('profesional/perfil.php')) ?>">Mi perfil profesional</a></li>
                    <?php endif; ?>
                  </ul>
                </li>
              <?php elseif ($rol === 'administrador'): ?>
                <li class="nav-item dropdown">
                  <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Administración</a>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="<?= e(url('admin/panel.php')) ?>">Panel</a></li>
                    <li><a class="dropdown-item" href="<?= e(url('admin/usuarios.php')) ?>">Usuarios</a></li>
                    <li><a class="dropdown-item" href="<?= e(url('admin/categorias.php')) ?>">Categorías</a></li>
                    <li><a class="dropdown-item" href="<?= e(url('admin/habilidades.php')) ?>">Habilidades</a></li>
                    <li><a class="dropdown-item" href="<?= e(url('admin/servicios.php')) ?>">Servicios</a></li>
                    <li><a class="dropdown-item" href="<?= e(url('admin/contratos.php')) ?>">Contratos y pagos</a></li>
                    <li><a class="dropdown-item" href="<?= e(url('admin/inconformidades.php')) ?>">Inconformidades</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?= e(url('admin/reportes.php')) ?>">Reportes</a></li>
                    <li><a class="dropdown-item" href="<?= e(url('admin/bitacora.php')) ?>">Bitácora</a></li>
                    <li><a class="dropdown-item" href="<?= e(url('admin/xml.php')) ?>">Importar / exportar XML</a></li>
                    <li><a class="dropdown-item" href="<?= e(url('admin/respaldo.php')) ?>">Respaldo SQL</a></li>
                  </ul>
                </li>
              <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-2 navbar-actions">
              <div class="d-flex align-items-center gap-2 navbar-icon-actions">
                <form method="post" action="<?= e(url('preferencias.php')) ?>" class="m-0">
                  <?= csrf_campo() ?>
                  <input type="hidden" name="tema" value="<?= $tema === 'dark' ? 'claro' : 'oscuro' ?>">
                  <input type="hidden" name="volver" value="<?= e($_SERVER['REQUEST_URI'] ?? '/') ?>">
                  <button class="btn btn-sm btn-outline-light btn-tema" type="submit" title="Cambiar tema" aria-label="Cambiar tema claro u oscuro">
                    <?php if ($tema === 'dark'): ?>
                      <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path></svg>
                    <?php else: ?>
                      <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z"></path></svg>
                    <?php endif; ?>
                  </button>
                </form>
                <?php if ($u):
                  $idUsuarioAvisos = (int)$u['id_usuario'];
                  $avisosPendientes = notificaciones_no_leidas(db(), $idUsuarioAvisos);
                  $avisosPreview = notificaciones_recientes(db(), $idUsuarioAvisos, 5);
                ?>
                  <div class="dropdown navbar-notifications">
                    <button class="btn btn-sm btn-outline-light btn-tema notification-toggle<?= $activo === 'notificaciones.php' ? ' active' : '' ?>" type="button" id="notificacionesMenu" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notificaciones<?= $avisosPendientes ? ', ' . $avisosPendientes . ' sin leer' : '' ?>" title="Notificaciones">
                      <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path><path d="M10 21h4"></path></svg>
                      <?php if ($avisosPendientes): ?><span class="notification-count" aria-hidden="true"><?= $avisosPendientes > 99 ? '99+' : (int)$avisosPendientes ?></span><?php endif; ?>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end notification-dropdown-menu" aria-labelledby="notificacionesMenu">
                      <div class="notification-dropdown-heading">
                        <strong>Notificaciones</strong>
                        <span class="small text-body-secondary"><?= $avisosPendientes ? (int)$avisosPendientes . ' sin leer' : 'Vista previa' ?></span>
                      </div>
                      <?php if (!$avisosPreview): ?>
                        <p class="notification-empty mb-0">Todavía no tienes notificaciones.</p>
                      <?php else: ?>
                        <div class="notification-preview-list">
                          <?php foreach ($avisosPreview as $aviso): ?>
                            <form method="post" action="<?= e(url('notificaciones.php')) ?>" class="notification-preview-form">
                              <?= csrf_campo() ?>
                              <input type="hidden" name="accion" value="abrir">
                              <input type="hidden" name="id_notificacion" value="<?= (int)$aviso['id_notificacion'] ?>">
                              <button type="submit" class="dropdown-item notification-preview-item<?= $aviso['leida_en'] === null ? ' is-unread' : '' ?>">
                                <span class="notification-preview-top">
                                  <span class="notification-preview-title"><?= e($aviso['titulo']) ?></span>
                                  <time class="notification-preview-date" datetime="<?= e(date('c', strtotime($aviso['fecha']))) ?>"><?= e(fecha_hora($aviso['fecha'])) ?></time>
                                </span>
                                <span class="notification-preview-message"><?= e($aviso['mensaje']) ?></span>
                              </button>
                            </form>
                          <?php endforeach; ?>
                        </div>
                      <?php endif; ?>
                      <a class="notification-view-all" href="<?= e(url('notificaciones.php')) ?>">Ver más notificaciones</a>
                    </div>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
        <div class="dropdown navbar-account">
          <button class="navbar-account-toggle" type="button" id="cuentaMenu" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= $u ? e('Abrir menú de ' . $u['nombre']) : 'Abrir menú de cuenta' ?>">
            <?php if ($u): ?>
              <?= avatar_html($u, 'xs', 'avatar-nav') ?>
            <?php else: ?>
              <svg aria-hidden="true" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.5"></circle><path d="M5 20a7 7 0 0 1 14 0"></path></svg>
            <?php endif; ?>
            <span class="navbar-account-caret" aria-hidden="true">⌄</span>
          </button>
          <div class="dropdown-menu dropdown-menu-end account-menu-dropdown" aria-labelledby="cuentaMenu">
            <?php if ($u): ?>
              <div class="account-menu-heading">
                <span class="account-menu-greeting">Hola, <?= e($u['nombre']) ?></span>
                <small><?= e(ucfirst($rol)) ?></small>
              </div>
              <a class="dropdown-item" href="<?= e(url($rol === 'profesional' ? 'profesional/perfil.php' : 'cuenta.php')) ?>">Mi perfil</a>
              <a class="dropdown-item" href="<?= e(url('preguntas-frecuentes.php')) ?>">Preguntas frecuentes</a>
              <a class="dropdown-item" href="<?= e(url('contacto.php')) ?>">Contáctanos</a>
              <form method="post" action="<?= e(url('preferencias.php')) ?>" class="account-theme-form">
                <?= csrf_campo() ?>
                <input type="hidden" name="tema" value="<?= $tema === 'dark' ? 'claro' : 'oscuro' ?>">
                <input type="hidden" name="volver" value="<?= e($_SERVER['REQUEST_URI'] ?? '/') ?>">
                <button class="dropdown-item" type="submit"><?= $tema === 'dark' ? 'Ajustes: cambiar a modo claro' : 'Ajustes: cambiar a modo oscuro' ?></button>
              </form>
              <hr class="dropdown-divider">
              <form method="post" action="<?= e(url('logout.php')) ?>" class="account-logout-form">
                <?= csrf_campo() ?>
                <button class="btn btn-sm btn-outline-danger w-100" type="submit">Cerrar sesión</button>
              </form>
            <?php else: ?>
              <div class="account-menu-heading">
                <span class="account-menu-greeting">Tu próximo proyecto</span>
                <small>Entra para guardar tus opciones.</small>
              </div>
              <a class="dropdown-item" href="<?= e(url('login.php')) ?>">Iniciar sesión</a>
              <a class="dropdown-item" href="<?= e(url('registro.php')) ?>">Crear una cuenta</a>
              <a class="dropdown-item" href="<?= e(url('preguntas-frecuentes.php')) ?>">Preguntas frecuentes</a>
              <a class="dropdown-item" href="<?= e(url('contacto.php')) ?>">Contáctanos</a>
            <?php endif; ?>
          </div>
        </div>
    </div>
  </nav>
</header>
<main id="contenido" class="flex-grow-1">
<?php if (!empty($_SESSION['sesion_expirada'])) { unset($_SESSION['sesion_expirada']); flash('warning', 'Tu sesión expiró por inactividad. Inicia sesión de nuevo.'); } ?>
<?php $__f = flash_mostrar(); if ($__f): ?><div class="container pt-3"><?= $__f ?></div><?php endif; ?>
