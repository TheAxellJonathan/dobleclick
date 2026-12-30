<?php
require __DIR__ . '/includes/init.php';
$pdo = db();
if (usuario_actual()) redirigir(ruta_panel(usuario_actual()['rol']));
$titulo = 'Crear cuenta';
$v = ['nombre' => '', 'apellidos' => '', 'correo' => '', 'telefono' => '', 'rol' => 'cliente'];

$pendiente = $_SESSION['registro_pendiente'] ?? null;
$enVerificacion = is_array($pendiente) && !empty($pendiente['correo']) && (($_GET['paso'] ?? '') === 'verificar' || es_post());

if (es_post()) {
    csrf_validar();
    $accion = post_texto('accion', 20);
    if ($accion === '') {
        $accion = 'solicitar';
    }

    if ($accion === 'reiniciar') {
        unset($_SESSION['registro_pendiente']);
        flash('info', 'Puedes ingresar otro correo electrónico.');
        redirigir('registro.php');
    } elseif ($accion === 'reenviar') {
        $correoPendiente = (string)($pendiente['correo'] ?? post_texto('correo', 120));
        try {
            $res = reenviar_codigo_registro($pdo, $correoPendiente, (string)($_POST['uid'] ?? ''));
            $_SESSION['registro_pendiente'] = [
                'correo' => $res['correo'],
                'nombre' => $res['nombre'],
                'enviado_smtp' => $res['enviado_smtp'],
                'codigo_dev' => $res['codigo_dev'],
                'enviado_en' => time(),
            ];
            flash('success', $res['enviado_smtp']
                ? 'Enviamos un nuevo código único a tu correo electrónico.'
                : 'Se generó un nuevo código de verificación (modo desarrollo).');
        } catch (ErrorNegocio $e) {
            flash('danger', $e->getMessage());
        }
        redirigir('registro.php?paso=verificar');
    } elseif ($accion === 'verificar') {
        $correoPendiente = (string)($pendiente['correo'] ?? post_texto('correo', 120));
        $codigo = post_texto('codigo', 12);
        try {
            confirmar_verificacion_registro($pdo, $correoPendiente, $codigo, (string)($_POST['uid'] ?? ''));
            unset($_SESSION['registro_pendiente']);
            flash('success', 'Cuenta creada y correo verificado. Ya puedes iniciar sesión.');
            redirigir('login.php');
        } catch (ErrorNegocio $e) {
            flash('danger', $e->getMessage());
            redirigir('registro.php?paso=verificar');
        }
    } else {
        $v = [
            'nombre' => limpiar(post_texto('nombre', 60)),
            'apellidos' => limpiar(post_texto('apellidos', 80)),
            'correo' => normalizar_correo(post_texto('correo', 120)),
            'telefono' => preg_replace('/\D/', '', post_texto('telefono', 15)),
            'rol' => post_texto('rol', 20),
        ];
        $pass = (string)($_POST['password'] ?? '');
        $pass2 = (string)($_POST['password2'] ?? '');
        try {
            $res = solicitar_verificacion_registro($pdo, $v, $pass, $pass2, !empty($_POST['acepto']), (string)($_POST['uid'] ?? ''));
            $_SESSION['registro_pendiente'] = [
                'correo' => $res['correo'],
                'nombre' => $res['nombre'],
                'enviado_smtp' => $res['enviado_smtp'],
                'codigo_dev' => $res['codigo_dev'],
                'enviado_en' => time(),
            ];
            flash('info', $res['enviado_smtp']
                ? 'Te enviamos un correo electrónico con tu código único de 6 dígitos.'
                : 'Se generó tu código único de verificación. Revisa el aviso debajo para ingresarlo.');
            redirigir('registro.php?paso=verificar');
        } catch (ErrorNegocio $e) {
            foreach (explode("\n", $e->getMessage()) as $m) {
                if (trim($m) !== '') {
                    flash('danger', trim($m));
                }
            }
            $enVerificacion = false;
        }
    }
}

