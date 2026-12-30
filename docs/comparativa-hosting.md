# Comparativa de hosting para DobleClick.exe

Consulta de páginas oficiales el **1 de diciembre de 2026**. Precios en USD, promocionales, no equivalen a una cotización final: dependen de país, plazo, impuestos, método de pago y promociones vigentes. Antes de contratar, valida en el checkout el costo total y la renovación. Los proveedores cambian nombres, recursos y restricciones con frecuencia.

| Proveedor / plan | PHP y MySQL | Almacenamiento y tráfico | Precio observado | Restricciones relevantes | Seguridad / HTTPS |
|---|---|---|---|---|---|
| **Hostinger Premium** | Hosting PHP con administrador de versiones; la tabla de planes indica 10 bases de datos. El límite de almacenamiento individual de MySQL no se publica en la vista consultada. | 20 GB SSD, 3 sitios; plan con copias semanales. | $1.99/mes por 48 meses; $95.52 cobrados por adelantado. Renovación indicada: $10.99/mes por 12 meses. | Pago inicial de largo plazo; los recursos ilimitados están sujetos a uso justo. Confirmar límites de CPU, procesos y base de datos. | SSL gratuito, escaneo antimalware y herramientas de seguridad anunciadas. |
| **SiteGround StartUp** | PHP stack y MySQL optimizado incluidos. La ficha de precios no desglosa cuota por base MySQL; confirmar cantidad y tamaño permitido en Site Tools/condiciones. | 10 GB, 1 sitio y estimación de ~10,000 visitas mensuales; tráfico anunciado como no medido. | $1.99/mes en prepago de 12 meses; renovación indicada $17.99/mes. Primer periodo aproximado: $23.88 antes de impuestos. | Un sitio en StartUp; la cifra de visitas es estimada. Renovación mucho más alta que la oferta inicial. | SSL, respaldos diarios y protección de plataforma anunciados. |
| **DreamHost Web Hosting Launch** | PHP y MySQL disponibles en hosting web; la página de plan consultada no identifica un límite de tamaño por base de datos. Confirmarlo antes de publicar. | NVMe y respaldos diarios; el cuadro público extraído no mostró una cuota numérica de almacenamiento para Launch. No se debe asumir espacio ilimitado. | $2.89/mes durante el primer año; renovación $10.99/mes. La oferta multianual consultada mostraba $1.99/mes por cuatro años y renovación $7.99/mes. | Hosting compartido: recursos comunes. El plan completo se cobra por adelantado; impuestos adicionales. Email profesional tiene periodo de prueba y después costo separado. | SSL gratuito, firewall y recuperación mediante respaldo diario anunciados. |

## Fuentes oficiales

* Hostinger, [planes de web hosting](https://www.hostinger.com/web-hosting) y [tabla de precios y características](https://www.hostinger.com/pricing?plan=shared_and_cloud_grouped_new#compare-table).
* SiteGround, [planes de hosting](https://www.siteground.com/web-hosting.htm) y [comparativa de características](https://www.siteground.com/shared-hosting-features.htm).
* DreamHost, [planes de Web Hosting](https://www.dreamhost.com/hosting/web-hosting/) y [características de hosting](https://www.dreamhost.com/hosting/).

## Recomendación para este proyecto

Los tres ofrecen PHP, MySQL y SSL necesarios para una demostración. Hostinger publica la cuota más clara de bases de datos y más espacio en el plan observado, pero requiere prepago de 48 meses. SiteGround publica el límite de almacenamiento y respaldos diarios, con mayor costo de renovación y plan StartUp para un solo sitio. DreamHost declara respaldos diarios y SSL, pero conviene confirmar por escrito el espacio y cuota MySQL de Launch antes de elegirlo.

Para una tarea escolar de poco tráfico, el plan más económico puede bastar si admite la versión PHP soportada que se vaya a usar, PDO MySQL, `mbstring`, XML/DOM, Fileinfo, carga de archivos, importación de SQL y cron/backups. La aplicación es compatible con PHP 7.3.10 por el servidor local heredado, pero PHP 7.3 está fuera de soporte: en hosting público se debe usar una versión de PHP mantenida, probar la aplicación y no solicitar PHP obsoleto. No contratar una oferta basándose solo en su precio mensual promocional.
