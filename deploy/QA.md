# QA: como comprobar cada regla de negocio

## Pruebas automaticas (backend)
# 1) crear la base de pruebas (una sola vez)
docker compose exec db mariadb -uroot -prootsecret -e "CREATE DATABASE IF NOT EXISTS proyecto_test; GRANT ALL ON proyecto_test.* TO 'proyecto'@'%'; FLUSH PRIVILEGES;"
# 2) correr
docker compose exec backend php artisan test
Las pruebas usan SOLO la base proyecto_test (no tocan tus datos de desarrollo).

## Comprobacion manual (web)
| Regla | Como verificarla |
|---|---|
| RN01 | Entra como cliente y abre /gestor: te regresa a /panel. Sin sesion, /panel te manda a /login. |
| RN02 | Registra dos cuentas con el mismo correo: la segunda dice "Ese correo ya esta registrado". |
| RN03 | Gestor > Clientes > Registrar cliente. En Auditoria aparece "Cliente registrado por el gestor". |
| RN04 | Con el cliente B abre la URL /proyectos/ID de un proyecto del cliente A: "No encontramos este proyecto". |
| RN05 | Solicitar proyecto sin tecnologia, estimado o contacto: el formulario marca el error. |
| RN06 | Cambia el tipo de software: se marcan tecnologias "Sugeridas" con su razon; puedes quitarlas. |
| RN07 | En el detalle, cambia la divisa; queda en Auditoria. Tras aceptar la cotizacion ya no deja. |
| RN08 | Gestor > Proyectos: filtra por pais/tecnologia/estado. Pestana Resumen. |
| RN09 | Como gestor intenta cambiar a "Entregado" por la API: 422. El flujo solo avanza en orden. |
| RN10-RN11 | El cliente no ve la opcion de cotizar; su estimado aparece como "Estimado del cliente" (referencia). |
| RN12 | Base 10,000 MXN + 10% extra, tasa USD 0.055: total 701.80 USD. |
| RN13 | Agregar un extra sin justificacion: error. El cliente ve el extra y su justificacion. |
| RN14 | Cliente rechaza: el gestor puede cotizar de nuevo (pide motivo) o cerrar como rechazado. |
| RN15-RN17 | Sin aceptar no se registra anticipo; sin anticipo no se pueden crear etapas. |
| RN18 | Con una etapa pendiente, la revision de calidad / pago final no esta disponible. |
| RN19 | "Entregar proyecto" solo aparece con el proyecto en "Pagado". |
| RN20 | Detalle > Costos y pagos: total, anticipos, facturado y por cobrar. |
| RN21-RN22 | El cliente ve etapas y avance sin controles de edicion. |
| RN23 | Extra durante el desarrollo: pide justificacion y sube el total. |
| RN24-RN26 | Gestor > Divisas: cambia una tasa; las cotizaciones anteriores conservan la suya. Historial visible. |
| RN27 | Detalle > Precios por pais: cambia el pais y ve el desglose en esa divisa. |
| RN28-RN29 | Solo el cliente ve "Publicar proyecto" (y solo "Entregado"). /vitrina no muestra costos ni contacto. |
| RN30 | Gestor > Auditoria > Registro. No hay editar/borrar; solo "Corregir" (agrega otro registro). |
| RN31 | `docker compose exec backend php artisan reports:generate --force` y revisa Auditoria > Reportes. |
| RN32 | Un cliente que llama /api/gestor/reports recibe 403. |

## Pendientes de la documentacion
El cronograma cita RN33-RN37 pero las reglas llegan hasta RN32: definir o quitar esas referencias.
