<?php
require __DIR__ . '/../includes/init.php';
$u = requerir_rol('profesional');
$pdo = db();
$titulo = 'Panel del profesional';

$st = $pdo->prepare('SELECT p.id_perfil, p.titular, p.verificado, COALESCE(u.avatar_archivo, p.avatar_archivo) AS avatar_archivo, u.nombre, u.apellidos
    FROM perfiles_profesionales p JOIN usuarios u ON u.id_usuario = p.id_usuario WHERE u.id_usuario = ?');
$st->execute([$u['id_usuario']]);
$profesional = $st->fetch() ?: ['id_perfil' => 0, 'titular' => '', 'verificado' => 0, 'avatar_archivo' => null, 'nombre' => $u['nombre'], 'apellidos' => ''];
$idPerfil = (int)$profesional['id_perfil'];

$q = $pdo->prepare("SELECT
  (SELECT COUNT(*) FROM servicios WHERE id_perfil = :p1 AND activo = 1) AS servicios,
  (SELECT COUNT(*) FROM solicitudes_cotizacion s JOIN servicios sv ON sv.id_servicio = s.id_servicio
     WHERE sv.id_perfil = :p2 AND s.estado IN ('abierta','cotizada')
       AND NOT EXISTS (SELECT 1 FROM cotizaciones q WHERE q.id_solicitud = s.id_solicitud AND q.id_perfil = :p3)) AS pendientes,
  (SELECT COUNT(*) FROM v_contratos WHERE id_perfil = :p4 AND estado IN ('activo','en_disputa')) AS activos,
  (SELECT COUNT(*) FROM v_contratos WHERE id_perfil = :p5 AND estado = 'completado') AS completados,
  (SELECT COALESCE(SUM(p.monto - p.comision),0) FROM pagos p JOIN v_contratos v ON v.id_contrato = p.id_contrato WHERE v.id_perfil = :p6 AND p.tipo = 'liberacion') AS ganado,
  (SELECT AVG(puntuacion) FROM calificaciones WHERE id_destinatario = :u1) AS prom,
  (SELECT COUNT(*) FROM calificaciones WHERE id_destinatario = :u2) AS n_cal");
$q->execute([
    ':p1' => $idPerfil, ':p2' => $idPerfil, ':p3' => $idPerfil, ':p4' => $idPerfil,
    ':p5' => $idPerfil, ':p6' => $idPerfil, ':u1' => $u['id_usuario'], ':u2' => $u['id_usuario'],
]);
$k = $q->fetch();

$q = $pdo->prepare("SELECT v.*,
    (SELECT COUNT(*) FROM contrato_etapas e WHERE e.id_contrato = v.id_contrato AND e.estado IN ('pendiente','rechazada')) AS por_entregar,
    (SELECT COUNT(*) FROM contrato_etapas e WHERE e.id_contrato = v.id_contrato) AS total_etapas,
    (SELECT COUNT(*) FROM contrato_etapas e WHERE e.id_contrato = v.id_contrato AND e.estado = 'aprobada') AS etapas_aprobadas
    FROM v_contratos v WHERE v.id_perfil = ? AND v.estado IN ('activo','en_disputa')
    ORDER BY v.fecha_inicio DESC LIMIT 4");
$q->execute([$idPerfil]);
$activos = $q->fetchAll();

$q = $pdo->prepare("SELECT s.id_solicitud, s.descripcion, s.presupuesto_estimado, s.fecha_solicitud, sv.titulo AS servicio,
    u.nombre AS cliente_nombre, u.apellidos AS cliente_apellidos
    FROM solicitudes_cotizacion s
    JOIN servicios sv ON sv.id_servicio = s.id_servicio
    JOIN usuarios u ON u.id_usuario = s.id_cliente
    WHERE sv.id_perfil = ? AND s.estado IN ('abierta','cotizada')
      AND NOT EXISTS (SELECT 1 FROM cotizaciones q WHERE q.id_solicitud = s.id_solicitud AND q.id_perfil = ?)
    ORDER BY s.fecha_solicitud DESC LIMIT 3");
$q->execute([$idPerfil, $idPerfil]);
$solicitudes = $q->fetchAll();

$q = $pdo->prepare("SELECT v.* FROM v_contratos v
    WHERE v.id_perfil = ? AND v.estado = 'completado'
    ORDER BY v.fecha_fin DESC, v.fecha_inicio DESC LIMIT 3");
$q->execute([$idPerfil]);
$completados = $q->fetchAll();

$q = $pdo->prepare('SELECT s.id_servicio, s.titulo, s.precio_base, s.activo, c.nombre AS categoria
    FROM servicios s JOIN categorias c ON c.id_categoria = s.id_categoria
    WHERE s.id_perfil = ? ORDER BY s.fecha_publicacion DESC LIMIT 4');
$q->execute([$idPerfil]);
$servicios = $q->fetchAll();

$q = $pdo->prepare('SELECT k.puntuacion, k.comentario, k.fecha, a.nombre, a.apellidos, a.avatar_archivo, v.servicio
    FROM calificaciones k
    JOIN usuarios a ON a.id_usuario = k.id_autor
    JOIN v_contratos v ON v.id_contrato = k.id_contrato
    WHERE k.id_destinatario = ? ORDER BY k.fecha DESC, k.id_calificacion DESC LIMIT 3');
$q->execute([$u['id_usuario']]);
$resenas = $q->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4 professional-dashboard">
  <header class="pro-dashboard-welcome">
    <div>
      <span class="pro-dashboard-eyebrow">Tu espacio profesional</span>
      <h1>Hola, <?= e($u['nombre']) ?></h1>
      <p>Administra tus proyectos, solicitudes y servicios desde aquí.</p>
    </div>
    <div class="pro-dashboard-actions">
      <a class="btn btn-outline-primary" href="<?= e(url('profesional/contratos.php')) ?>">Ver mis proyectos</a>
      <a class="btn btn-accent" href="<?= e(url('profesional/servicios.php')) ?>"><span aria-hidden="true">＋</span> Ofrecer un servicio</a>
    </div>
  </header>

  <div class="pro-dashboard-grid">
    <aside class="pro-dashboard-sidebar">
      <section class="pro-dashboard-card pro-identity-card" aria-labelledby="pro-identidad">
        <div class="pro-identity-avatar"><?= avatar_html($profesional, 'xl', 'pro-dashboard-avatar') ?></div>
        <span class="pro-dashboard-eyebrow">Tu perfil</span>
        <h2 id="pro-identidad"><?= e($profesional['nombre'] . ' ' . $profesional['apellidos']) ?></h2>
        <?php if ($profesional['titular']): ?><p class="pro-identity-title"><?= e($profesional['titular']) ?></p><?php endif; ?>
        <?php if ($profesional['verificado']): ?><span class="pro-verified-badge"><span aria-hidden="true">✓</span> Perfil verificado</span><?php endif; ?>
        <a class="pro-dashboard-text-link" href="<?= e(url('perfil.php?id=' . $idPerfil)) ?>">Ver perfil público <span aria-hidden="true">↗</span></a>
      </section>

      <section class="pro-dashboard-card pro-reputation-card" aria-labelledby="pro-reputacion">
        <div class="pro-dashboard-section-heading">
          <div><span class="pro-dashboard-eyebrow">Tu reputación</span><h2 id="pro-reputacion">Calificación y reseñas</h2></div>
          <span class="pro-readonly-label">Solo lectura</span>
        </div>
        <?php if ((int)$k['n_cal'] > 0): ?>
          <div class="pro-rating-summary">
            <strong><?= e(number_format((float)$k['prom'], 1)) ?></strong>
            <div><?= estrellas($k['prom']) ?><span><?= (int)$k['n_cal'] ?> <?= (int)$k['n_cal'] === 1 ? 'reseña' : 'reseñas' ?></span></div>
          </div>
          <div class="pro-review-list">
            <?php foreach ($resenas as $resena): ?>
              <article class="pro-review-item">
                <div class="pro-review-header">
                  <?= avatar_html($resena, 'sm', 'pro-review-avatar') ?>
                  <div><strong><?= e($resena['nombre'] . ' ' . $resena['apellidos']) ?></strong><time><?= e(fecha_corta($resena['fecha'])) ?></time></div>
                </div>
                <div class="pro-review-stars"><?= estrellas($resena['puntuacion']) ?></div>
                <p class="pro-review-service"><?= e($resena['servicio']) ?></p>
                <p class="pro-review-comment"><?= $resena['comentario'] ? e($resena['comentario']) : 'El cliente dejó una calificación sin comentario.' ?></p>
              </article>
            <?php endforeach; ?>
          </div>
          <a class="pro-dashboard-text-link" href="<?= e(url('perfil.php?id=' . $idPerfil . '#perfil-resenas')) ?>">Ver reseñas en mi perfil <span aria-hidden="true">→</span></a>
        <?php else: ?>
          <div class="pro-empty-state"><span aria-hidden="true">☆</span><p>Aún no tienes reseñas. Aparecerán aquí cuando completes proyectos y recibas calificaciones.</p></div>
        <?php endif; ?>
      </section>
    </aside>

    <div class="pro-dashboard-main">
      <section class="pro-metrics-grid" aria-label="Resumen de actividad">
        <article class="pro-metric-card"><span>Proyectos en marcha</span><strong><?= (int)$k['activos'] ?></strong><a href="<?= e(url('profesional/contratos.php')) ?>">Ver proyectos <span aria-hidden="true">→</span></a></article>
        <article class="pro-metric-card"><span>Solicitudes por revisar</span><strong><?= (int)$k['pendientes'] ?></strong><a href="<?= e(url('profesional/solicitudes.php')) ?>">Ver solicitudes <span aria-hidden="true">→</span></a></article>
        <article class="pro-metric-card"><span>Proyectos completados</span><strong><?= (int)$k['completados'] ?></strong><a href="<?= e(url('profesional/contratos.php')) ?>">Ver historial <span aria-hidden="true">→</span></a></article>
        <article class="pro-metric-card pro-metric-income"><span>Ingresos netos</span><strong><?= e(dinero($k['ganado'])) ?></strong><span class="pro-metric-note">Total liberado</span></article>
      </section>

      <section class="pro-dashboard-card pro-dashboard-section" aria-labelledby="pro-activos">
        <div class="pro-dashboard-section-heading">
          <div><span class="pro-dashboard-eyebrow">Trabajo en curso</span><h2 id="pro-activos">Proyectos activos</h2></div>
          <a class="pro-section-link" href="<?= e(url('profesional/contratos.php')) ?>">Todos los proyectos <span aria-hidden="true">→</span></a>
        </div>
        <?php if ($activos): ?>
          <div class="pro-project-list">
            <?php foreach ($activos as $proyecto):
              $totalEtapas = (int)$proyecto['total_etapas'];
              $avance = $totalEtapas > 0 ? min(100, (int)round((int)$proyecto['etapas_aprobadas'] * 100 / $totalEtapas)) : 0;
            ?>
              <article class="pro-project-card">
                <div class="pro-project-heading">
                  <div><span class="pro-project-number">Proyecto #<?= (int)$proyecto['id_contrato'] ?></span><h3><?= e($proyecto['servicio']) ?></h3></div>
                  <?= badge_estado($proyecto['estado']) ?>
                </div>
                <div class="pro-project-details">
                  <span><small>Cliente</small><?= e($proyecto['cliente_nombre'] . ' ' . $proyecto['cliente_apellidos']) ?></span>
                  <span><small>Total</small><?= e(dinero($proyecto['monto_total'])) ?></span>
                  <span><small>Etapas pendientes</small><?= (int)$proyecto['por_entregar'] ?></span>
                </div>
                <div class="pro-project-progress" role="progressbar" aria-label="Etapas aprobadas" aria-valuenow="<?= $avance ?>" aria-valuemin="0" aria-valuemax="100">
                  <span style="width: <?= $avance ?>%"></span>
                </div>
                <div class="pro-project-footer"><span><?= $avance ?>% de etapas aprobadas</span><a href="<?= e(url('contrato.php?id=' . (int)$proyecto['id_contrato'])) ?>">Abrir proyecto <span aria-hidden="true">→</span></a></div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="pro-empty-state"><span aria-hidden="true">⌁</span><p>No tienes proyectos activos por ahora. Las nuevas oportunidades aparecerán en tus solicitudes.</p></div>
        <?php endif; ?>
      </section>

      <section class="pro-dashboard-card pro-dashboard-section" aria-labelledby="pro-solicitudes">
        <div class="pro-dashboard-section-heading">
          <div><span class="pro-dashboard-eyebrow">Nuevas oportunidades</span><h2 id="pro-solicitudes">Solicitudes por cotizar</h2></div>
          <a class="pro-section-link" href="<?= e(url('profesional/solicitudes.php')) ?>">Ver solicitudes <span aria-hidden="true">→</span></a>
        </div>
        <?php if ($solicitudes): ?>
          <div class="pro-request-list">
            <?php foreach ($solicitudes as $solicitud): ?>
              <article class="pro-request-item">
                <div><span class="pro-project-number"><?= e(fecha_corta($solicitud['fecha_solicitud'])) ?> · <?= e($solicitud['servicio']) ?></span>
                  <h3><?= e($solicitud['cliente_nombre'] . ' ' . $solicitud['cliente_apellidos']) ?></h3>
                  <p><?= e(mb_strimwidth(trim($solicitud['descripcion']), 0, 130, '...')) ?></p>
                </div>
                <div class="pro-request-aside"><strong><?= $solicitud['presupuesto_estimado'] ? e(dinero($solicitud['presupuesto_estimado'])) : 'Sin presupuesto' ?><small>Presupuesto</small></strong><a href="<?= e(url('profesional/solicitudes.php')) ?>">Revisar</a></div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="pro-empty-state"><span aria-hidden="true">⌕</span><p>No tienes solicitudes pendientes de cotizar.</p></div>
        <?php endif; ?>
      </section>

      <section class="pro-dashboard-card pro-dashboard-section" aria-labelledby="pro-servicios">
        <div class="pro-dashboard-section-heading">
          <div><span class="pro-dashboard-eyebrow">Lo que ofreces</span><h2 id="pro-servicios">Mis servicios</h2></div>
          <a class="btn btn-sm btn-dc" href="<?= e(url('profesional/servicios.php')) ?>"><span aria-hidden="true">＋</span> Publicar servicio</a>
        </div>
        <?php if ($servicios): ?>
          <div class="pro-service-list">
            <?php foreach ($servicios as $servicio): ?>
              <article class="pro-service-item">
                <span class="pro-service-icon" aria-hidden="true">✦</span>
                <div class="pro-service-copy"><h3><?= e($servicio['titulo']) ?></h3><span><?= e($servicio['categoria']) ?> · <?= e(dinero($servicio['precio_base'])) ?></span></div>
                <span class="pro-service-status<?= $servicio['activo'] ? ' is-active' : '' ?>"><?= $servicio['activo'] ? 'Publicado' : 'Pausado' ?></span>
              </article>
            <?php endforeach; ?>
          </div>
          <a class="pro-dashboard-text-link" href="<?= e(url('profesional/servicios.php')) ?>">Administrar servicios <span aria-hidden="true">→</span></a>
        <?php else: ?>
          <div class="pro-empty-state"><span aria-hidden="true">＋</span><p>Aún no has publicado servicios. Crea uno para empezar a recibir solicitudes.</p><a class="btn btn-sm btn-accent" href="<?= e(url('profesional/servicios.php')) ?>">Crear mi primer servicio</a></div>
        <?php endif; ?>
      </section>

      <section class="pro-dashboard-card pro-dashboard-section" aria-labelledby="pro-completados">
        <div class="pro-dashboard-section-heading">
          <div><span class="pro-dashboard-eyebrow">Tu trayectoria</span><h2 id="pro-completados">Proyectos completados</h2></div>
          <a class="pro-section-link" href="<?= e(url('profesional/contratos.php')) ?>">Ver historial <span aria-hidden="true">→</span></a>
        </div>
        <?php if ($completados): ?>
          <div class="pro-completed-list">
            <?php foreach ($completados as $proyecto): ?>
              <a class="pro-completed-item" href="<?= e(url('contrato.php?id=' . (int)$proyecto['id_contrato'])) ?>">
                <span class="pro-completed-icon" aria-hidden="true">✓</span>
                <span><strong><?= e($proyecto['servicio']) ?></strong><small><?= e($proyecto['cliente_nombre'] . ' ' . $proyecto['cliente_apellidos']) ?> · <?= e(fecha_corta($proyecto['fecha_fin'] ?: $proyecto['fecha_inicio'])) ?></small></span>
                <span class="pro-completed-total"><?= e(dinero($proyecto['monto_total'])) ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="pro-empty-state"><span aria-hidden="true">✓</span><p>Tus proyectos finalizados aparecerán aquí.</p></div>
        <?php endif; ?>
      </section>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
