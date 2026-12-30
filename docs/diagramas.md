# Diagramas

## Entidad–relación

```mermaid
erDiagram
  ROLES ||--o{ USUARIOS : asigna
  USUARIOS ||--o| PERFILES_PROFESIONALES : publica
  PERFILES_PROFESIONALES ||--o{ DISPONIBILIDAD_PROFESIONAL : declara
  PERFILES_PROFESIONALES ||--o{ PERFIL_HABILIDADES : tiene
  HABILIDADES ||--o{ PERFIL_HABILIDADES : clasifica
  CATEGORIAS o|--o{ CATEGORIAS : contiene
  PERFILES_PROFESIONALES ||--o{ SERVICIOS : ofrece
  CATEGORIAS ||--o{ SERVICIOS : clasifica
  USUARIOS ||--o{ SOLICITUDES_COTIZACION : solicita
  SERVICIOS ||--o{ SOLICITUDES_COTIZACION : recibe
  SOLICITUDES_COTIZACION ||--o{ COTIZACIONES : obtiene
  PERFILES_PROFESIONALES ||--o{ COTIZACIONES : prepara
  COTIZACIONES ||--|{ COTIZACION_ETAPAS : detalla
  COTIZACIONES ||--o| CONTRATOS : acepta
  CONTRATOS ||--|{ CONTRATO_ETAPAS : divide
  CONTRATOS ||--o{ PAGOS : registra
  CONTRATO_ETAPAS o|--o{ PAGOS : libera
  CONTRATOS ||--o{ CALIFICACIONES : recibe
  USUARIOS ||--o{ CALIFICACIONES : escribe
  CONTRATOS ||--o{ INCONFORMIDADES : reclama
  CONTRATO_ETAPAS o|--o{ INCONFORMIDADES : disputa
  USUARIOS ||--o{ INCONFORMIDADES : inicia
  CONTRATOS ||--o{ CANCELACIONES : conserva
  USUARIOS ||--o{ CANCELACIONES : solicita
  USUARIOS o|--o{ BITACORA : audita
  USUARIOS o|--o{ SOLICITUDES_UNICAS : identifica
  CONTRATOS ||--o{ MENSAJES_CONTRATO : conversa
  USUARIOS ||--o{ MENSAJES_CONTRATO : escribe
  USUARIOS ||--o{ NOTIFICACIONES : recibe
  USUARIOS ||--o{ TOKENS_RECUPERACION : recupera
```

La vista `v_contratos` integra contrato, cliente, profesional, servicio y suma de etapas. No agrega una entidad persistente.

## Casos de uso

```mermaid
flowchart LR
  Visitante[Visitante] --> Catálogo
  Visitante --> Registro[Registro e inicio de sesión]
  Visitante --> PerfilPúblico[Consultar perfil y servicios]
  Cliente[Cliente] --> Solicitar[Solicitar cotización]
  Cliente --> Pagar[Contratar y pagar simuladamente]
  Cliente --> Revisar[Aprobar o rechazar etapa]
  Cliente --> Mensajes[Mensajería del contrato]
  Cliente --> Cancelar[Cancelar o reclamar]
  Cliente --> Calificar[Calificar contrato completado]
  Profesional[Profesional] --> Publicar[Administrar perfil y servicios]
  Profesional --> Disponibilidad[Configurar disponibilidad]
  Profesional --> Cotizar[Responder solicitudes]
  Profesional --> Entregar[Entregar etapas]
  Profesional --> Mensajes
  Administrador[Administrador] --> Moderar[Moderar usuarios y servicios]
  Administrador --> Resolver[Resolver inconformidades]
  Administrador --> Reportes[Consultar y exportar reportes]
  Administrador --> Auditoría[Consultar bitácora y respaldo]
  Sistema[Sistema] --> Notificaciones[Crear notificaciones]
  Sistema --> Recuperación[Emitir código temporal en desarrollo]
```

## Relaciones y reglas principales

* Una cotización tiene una a diez etapas y puede producir como máximo un contrato.
* Un contrato contiene etapas ordenadas; para aprobar una etapa se valida su estado y versión bajo bloqueo transaccional.
* Solo cliente y profesional participantes pueden leer o enviar mensajes del contrato.
* Las calificaciones requieren contrato completado; la restricción única por autor/contrato evita duplicados.
* Pagos, cancelaciones, mensajes y auditoría se conservan como historial; el pago es ficticio y no procesa dinero real.
