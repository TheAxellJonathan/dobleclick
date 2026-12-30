<?php
require __DIR__ . '/includes/init.php';
$pdo = db();
$id = get_int('id');
$st = $pdo->prepare("SELECT p.*, u.id_usuario, u.nombre, u.apellidos, COALESCE(u.avatar_archivo, p.avatar_archivo) AS avatar_archivo, u.fecha_registro FROM perfiles_profesionales p
    JOIN usuarios u ON u.id_usuario = p.id_usuario WHERE p.id_perfil = ? AND u.estado = 'activo'");
$st->execute([$id ?? 0]);
$p = $st->fetch();
if (!$p) pagina_error(404, 'No encontrado', 'Perfil no disponible.');
$q = $pdo->prepare('SELECT h.nombre FROM perfil_habilidades ph JOIN habilidades h ON h.id_habilidad = ph.id_habilidad WHERE ph.id_perfil = ? ORDER BY h.nombre');
$q->execute([$id]); $hab = $q->fetchAll(PDO::FETCH_COLUMN);
$q = $pdo->prepare('SELECT s.id_servicio, s.titulo, s.precio_base, s.dias_estimados, c.nombre AS categoria FROM servicios s JOIN categorias c ON c.id_categoria = s.id_categoria WHERE s.id_perfil = ? AND s.activo = 1 ORDER BY s.titulo');
$q->execute([$id]); $servicios = $q->fetchAll();
$q = $pdo->prepare('SELECT AVG(puntuacion) AS prom, COUNT(*) AS n FROM calificaciones WHERE id_destinatario = ?'); $q->execute([$p['id_usuario']]); $rat = $q->fetch();
$q = $pdo->prepare('SELECT k.puntuacion, k.comentario, k.fecha, a.nombre, a.apellidos, a.avatar_archivo FROM calificaciones k JOIN usuarios a ON a.id_usuario = k.id_autor WHERE k.id_destinatario = ? ORDER BY k.fecha DESC LIMIT 10');
$q->execute([$p['id_usuario']]); $resenas = $q->fetchAll();
$q = $pdo->prepare("SELECT COUNT(*) FROM v_contratos WHERE id_usuario_prof = ? AND estado = 'completado'"); $q->execute([$p['id_usuario']]); $hechos = (int)$q->fetchColumn();
$q = $pdo->prepare('SELECT dia_semana, hora_inicio, hora_fin FROM disponibilidad_profesional WHERE id_perfil = ? ORDER BY dia_semana'); $q->execute([$id]); $disponibilidad = $q->fetchAll();
$titulo = $p['nombre'] . ' ' . $p['apellidos'];
require __DIR__ . '/includes/header.php';
?>
<div class="container py-4 profile-page">
  <?= boton_regresar('catalogo.php') ?>
  <section class="profile-hero" aria-labelledby="perfil-nombre">
    <div class="profile-identity">
      <div class="profile-avatar-wrap"><?= avatar_html($p, 'xl', 'profile-avatar') ?></div>
      <div class="profile-identity-copy">
        <div class="profile-badges">
          <?php if ($p['verificado']): ?><span class="profile-badge profile-badge-verified"><span aria-hidden="true">✓</span> Perfil verificado</span><?php endif; ?>
          <?php if ($p['destacado']): ?><span class="profile-badge profile-badge-featured"><span aria-hidden="true">✦</span> Destacado</span><?php endif; ?>
        </div>
        <h1 id="perfil-nombre"><?= e($p['nombre'] . ' ' . $p['apellidos']) ?></h1>
        <p class="profile-title"><?= e($p['titular']) ?></p>
        <div class="profile-rating">
          <?php if ((int)$rat['n'] > 0): ?>
            <?= estrellas($rat['prom']) ?>
            <span><?= (int)$rat['n'] ?> <?= (int)$rat['n'] === 1 ? 'calificación' : 'calificaciones' ?></span>
          <?php else: ?>
            <span class="profile-no-rating">Aún sin calificaciones</span>
          <?php endif; ?>
        </div>
        <div class="profile-hero-actions">
          <?php if ($p['portafolio_url'] && preg_match('#^https?://#i', $p['portafolio_url'])): ?>
            <a class="btn btn-profile-portfolio" href="<?= e($p['portafolio_url']) ?>" target="_blank" rel="noopener noreferrer">Ver portafolio <span aria-hidden="true">↗</span></a>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div class="profile-stats" aria-label="Resumen del profesional">
      <div class="profile-stat"><span class="profile-stat-icon" aria-hidden="true">✦</span><strong><?= (int)$p['anios_experiencia'] ?></strong><span><?= (int)$p['anios_experiencia'] === 1 ? 'año de experiencia' : 'años de experiencia' ?></span></div>
      <div class="profile-stat"><span class="profile-stat-icon" aria-hidden="true">✓</span><strong><?= $hechos ?></strong><span><?= $hechos === 1 ? 'proyecto completado' : 'proyectos completados' ?></span></div>
      <div class="profile-stat"><span class="profile-stat-icon" aria-hidden="true">★</span><strong><?= (int)$rat['n'] ?></strong><span><?= (int)$rat['n'] === 1 ? 'reseña recibida' : 'reseñas recibidas' ?></span></div>
    </div>
  </section>

  <div class="profile-content-grid">
    <div class="profile-main-column">
      <section class="profile-panel" aria-labelledby="perfil-acerca">
        <div class="profile-section-heading">
          <span class="profile-section-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"></path></svg></span>
          <div><p class="section-eyebrow">Conoce su experiencia</p><h2 id="perfil-acerca">Acerca de</h2></div>
        </div>
        <?php if (trim((string)$p['biografia']) !== ''): ?>
          <p class="profile-biography"><?= nl2br(e($p['biografia'])) ?></p>
        <?php else: ?>
          <p class="text-body-secondary mb-0">Este profesional todavía no ha agregado una biografía.</p>
        <?php endif; ?>
        <?php if ($hab): ?>
          <div class="profile-skills"><h3>Habilidades</h3><div class="profile-skill-list"><?php foreach ($hab as $h): ?><span><?= e($h) ?></span><?php endforeach; ?></div></div>
        <?php endif; ?>
      </section>

      <section class="profile-panel" id="servicios" aria-labelledby="perfil-servicios">
        <div class="profile-section-heading">
          <span class="profile-section-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"></rect><path d="M7 8h10M7 12h6m-6 4h10"></path></svg></span>
          <div><p class="section-eyebrow">Lo que puedes contratar</p><h2 id="perfil-servicios">Servicios publicados</h2></div>
        </div>
        <?php if ($servicios): ?>
          <div class="profile-service-grid">
            <?php foreach ($servicios as $s): ?>
              <article class="profile-service-card">
                <span class="profile-service-category"><?= e($s['categoria']) ?></span>
                <h3><a href="<?= e(url('servicio.php?id=' . (int)$s['id_servicio'])) ?>"><?= e($s['titulo']) ?></a></h3>
                <div class="profile-service-meta">
                  <span><small>Desde</small><strong><?= e(dinero($s['precio_base'])) ?></strong></span>
                  <span><?= (int)$s['dias_estimados'] ?> <?= (int)$s['dias_estimados'] === 1 ? 'día' : 'días' ?></span>
                </div>
                <a class="profile-service-link" href="<?= e(url('servicio.php?id=' . (int)$s['id_servicio'])) ?>">Ver detalles <span aria-hidden="true">→</span></a>
              </article>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="profile-empty-state"><span aria-hidden="true">⌕</span><p class="mb-0">Este profesional aún no tiene servicios publicados.</p></div>
        <?php endif; ?>
      </section>
    </div>

    <aside class="profile-side-column">
      <section class="profile-panel profile-availability" aria-labelledby="perfil-disponibilidad">
        <div class="profile-section-heading">
          <span class="profile-section-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg></span>
          <div><p class="section-eyebrow">Horario habitual</p><h2 id="perfil-disponibilidad">Disponibilidad</h2></div>
        </div>
        <?php if ($disponibilidad): ?>
          <ul class="profile-schedule-list">
            <?php $diasSemana = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado']; foreach ($disponibilidad as $d): ?>
              <li><span><?= e($diasSemana[(int)$d['dia_semana']] ?? 'Día') ?></span><strong><?= e(substr($d['hora_inicio'], 0, 5)) ?>–<?= e(substr($d['hora_fin'], 0, 5)) ?></strong></li>
            <?php endforeach; ?>
          </ul>
          <p class="profile-schedule-note">Horario informativo; confirma los tiempos al solicitar una cotización.</p>
        <?php else: ?>
          <div class="profile-empty-state"><span aria-hidden="true">◷</span><p class="mb-0">El profesional aún no ha publicado su horario habitual.</p></div>
        <?php endif; ?>
      </section>

      <section class="profile-trust-card">
        <span class="profile-trust-icon" aria-hidden="true">✓</span>
        <h2>Acuerdos claros, paso a paso</h2>
        <p>Revisa el alcance y las etapas de una cotización antes de contratar. Los pagos de esta plataforma demostrativa son simulados.</p>
        <a href="<?= e(url('preguntas-frecuentes.php')) ?>">Cómo funciona <span aria-hidden="true">→</span></a>
      </section>
    </aside>
  </div>

  <section class="profile-panel profile-reviews" aria-labelledby="perfil-resenas">
    <div class="profile-section-heading">
      <span class="profile-section-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 2.7 5.5 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9Z"></path></svg></span>
      <div><p class="section-eyebrow">Experiencias de clientes</p><h2 id="perfil-resenas">Reseñas</h2></div>
    </div>
    <?php if ($resenas): ?>
      <div class="profile-review-grid">
        <?php foreach ($resenas as $r): ?>
          <article class="profile-review-card">
            <div class="profile-review-top"><?= avatar_html($r, 'sm') ?><div><strong><?= e($r['nombre'] . ' ' . $r['apellidos']) ?></strong><time><?= e(fecha_corta($r['fecha'])) ?></time></div></div>
            <div class="profile-review-rating"><?= estrellas($r['puntuacion']) ?></div>
            <?php if ($r['comentario']): ?><p><?= e($r['comentario']) ?></p><?php else: ?><p class="text-body-secondary">El cliente dejó una calificación sin comentario.</p><?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="profile-empty-state"><span aria-hidden="true">☆</span><p class="mb-0">Aún no tiene reseñas. Cuando complete proyectos, sus clientes podrán compartir su experiencia.</p></div>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
