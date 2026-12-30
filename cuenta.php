<?php
/** Mi cuenta: edición de datos personales y cambio de contraseña para todos los roles. */
require __DIR__ . '/includes/init.php';
$u = requerir_login();
$pdo = db();
$titulo = 'Mi cuenta';

if (es_post()) {
    csrf_validar();
    $accion = post_texto('accion', 30);
    try {
        if ($accion === 'datos') {
            $nom = limpiar(post_texto('nombre', 60));
            $ape = limpiar(post_texto('apellidos', 80));
            $tel = preg_replace('/\D/', '', post_texto('telefono', 15));
            if (mb_strlen($nom) < 2 || mb_strlen($ape) < 2) {
                throw new ErrorNegocio('Nombre y apellidos son obligatorios.');
            }
            if ($tel !== '' && !preg_match('/^\d{10}$/', $tel)) {
                throw new ErrorNegocio('El teléfono debe tener 10 dígitos.');
            }
            $pdo->prepare('UPDATE usuarios SET nombre = ?, apellidos = ?, telefono = ? WHERE id_usuario = ?')
                ->execute([$nom, $ape, $tel ?: null, (int)$u['id_usuario']]);
            bitacora('ACTUALIZAR_CUENTA', 'usuarios', (int)$u['id_usuario'],
                ['nombre' => $u['nombre'], 'apellidos' => $u['apellidos']],
                ['nombre' => $nom, 'apellidos' => $ape], (int)$u['id_usuario']);
            flash('success', 'Tus datos fueron actualizados.');
        } elseif ($accion === 'password') {
            cambiar_password(
                $pdo,
                (int)$u['id_usuario'],
                (string)($_POST['password_actual'] ?? ''),
                (string)($_POST['password'] ?? ''),
                (string)($_POST['password2'] ?? ''),
                (string)($_POST['uid'] ?? '')
            );
            flash('success', 'Contraseña actualizada correctamente.');
        } elseif ($accion === 'avatar') {
            if (!isset($_FILES['avatar']) || !is_array($_FILES['avatar']) || ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                throw new ErrorNegocio('Selecciona una imagen JPG, PNG o WebP (máx. 2 MB).');
            }
            actualizar_avatar_usuario($pdo, (int)$u['id_usuario'], $_FILES['avatar']);
            flash('success', 'Foto de perfil actualizada.');
        } elseif ($accion === 'eliminar_avatar') {
            eliminar_avatar_usuario($pdo, (int)$u['id_usuario']);
            flash('success', 'Foto de perfil eliminada. Se mostrará tu avatar con iniciales.');
        } else {
            throw new ErrorNegocio('Acción no reconocida.');
        }
    } catch (ErrorNegocio $e) {
        flash('danger', $e->getMessage());
    }
    redirigir('cuenta.php');
}

require __DIR__ . '/includes/header.php';
?>
<div class="container py-4" style="max-width: 920px;">
  <header class="dc-page-hero mb-4">
    <div>
      <span class="dc-page-eyebrow">Configuración personal</span>
      <h1 class="h3 mb-1">Mi cuenta</h1>
      <p class="mb-0">Actualiza tu foto de perfil, tus datos de contacto y la seguridad de tu contraseña.</p>
    </div>
  </header>
  <div class="row g-4">
    <div class="col-12">
      <div class="card card-body shadow-sm">
        <h2 class="h5 mb-3">Foto de perfil</h2>
        <div class="d-flex flex-wrap align-items-center gap-4">
          <div><?= avatar_html($u, 'xl') ?></div>
          <div class="flex-grow-1" style="min-width: 240px;">
            <form method="post" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-end">
              <?= csrf_campo() ?>
              <input type="hidden" name="accion" value="avatar">
              <div class="flex-grow-1">
                <label class="form-label" for="avatar">Subir o cambiar foto (JPG, PNG o WebP, máx. 2 MB)</label>
                <input class="form-control" id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" required>
              </div>
              <button class="btn btn-accent" type="submit">Subir foto</button>
            </form>
            <?php if (avatar_archivo_valido($u['avatar_archivo'] ?? null)): ?>
              <form method="post" class="mt-2" onsubmit="return confirm('¿Eliminar tu foto de perfil?')">
                <?= csrf_campo() ?>
                <input type="hidden" name="accion" value="eliminar_avatar">
                <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar foto actual</button>
              </form>
            <?php else: ?>
              <p class="small text-body-secondary mt-2 mb-0">Sin foto cargada: se muestra tu avatar con iniciales.</p>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <form method="post" class="card card-body shadow-sm needs-validation" novalidate>
        <?= csrf_campo() ?>
        <input type="hidden" name="accion" value="datos">
        <h2 class="h5 mb-3">Datos personales</h2>
        <div class="mb-3">
          <label class="form-label" for="correo">Correo electrónico</label>
          <input class="form-control" id="correo" type="email" value="<?= e($u['correo']) ?>" disabled>
        </div>
        <div class="mb-3">
          <label class="form-label" for="nombre">Nombre(s)</label>
          <input class="form-control" id="nombre" name="nombre" required minlength="2" maxlength="60" value="<?= e($u['nombre']) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label" for="apellidos">Apellidos</label>
          <input class="form-control" id="apellidos" name="apellidos" required minlength="2" maxlength="80" value="<?= e($u['apellidos']) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label" for="telefono">Teléfono (10 dígitos, opcional)</label>
          <input class="form-control" id="telefono" name="telefono" inputmode="numeric" pattern="\d{10}" maxlength="10" value="<?= e($u['telefono'] ?? '') ?>">
        </div>
        <button class="btn btn-accent" type="submit">Guardar datos</button>
      </form>
    </div>
    <div class="col-md-6">
      <form method="post" class="card card-body shadow-sm needs-validation" data-una-vez novalidate>
        <?= csrf_campo() . uid_campo() ?>
        <input type="hidden" name="accion" value="password">
        <h2 class="h5 mb-3">Cambiar contraseña</h2>
        <div class="mb-3">
          <label class="form-label" for="password_actual">Contraseña actual</label>
          <input class="form-control" id="password_actual" name="password_actual" type="password" required autocomplete="current-password">
        </div>
        <div class="mb-3">
          <label class="form-label" for="password">Nueva contraseña</label>
          <input class="form-control" id="password" name="password" type="password" required minlength="8" autocomplete="new-password">
          <div class="form-text">Mínimo 8 caracteres, con letras y números.</div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="password2">Confirmar nueva contraseña</label>
          <input class="form-control" id="password2" name="password2" type="password" required minlength="8" autocomplete="new-password">
        </div>
        <button class="btn btn-dc" type="submit">Actualizar contraseña</button>
      </form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