$pendiente = $_SESSION['registro_pendiente'] ?? null;
$mostrarPaso2 = is_array($pendiente) && !empty($pendiente['correo']) && (($_GET['paso'] ?? '') === 'verificar');
$paginaAutenticacion = true;
require __DIR__ . '/includes/header.php';
?>
<div class="container py-5 auth-container">
  <section class="auth-glass-surface auth-form-card auth-form-card-register" aria-labelledby="registro-title">
    <div class="auth-stepper" aria-label="Progreso de registro">
      <div class="auth-step <?= !$mostrarPaso2 ? 'is-active' : 'is-done' ?>">
        <span class="auth-step-dot"><?= $mostrarPaso2 ? '✓' : '1' ?></span>
        <span>Tus datos</span>
      </div>
      <span class="auth-step-line" aria-hidden="true"></span>
      <div class="auth-step <?= $mostrarPaso2 ? 'is-active' : '' ?>">
        <span class="auth-step-dot">2</span>
        <span>Verifica tu correo</span>
      </div>
    </div>

    <?php if ($mostrarPaso2): ?>
      <h1 class="h3 mb-2" id="registro-title">Verifica tu correo electrónico</h1>
      <p class="auth-form-note mb-3">
        Ingresa el código único de 6 dígitos enviado a <strong><?= e($pendiente['correo']) ?></strong> para completar tu registro.
      </p>

      <?php if (!empty($pendiente['codigo_dev'])): ?>
        <div class="alert alert-warning small mb-3" role="status">
          <strong>Modo desarrollo (SMTP sin configurar):</strong> configura <code>smtp</code> en <code>config/config.php</code> para recibir el correo real en tu bandeja.
          <div class="mt-2">Código de verificación: <code class="fs-6 fw-bold" id="codigo-dev-registro"><?= e($pendiente['codigo_dev']) ?></code></div>
        </div>
      <?php endif; ?>

      <form method="post" class="needs-validation" data-una-vez novalidate>
        <?= csrf_campo() ?><?= uid_campo() ?>
        <input type="hidden" name="accion" value="verificar">
        <input type="hidden" name="correo" value="<?= e($pendiente['correo']) ?>">
        <div class="mb-3">
          <label class="form-label" for="codigo">Código de verificación (6 dígitos)</label>
          <input class="form-control auth-otp-input" id="codigo" name="codigo" type="text" inputmode="numeric" pattern="\d{6}" minlength="6" maxlength="6" required autocomplete="one-time-code" placeholder="000000" autofocus>
          <div class="form-text">El código vence en 15 minutos y solo puede usarse una vez.</div>
          <div class="invalid-feedback">Ingresa los 6 dígitos del código enviado a tu correo.</div>
        </div>
        <div class="d-grid mb-3">
          <button class="btn btn-accent" type="submit">Verificar código y crear cuenta</button>
        </div>
      </form>

      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top border-light border-opacity-10">
        <form method="post" class="m-0">
          <?= csrf_campo() ?><?= uid_campo() ?>
          <input type="hidden" name="accion" value="reenviar">
          <input type="hidden" name="correo" value="<?= e($pendiente['correo']) ?>">
          <button class="btn btn-sm btn-outline-light" type="submit">Reenviar código</button>
        </form>
        <form method="post" class="m-0">
          <?= csrf_campo() ?>
          <input type="hidden" name="accion" value="reiniciar">
          <button class="btn btn-sm btn-link text-decoration-none p-0" type="submit">Cambiar correo electrónico</button>
        </form>
      </div>
    <?php else: ?>
      <h1 class="h3 mb-2" id="registro-title">Crear cuenta</h1>
      <p class="auth-form-note mb-3">Cada correo electrónico solo puede registrarse una vez. Te enviaremos un código único para confirmar tu cuenta.</p>
      <form method="post" class="needs-validation" data-una-vez novalidate>
        <?= csrf_campo() ?><?= uid_campo() ?>
        <input type="hidden" name="accion" value="solicitar">
        <div class="row g-3">
          <div class="col-sm-6"><label class="form-label" for="nombre">Nombre(s)</label><input class="form-control" id="nombre" name="nombre" maxlength="60" required value="<?= e($v['nombre']) ?>" autocomplete="given-name"></div>
          <div class="col-sm-6"><label class="form-label" for="apellidos">Apellidos</label><input class="form-control" id="apellidos" name="apellidos" maxlength="80" required value="<?= e($v['apellidos']) ?>" autocomplete="family-name"></div>
          <div class="col-12">
            <label class="form-label" for="correo">Correo electrónico</label>
            <input class="form-control" id="correo" name="correo" type="email" maxlength="120" required value="<?= e($v['correo']) ?>" autocomplete="email" placeholder="nombre@ejemplo.com">
            <div class="form-text">Solo se permite una cuenta por correo electrónico.</div>
          </div>
          <div class="col-12"><label class="form-label" for="telefono">Teléfono (10 dígitos, opcional)</label><input class="form-control" id="telefono" name="telefono" inputmode="numeric" pattern="\d{10}" maxlength="10" value="<?= e($v['telefono']) ?>" autocomplete="tel"></div>
          <div class="col-12"><label class="form-label" for="rol">Tipo de cuenta</label>
            <select class="form-select" id="rol" name="rol" required>
              <option value="cliente" <?= $v['rol'] === 'cliente' ? 'selected' : '' ?>>Contratar servicios (cliente)</option>
              <option value="profesional" <?= $v['rol'] === 'profesional' ? 'selected' : '' ?>>Ofrecer mis servicios (profesional)</option>
            </select>
          </div>
          <div class="col-sm-6"><label class="form-label" for="password">Contraseña</label><input class="form-control" id="password" name="password" type="password" minlength="8" required autocomplete="new-password">
            <div class="form-text">Mínimo 8 caracteres, con letras y números.</div></div>
          <div class="col-sm-6"><label class="form-label" for="password2">Confirmar contraseña</label><input class="form-control" id="password2" name="password2" type="password" minlength="8" required autocomplete="new-password">
            <div class="invalid-feedback">Las contraseñas deben coincidir.</div></div>
          <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="acepto" name="acepto" value="1" required>
            <label class="form-check-label" for="acepto">Acepto los <a href="<?= e(url('terminos.php')) ?>" target="_blank">términos y condiciones</a> y el <a href="<?= e(url('aviso-privacidad.php')) ?>" target="_blank">aviso de privacidad</a>.</label></div></div>
          <div class="col-12 d-grid"><button class="btn btn-accent" type="submit">Enviar código de verificación</button></div>
        </div>
      </form>
    <?php endif; ?>
    <p class="mt-3 mb-0 small">¿Ya tienes cuenta? <a href="<?= e(url('login.php')) ?>">Inicia sesión</a></p>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
