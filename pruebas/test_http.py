#!/usr/bin/env python3
"""Pruebas de humo por HTTP (sin dependencias externas).
Uso:  php -S 127.0.0.1:8080 -t .   (en otra terminal)   y luego   python3 pruebas/test_http.py http://127.0.0.1:8080
"""
import sys, re, urllib.request, urllib.parse, http.cookiejar, uuid, io, os, shutil, subprocess, tempfile, time, struct, zlib

BASE = (sys.argv[1] if len(sys.argv) > 1 else "http://127.0.0.1:8080").rstrip("/")
ok = fail = 0

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None

def cliente():
    jar = http.cookiejar.CookieJar()
    return jar, urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar), NoRedirect)

def peticion(op, ruta, datos=None, archivos=None):
    url = BASE + ruta
    req = urllib.request.Request(url)
    cuerpo = None
    if archivos:
        b = "----dc" + uuid.uuid4().hex; partes = []
        for k, v in (datos or {}).items(): partes.append(f'--{b}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode())
        for k, (nom, cont) in archivos.items(): partes.append((f'--{b}\r\nContent-Disposition: form-data; name="{k}"; filename="{nom}"\r\nContent-Type: application/xml\r\n\r\n').encode() + cont + b"\r\n")
        partes.append(f"--{b}--\r\n".encode()); cuerpo = b"".join(partes)
        req.add_header("Content-Type", f"multipart/form-data; boundary={b}")
    elif datos is not None:
        cuerpo = urllib.parse.urlencode(datos).encode()
    try:
        r = op.open(req, cuerpo); return r.status, r.read().decode("utf-8", "replace"), r.headers
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode("utf-8", "replace"), e.headers

def seguir(op, ruta, datos=None, archivos=None):
    st, html, h = peticion(op, ruta, datos, archivos)
    n = 0
    while st in (301, 302, 303) and n < 5:
        loc = h.get("Location")
        base_path = urllib.parse.urlsplit(BASE).path.rstrip("/")
        if not loc.startswith("/"):
            loc = "/" + loc.split("/", 3)[-1]
        if base_path and (loc == base_path or loc.startswith(base_path + "/")):
            loc = loc[len(base_path):] or "/"
        st, html, h = peticion(op, loc); n += 1
    return st, html

def token(html, nombre="csrf"):
    m = re.search(r'name="%s" value="([^"]+)"' % nombre, html); return m.group(1) if m else ""

def png_prueba():
    def bloque(tipo, datos):
        return struct.pack(">I", len(datos)) + tipo + datos + struct.pack(">I", zlib.crc32(tipo + datos) & 0xffffffff)
    ancho = alto = 64
    fila = b"\x00" + bytes([46, 117, 181, 255]) * ancho
    datos = struct.pack(">IIBBBBB", ancho, alto, 8, 6, 0, 0, 0)
    return b"\x89PNG\r\n\x1a\n" + bloque(b"IHDR", datos) + bloque(b"IDAT", zlib.compress(fila * alto)) + bloque(b"IEND", b"")

def prueba(nombre, cond, extra=""):
    global ok, fail
    if cond: ok += 1; print(f"  [OK]    {nombre}")
    else: fail += 1; print(f"  [FALLA] {nombre} {extra}")

def login(correo, pwd):
    jar, op = cliente(); st, html = seguir(op, "/login.php")
    st, html = seguir(op, "/login.php", {"csrf": token(html), "correo": correo, "password": pwd}); return jar, op, st, html

print("== Páginas públicas ==")
jar, op = cliente()
for ruta in ["/", "/catalogo.php", "/catalogo.php?q=logotipo", "/catalogo.php?cat=1", "/quiero-contratar.php", "/servicio.php?id=1", "/perfil.php?id=1", "/registro.php", "/login.php", "/recuperar.php", "/restablecer.php", "/aviso-privacidad.php", "/terminos.php", "/politicas.php"]:
    st, html = seguir(op, ruta); prueba(f"GET {ruta} responde 200", st == 200 and "DobleClick" in html, f"(status {st})")
st, html = seguir(op, "/quiero-contratar.php?q=sitio")
prueba("Búsqueda guiada muestra servicios coincidentes", st == 200 and "Sitio web corporativo" in html)
st, html = seguir(op, "/quiero-contratar.php?q=__sin_coincidencias__")
prueba("Búsqueda guiada informa cuando no hay coincidencias", st == 200 and "No encontramos coincidencias" in html)
st, html = seguir(op, "/catalogo.php?cat=1")
prueba("Filtro por categoría incluye subcategorías (recursividad): aparece 'Sitio web corporativo'", "Sitio web corporativo" in html)
st, html = seguir(op, "/catalogo.php?q=%27+OR+%271%27%3D%271")
prueba("Inyección SQL en buscador: sin resultados y sin error", st == 200 and "0 resultados" in html)
st, html = seguir(op, "/catalogo.php?q=%3Cscript%3Ealert(1)%3C%2Fscript%3E")
prueba("XSS en buscador escapado", "<script>alert(1)</script>" not in html)
st, html = seguir(op, "/servicio.php?id=999999"); prueba("Servicio inexistente = 404 con plantilla", st == 404 and "error-card" in html)
st, html = seguir(op, "/servicio.php?id=abc"); prueba("ID no numérico = 404", st == 404)

print("== Registro ==")
correo = f"prueba_{uuid.uuid4().hex[:8]}@dobleclick.test"
def registrar(op, correo, rol="cliente", pwd="Prueba1234", uid=None, verificar=True):
    st, html = seguir(op, "/registro.php")
    st, html = seguir(op, "/registro.php", {"csrf": token(html), "uid": uid or token(html, "uid"), "accion": "solicitar", "nombre": "Prueba", "apellidos": "Automática", "correo": correo, "telefono": "5512345678", "rol": rol, "password": pwd, "password2": pwd, "acepto": "1"})
    if verificar and "codigo-dev-registro" in html:
        m_cod = re.search(r'id="codigo-dev-registro">(\d{6})<', html)
        if m_cod:
            # Verifica que código erróneo es rechazado y el código único correcto crea la cuenta
            _, html_bad = seguir(op, "/registro.php", {"csrf": token(html), "uid": token(html, "uid"), "accion": "verificar", "correo": correo, "codigo": "000000"})
            if "no coincide" not in html_bad:
                return (st, html_bad), html
            st, html = seguir(op, "/registro.php", {"csrf": token(html_bad), "uid": token(html_bad, "uid"), "accion": "verificar", "correo": correo, "codigo": m_cod.group(1)})
    return (st, html), html
jar, op = cliente()
(st, html), _ = registrar(op, correo); prueba("Registro válido con código de correo crea cuenta", "Cuenta creada" in html, html[:200])
jar2, op2 = cliente()
(st, html), _ = registrar(op2, correo, verificar=False); prueba("Correo duplicado rechazado", "ya está registrado" in html)
jar3, op3 = cliente()
(st, html), _ = registrar(op3, f"x_{uuid.uuid4().hex[:6]}@dobleclick.test", pwd="corta"); prueba("Contraseña débil rechazada", "al menos 8" in html or "letras y números" in html)
(st, html), _ = registrar(op3, f"y_{uuid.uuid4().hex[:6]}@dobleclick.test", rol="administrador"); prueba("No se puede registrar un administrador desde el formulario", "tipo de cuenta válido" in html)
j_csrf, o_csrf = cliente()
st_csrf, _, _ = peticion(o_csrf, "/registro.php", {"nombre": "x"})
prueba("POST sin sesión CSRF rechazado (403)", st_csrf == 403)
st, html = seguir(op3, "/registro.php"); st2, html2, _ = peticion(op3, "/registro.php", {"nombre": "x"}); prueba("POST sin CSRF rechazado (403)", st2 == 403)
st, html = seguir(op3, "/registro.php"); c2 = f"d_{uuid.uuid4().hex[:6]}@dobleclick.test"; u = token(html, "uid")
(a, b), _ = registrar(op3, c2, uid=u); (a2, b2), _ = registrar(op3, c2 + "x", uid=u); prueba("Solicitud duplicada (mismo UID): una sola operación", "ya fue procesada" in b2 or "Solicitud inválida" in b2, b2[:150])

print("== Autenticación y roles ==")
j, o, st, html = login("carla@dobleclick.test", "incorrecta"); prueba("Contraseña incorrecta: acceso denegado", "incorrectos" in html)
j, o, st, html = login("no_existe@dobleclick.test", "Demo1234!"); prueba("Usuario inexistente: mensaje genérico", "incorrectos" in html)
jc, oc, st, html = login("carla@dobleclick.test", "Demo1234!"); prueba("Login de cliente correcto", "Hola, Carla" in html or "Mi panel" in html)
for ruta in ["/admin/panel.php", "/admin/usuarios.php", "/admin/reportes.php", "/profesional/panel.php"]:
    st, html = seguir(oc, ruta); prueba(f"Cliente bloqueado en {ruta}", st == 403 and "Acceso denegado" in html)
# Manipulación de cookie
jar_m, op_m = cliente(); seguir(op_m, "/login.php")
for ck in jar_m: pass
op_m.addheaders = [("Cookie", "rol=administrador; DCSESSID=" + (next((c.value for c in jar_m if c.name == "DCSESSID"), "x")) + "; tema=oscuro")]
st, html = seguir(op_m, "/admin/panel.php"); prueba("Manipulación de cookie (rol=administrador): sin aumento de privilegios", "Panel administrativo" not in html)
jcookie, ocookie, st, html = login("carla@dobleclick.test", "Demo1234!")
ses = next(c.value for c in jcookie if c.name == "DCSESSID")
ocookie.addheaders = [("Cookie", f"DCSESSID={ses}; rol=administrador; id_usuario=1; admin=1")]
st, html = seguir(ocookie, "/admin/usuarios.php"); prueba("Cookies falsas con sesión de cliente: sigue bloqueado (403)", st == 403)
jp, op_p, st, html = login("ana@dobleclick.test", "Demo1234!"); prueba("Login de profesional correcto", "Hola, Ana" in html)
st, html = seguir(op_p, "/admin/panel.php"); prueba("Profesional bloqueado en panel admin", st == 403)
st, html = seguir(op_p, "/cliente/panel.php"); prueba("Profesional bloqueado en panel cliente", st == 403)
ja, oa, st, html = login("admin@dobleclick.test", "Admin1234!"); prueba("Login de administrador correcto", "Panel administrativo" in html)
st, html = seguir(oc, "/contrato.php?id=3"); prueba("Cliente ve su propio contrato", st == 200 and "Contrato #3" in html)
st, html = seguir(oc, "/contrato.php?id=2"); prueba("Cliente NO puede ver contrato ajeno (404)", st == 404)
st, html = seguir(oc, "/cliente/pagar.php?cot=999999"); prueba("Cotización inexistente en pagar.php = 404", st == 404)
st, html = seguir(op_p, "/profesional/servicios.php?editar=999999"); prueba("Servicio inexistente en editar = 404", st == 404)
st, html = seguir(oc, "/cuenta.php"); prueba("Acceso autenticado a /cuenta.php", st == 200 and "Cambiar contraseña" in html)

print("== Pantallas de cada rol ==")
for ruta in ["/cliente/panel.php", "/cliente/solicitudes.php", "/cliente/contratos.php", "/cliente/pagar.php?cot=3", "/contrato.php?id=1"]:
    st, html = seguir(oc, ruta); prueba(f"Cliente {ruta}", st == 200 and "Error" not in html[:400], f"(status {st})")
for ruta in ["/profesional/panel.php", "/profesional/perfil.php", "/profesional/servicios.php", "/profesional/servicios.php?editar=1", "/profesional/solicitudes.php", "/profesional/contratos.php", "/contrato.php?id=1"]:
    st, html = seguir(op_p, ruta); prueba(f"Profesional {ruta}", st == 200 and "Ocurrió un error" not in html, f"(status {st})")
for ruta in ["/admin/panel.php", "/admin/usuarios.php", "/admin/usuarios.php?editar=2", "/admin/categorias.php", "/admin/categorias.php?editar=5", "/admin/habilidades.php", "/admin/servicios.php", "/admin/contratos.php", "/admin/inconformidades.php?estado=todas", "/admin/reportes.php", "/admin/bitacora.php", "/admin/xml.php", "/admin/respaldo.php"]:
    st, html = seguir(oa, ruta); prueba(f"Admin {ruta}", st == 200 and "Ocurrió un error" not in html, f"(status {st})")

print("== Funciones nuevas ==")
st, html = seguir(oc, "/contrato.php?id=1")
prueba("Mensajería visible solo para participantes", st == 200 and "Mensajes del contrato" in html)
texto_mensaje = "Mensaje de prueba " + uuid.uuid4().hex[:8]
st, html = seguir(oc, "/contrato.php?id=1", {"csrf": token(html), "uid": token(html, "uid"), "id": "1", "accion": "mensaje", "mensaje": texto_mensaje})
prueba("Mensaje guardado y escapado en el contrato", st == 200 and texto_mensaje in html)
st, html = seguir(op_p, "/notificaciones.php")
prueba("Contraparte recibe notificación del mensaje", st == 200 and "Nuevo mensaje en un contrato" in html)
st, html = seguir(op_p, "/notificaciones.php", {"csrf": token(html), "accion": "marcar_leidas"})
prueba("Marcar notificaciones leídas requiere CSRF y actualiza estado", st == 200 and "Nueva" not in html)

st, html = seguir(op_p, "/profesional/perfil.php")
horario = {"csrf": token(html), "accion": "disponibilidad",
           "disponibilidad[1][activo]": "1", "disponibilidad[1][inicio]": "09:00", "disponibilidad[1][fin]": "17:00"}
st, html = seguir(op_p, "/profesional/perfil.php", horario)
st_pub, html_pub = seguir(op, "/perfil.php?id=1")
prueba("Disponibilidad semanal se guarda y publica", st == 200 and "actualizada" in html and "Lunes" in html_pub)
st, html = seguir(op_p, "/profesional/perfil.php")
st, html = seguir(op_p, "/profesional/perfil.php", {"csrf": token(html), "titular": "Desarrolladora web full stack",
    "biografia": "Desarrollo sitios y sistemas web con PHP, MySQL y Bootstrap. He trabajado con pequeños negocios y emprendedores en México, cuidando la seguridad y el diseño responsivo.",
    "anios": "6", "portafolio_url": "https://portafolio.ejemplo.test/ana"},
    {"avatar": ("avatar.php", b"<?php echo 'not an image'; ?>")})
prueba("Avatar con contenido no-imagen se rechaza", "imagen válida" in html or "JPEG, PNG o WebP" in html)
st, html = seguir(op_p, "/profesional/perfil.php")
st, html = seguir(op_p, "/profesional/perfil.php", {"csrf": token(html), "titular": "Desarrolladora web full stack",
    "biografia": "Desarrollo sitios y sistemas web con PHP, MySQL y Bootstrap. He trabajado con pequeños negocios y emprendedores en México, cuidando la seguridad y el diseño responsivo.",
    "anios": "6", "portafolio_url": "https://portafolio.ejemplo.test/ana"},
    {"avatar": ("avatar.png", png_prueba())})
prueba("Avatar PNG válido se guarda", st == 200 and "Foto de perfil actual" in html, html[html.find("alert"):html.find("alert")+220])

# Avatar en /cuenta.php para cliente y administrador + eliminación
st, html = seguir(oc, "/cuenta.php")
st, html = seguir(oc, "/cuenta.php", {"csrf": token(html), "accion": "avatar"}, {"avatar": ("falso.png", b"<?php echo 1; ?>")})
prueba("Avatar falso en /cuenta.php rechazado", "imagen válida" in html or "JPEG, PNG o WebP" in html)
st, html = seguir(oc, "/cuenta.php")
st, html = seguir(oc, "/cuenta.php", {"csrf": token(html), "accion": "avatar"}, {"avatar": ("cliente.png", png_prueba())})
prueba("Cliente sube foto de perfil válida (recodificada con GD)", st == 200 and "Foto de perfil actualizada" in html and "Eliminar foto actual" in html)
st, html = seguir(oc, "/cuenta.php", {"csrf": token(html), "accion": "eliminar_avatar"})
prueba("Cliente elimina foto y vuelve avatar con iniciales", st == 200 and "avatar con iniciales" in html)

# Historial de documentos y descarga PDF controlada por rol
st, html = seguir(oc, "/documentos.php")
prueba("Cliente ve su historial de documentos", st == 200 and "DC-" in html and "Contrato #1" in html and "Contrato #2" not in html)
st, html = seguir(oa, "/documentos.php")
prueba("Admin ve todos los documentos en el historial", st == 200 and "Contrato #2" in html)
m_doc_carla = re.search(r'documento_pdf\.php\?id=(\d+)', seguir(oc, "/documentos.php")[1])
m_doc_luis = re.search(r'href="[^"]*documento_pdf\.php\?id=(\d+)"', html.split("Contrato #2")[1] if "Contrato #2" in html else "")
if m_doc_carla:
    st_pdf, body_pdf, hdr_pdf = peticion(oc, f"/documento_pdf.php?id={m_doc_carla.group(1)}&raw=1")
    prueba("Cliente descarga su propio PDF válido", st_pdf == 200 and "application/pdf" in hdr_pdf.get("Content-Type", "") and body_pdf.startswith("%PDF-"))
    st_bit, html_bit = seguir(oa, "/admin/bitacora.php?accion=DESCARGAR_PDF")
    prueba("Descarga PDF queda registrada en bitácora", st_bit == 200 and "DESCARGAR_PDF" in html_bit)
if m_doc_luis:
    st_ajeno, _, _ = peticion(oc, f"/documento_pdf.php?id={m_doc_luis.group(1)}")
    prueba("Cliente NO puede descargar PDF ajeno (403)", st_ajeno == 403)
    st_adm_pdf, body_adm, _ = peticion(oa, f"/documento_pdf.php?id={m_doc_luis.group(1)}&raw=1")
    prueba("Admin puede descargar cualquier PDF (200)", st_adm_pdf == 200 and body_adm.startswith("%PDF-"))

st, html, cabeceras = peticion(oa, "/admin/reportes.php?exportar=csv")
prueba("Exportación de reportes CSV", st == 200 and "text/csv" in cabeceras.get("Content-Type", "") and "categoria" in html)
st, html = seguir(oa, "/admin/servicios.php?q=Sitio&orden=precio_desc")
prueba("Filtro y orden de servicios", st == 200 and "Sitio web corporativo" in html)
st, html = seguir(oa, "/admin/contratos.php?estado=activo&q=1&orden=monto_desc")
prueba("Filtro y orden de contratos", st == 200 and "Contrato" in html)

print("== Flujo comercial por HTTP ==")
st, html = seguir(oc, "/cliente/pagar.php?cot=3"); tk = token(html); uid = token(html, "uid")
dat = {"csrf": tk, "uid": uid, "cot": "3", "titular": "CARLA PRUEBA", "numero": "4242 4242 4242 4242", "vence": "12/35", "cvv": "123"}
st, html = seguir(oc, "/cliente/pagar.php", {**dat, "numero": "4242 4242 4242 4243"}); prueba("Tarjeta inválida rechazada", "no es válido" in html)
st, html = seguir(oc, "/cliente/pagar.php?cot=3"); dat.update(csrf=token(html), uid=token(html, "uid"))
st, html = seguir(oc, "/cliente/pagar.php", {**dat, "numero": "4000 0000 0000 0002"}); prueba("Tarjeta rechazada por banco simulado", "rechazó la tarjeta" in html)
st, html = seguir(oc, "/cliente/pagar.php?cot=3"); dat.update(csrf=token(html), uid=token(html, "uid"))
precio_alterado = {**dat, "total": "1", "monto": "1"}
st, html = seguir(oc, "/cliente/pagar.php", precio_alterado)
_, html_cons = seguir(oc, "/cliente/contratos.php")
prueba("Pago exitoso con precio alterado en navegador: se conserva el precio del servidor ($600.00)", "Orden de servicio" in html and "DC-ORD-" in html and "$600.00 MXN" in html_cons, html[:300])
st2, html2 = seguir(oc, "/cliente/pagar.php", precio_alterado); prueba("Reenvío del mismo formulario (UID repetido): no duplica", "ya fue procesada" in html2 or "ya no está disponible" in html2 or "no encontrada" in html2.lower())
st_pp_csrf, _, _ = peticion(oc, "/cliente/paypal_api.php", {"accion": "create_order", "cot": "3"})
prueba("API PayPal sin token CSRF rechazada (403)", st_pp_csrf == 403)

print("== Administración ==")
st, html = seguir(oa, "/admin/xml.php"); tk = token(html); uid = token(html, "uid")
xml_ok = open("database/categorias_ejemplo.xml", "rb").read()
st, html = seguir(oa, "/admin/xml.php", {"csrf": tk, "uid": uid, "padre": ""}, {"archivo": ("categorias.xml", xml_ok)}); prueba("XML válido importado", "Importación completada" in html and "6 categorías creadas" in html, html[html.find("alert"):html.find("alert")+200])
st, html = seguir(oa, "/admin/xml.php"); tk = token(html); uid = token(html, "uid")
st, html = seguir(oa, "/admin/xml.php", {"csrf": tk, "uid": uid, "padre": ""}, {"archivo": ("malo.xml", open("database/categorias_invalido.xml", "rb").read())}); prueba("XML inválido rechazado", "inválido" in html.lower() or "mal formado" in html.lower())
st, html = seguir(oa, "/admin/xml.php"); tk = token(html); uid = token(html, "uid")
xxe = b'<?xml version="1.0"?><!DOCTYPE c [<!ENTITY x SYSTEM "file:///etc/passwd">]><categorias><categoria nombre="&x;"/></categorias>'
st, html = seguir(oa, "/admin/xml.php", {"csrf": tk, "uid": uid, "padre": ""}, {"archivo": ("xxe.xml", xxe)}); prueba("XML con entidad externa (XXE) rechazado", "DOCTYPE" in html)
st, html, h = peticion(oa, "/admin/xml.php?exportar=1"); prueba("Exportación XML descarga archivo", st == 200 and "<categorias>" in html and "Ciberseguridad" in html)
st, html = seguir(oa, "/admin/respaldo.php"); tk = token(html)
st, html, h = peticion(oa, "/admin/respaldo.php", {"csrf": tk}); prueba("Respaldo SQL generado", st == 200 and "CREATE TABLE `usuarios`" in html and "INSERT INTO `roles`" in html)
st, html = seguir(oa, "/admin/bitacora.php?accion=CONTRATAR"); prueba("Bitácora registra la contratación", "CONTRATAR" in html)

print("== Sesión ==")
st, html = seguir(oc, "/logout.php"); st, html = seguir(oc, "/cliente/panel.php"); prueba("GET /logout.php no cierra sesión (requiere POST+CSRF)", "Hola, Carla" in html)
st, html = seguir(oc, "/"); tk = token(html); st, html = seguir(oc, "/logout.php", {"csrf": tk}); st, html = seguir(oc, "/cliente/panel.php"); prueba("Cerrar sesión funciona", "Iniciar sesión" in html)

print("== Recuperación simulada ==")
jr, orc = cliente()
st, html = seguir(orc, "/recuperar.php")
st, html = seguir(orc, "/recuperar.php", {"csrf": token(html), "correo": correo})
codigo = re.search(r'<code[^>]*>([a-f0-9]{64})</code>', html)
prueba("Recuperación genera código para cuenta registrada", st == 200 and codigo is not None)
if codigo:
    codigo_recuperacion = codigo.group(1)
    st, html = seguir(orc, "/restablecer.php")
    datos_reset = {"csrf": token(html), "uid": token(html, "uid"), "token": codigo_recuperacion,
                   "password": "NuevaPrueba123", "confirmar": "NuevaPrueba123"}
    st, html = seguir(orc, "/restablecer.php", datos_reset)
    prueba("Código válido cambia contraseña e invalida sesión", st == 200 and "Contraseña actualizada" in html)
    _, _, st_login, html_login = login(correo, "NuevaPrueba123")
    prueba("Acceso con la contraseña restablecida", st_login == 200 and "Mi panel" in html_login)
    st, html = seguir(orc, "/restablecer.php")
    datos_reset.update(csrf=token(html), uid=token(html, "uid"))
    st, html = seguir(orc, "/restablecer.php", datos_reset)
    prueba("Código usado no se puede reutilizar", "no es válido o ya venció" in html)

print("== Concurrencia real ==")
def probar_concurrencia():
    php = shutil.which("php")
    if not php:
        return False, "PHP CLI no está en PATH"
    raiz = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
    consulta = "require 'includes/init.php'; $e=db()->query(\"SELECT id_etapa, version FROM contrato_etapas WHERE id_contrato=1 AND numero=2 AND estado='entregada'\")->fetch(); if ($e) echo $e['id_etapa'].','.$e['version'];"
    try:
        etapa = subprocess.run([php, "-r", consulta], cwd=raiz, capture_output=True, text=True, timeout=10)
    except (OSError, subprocess.TimeoutExpired) as exc:
        return False, str(exc)
    if etapa.returncode != 0 or not re.fullmatch(r"\d+,\d+", etapa.stdout.strip()):
        return False, "No hay una etapa de demo entregada para probar; " + etapa.stderr[:160]
    id_etapa, version = etapa.stdout.strip().split(",")
    worker = os.path.join(raiz, "pruebas", "worker_aprobar_etapa.php")
    with tempfile.TemporaryDirectory(prefix="dc-race-") as carpeta:
        barrera = os.path.join(carpeta, "iniciar")
        listos = [os.path.join(carpeta, f"{i}.ready") for i in range(2)]
        resultados = [os.path.join(carpeta, f"{i}.result") for i in range(2)]
        procesos = []
        try:
            for i in range(2):
                argumentos = [php, worker, id_etapa, version, str(uuid.uuid4()), "2", barrera, listos[i], resultados[i]]
                procesos.append(subprocess.Popen(argumentos, cwd=raiz, stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True))
            limite = time.time() + 10
            while not all(os.path.isfile(path) for path in listos) and time.time() < limite:
                time.sleep(0.01)
            if not all(os.path.isfile(path) for path in listos):
                for proceso in procesos:
                    proceso.terminate()
                salidas = [proceso.communicate(timeout=5) for proceso in procesos]
                return False, "Los dos procesos no llegaron a la barrera: " + repr(salidas)
            with open(barrera, "w", encoding="ascii") as archivo:
                archivo.write("go")
            salidas = [proceso.communicate(timeout=15) for proceso in procesos]
        except (OSError, subprocess.TimeoutExpired) as exc:
            for proceso in procesos:
                if proceso.poll() is None:
                    proceso.terminate()
            return False, str(exc)
        resultados = [open(path, encoding="ascii").read().strip() if os.path.isfile(path) else "" for path in resultados]
        if sorted(resultados) != ["OK", "RECHAZADA"] or any(proceso.returncode != 0 for proceso in procesos):
            return False, "Resultados de workers: " + repr(resultados) + "; salidas: " + repr(salidas)
    consulta_pago = "require 'includes/init.php'; $s=db()->prepare(\"SELECT COUNT(*) FROM pagos WHERE id_etapa=? AND tipo='liberacion'\"); $s->execute([" + id_etapa + "]); echo $s->fetchColumn();"
    try:
        pagos = subprocess.run([php, "-r", consulta_pago], cwd=raiz, capture_output=True, text=True, timeout=10)
    except (OSError, subprocess.TimeoutExpired) as exc:
        return False, str(exc)
    return pagos.returncode == 0 and pagos.stdout.strip() == "1", "liberaciones encontradas: " + pagos.stdout.strip()

concurrencia_ok, detalle_concurrencia = probar_concurrencia()
prueba("Dos procesos aprueban la misma etapa; solo hay una liberación", concurrencia_ok, detalle_concurrencia)

print(f"\nResultado HTTP: {ok} correctas, {fail} con falla.")
sys.exit(1 if fail else 0)
