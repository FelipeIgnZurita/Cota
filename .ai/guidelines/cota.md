# Cota: contexto del proyecto

Sistema de información para un estudio de arquitectura que también ejecuta obras. Lo desarrolla Felipe (estudiante de Ingeniería en Sistemas, UTN FRRo) siguiendo el Proceso Unificado. Es su primer proyecto completo: **explicá qué hace cada cambio y por qué**, trabajá en pasos chicos y no hagas commits ni push sin que te lo pida.

La documentación de análisis y diseño (minutas, glosario, reglas de negocio, requerimientos, casos de uso, visión, modelo de dominio, DER y ADR-01) está en Google Drive, carpeta "Trabajo chelo". Si algo de este archivo contradice esos documentos, preguntá.

## Usuarios

- Dos socios con partes iguales: **Marce** (también le dicen Chelo o Caio; es el papá de Felipe) y **Lucho** (también Pela o Luciano; su pareja cuenta como él).
- Cada socio tiene su propio usuario. **No hay registro público**: los usuarios se crean con un seeder.
- En el código, "socio" es el modelo `User` de Laravel (tabla `users`, con una columna extra `apodo`). Las FK `socio_id` apuntan a `users.id`. No hay una tabla `socios` aparte.
- La interfaz está en español rioplatense (voseo).

## Qué hace el sistema

Presupuestos por obra organizados en rubros y líneas, cobros al cliente y pagos por obra, lo que falta cobrar, estados de la obra y reparto 50/50 de la ganancia entre los socios. No maneja dólares: todo es en pesos.

## Glosario mínimo

- **Obra:** trabajo para un cliente. Tiene presupuestos y movimientos.
- **Presupuesto:** se versiona: cada versión es una fila nueva con el mismo `numero`, y solo una es `vigente`.
- **Rubro:** agrupa las líneas de un trabajo (por ejemplo, "Pintura - contratista Matías"). Tiene descripción. El cliente ve el rubro, la descripción y el precio, nunca las líneas.
- **Ítem (línea):** tipo (mano de obra o material), descripción, unidad, cantidad, precio unitario, contratista (solo para mano de obra) y `bonificado`.
- **Ítem frecuente:** catálogo para reutilizar ítems, sin precio fijo.
- **Movimiento:** un cobro o un pago. Medio: transferencia o efectivo. Siempre lo registra el socio que puso o recibió la plata (el de la sesión). Los pagos no tienen tipo; se describen con concepto y detalle.
- **Anticipo:** porcentaje del precio que se cobra al inicio. El movimiento correspondiente tiene `es_adelanto = true`.
- **Reparto:** cálculo de cuánto le tiene que pasar un socio al otro al cerrar la obra.

## Estados

**Obra:** Presupuestando → Presupuestada ⇄ En negociación → Aceptada → En obra → Ajuste de cuentas → Terminada.
- Pasa a Rechazada desde Presupuestada o En negociación.
- Pasa a Cancelada desde En obra. Reactivarla la lleva a En negociación.
- Ajuste de cuentas: ya se cobró la certificación final, pero el reparto entre los socios todavía no está saldado.
- Solo se pueden registrar pagos en una obra Aceptada, En obra o en Ajuste de cuentas. En una obra Terminada, no.

**Presupuesto:** Borrador → En revisión → Aprobado.
- RN-26: cualquier socio puede continuar un borrador, lo haya empezado él o el otro. Los cambios se guardan solos.
- Enviar a revisión cuenta como la aprobación de quien lo envía.
- RN-24: solo se emite al cliente cuando los dos socios aprobaron la misma versión (dos filas en `aprobaciones`).
- RN-25: cualquier cambio anula las aprobaciones anteriores. Quien hizo el cambio queda como aprobador y el otro tiene que volver a revisarlo.

## Cálculos

Los resultados de estos cálculos **no se guardan**: se calculan con consultas. La excepción es `reparto`, que guarda el resultado en el momento de saldar.

- Subtotal de la línea = cantidad × precio unitario.
- Costo del rubro = suma de los subtotales de las líneas no bonificadas, desglosado en materiales y mano de obra.
- Precio = costo × (1 + % de beneficio).
- Anticipo = precio × % de anticipo.
- Avance = (cobrado − adelanto) ÷ (precio − adelanto).
- Neto de cada socio = lo que cobró − lo que pagó.
- Ganancia = suma de los netos de los dos socios.
- Compensación = neto del socio − ganancia ÷ 2, redondeada a pesos enteros. En pantalla se muestra como "Lucho tiene que pasarle a Chelo $X".

## Modelo de datos

| Tabla | Columnas |
|---|---|
| `users` | Las del kit + `apodo` |
| `clientes` | `nombre`, `contacto`, `cuit` (nullable) |
| `obras` | `cliente_id`, `direccion`, `estado` (enum), `tiempo_estimado_dias`, `fecha_alta` |
| `presupuestos` | `obra_id`, `numero`, `version`, `vigente`, `estado` (enum), `fecha`, `porc_beneficio`, `porc_anticipo`, `con_iva`, `validez_dias`, `notas`, `modificado_por` (FK users), `modificado_en` |
| `aprobaciones` | PK compuesta (`presupuesto_id`, `socio_id`), `fecha` |
| `rubros` | `presupuesto_id`, `orden`, `nombre`, `descripcion` |
| `items` | `rubro_id`, `item_frecuente_id` (nullable), `contratista_id` (nullable), `tipo`, `descripcion`, `unidad`, `cantidad`, `precio_unitario`, `bonificado` |
| `items_frecuentes` | `nombre`, `unidad` |
| `contratistas` | `nombre` (tabla propia para evitar duplicados mal escritos) |
| `movimientos` | Cobros y pagos en una sola tabla: `obra_id`, `socio_id`, `tipo` (cobro o pago), `fecha`, `monto` (siempre positivo; el signo lo da el tipo), `medio`, `concepto`, `detalle`, `es_adelanto` |
| `repartos` | `obra_id` (único), `ganancia`, `monto_a_pasar`, `socio_paga_id` (nullable), `fecha_saldado` |

Las tablas van en plural en español. El pluralizador de Laravel es inglés: si el nombre que genera no coincide, definí `$table` en el modelo (por ejemplo, `Aprobacion` → `aprobaciones`, `ItemFrecuente` → `items_frecuentes`).

## Reglas técnicas

- **Montos en `DECIMAL(14,2)`, nunca float.** En Eloquent, cast `decimal:2`: llegan como string. Para las cuentas en PHP, usá `Brick\Math\BigDecimal`, que ya está entre las dependencias de Laravel; no uses operaciones con float.
- Los cálculos oficiales se hacen en el servidor. En React, la vista previa mientras se escribe se calcula en **centavos enteros**.
- Formato argentino: `Intl.NumberFormat('es-AR')` para montos y fechas `dd/mm/aaaa`.
- Controladores finos. La lógica de negocio (cálculos, reparto, aprobaciones, transiciones de estado) va en clases de servicio en `app/Services/`, con tests en Pest.
- Estados como enums de PHP (backed enums), con un método que valide las transiciones.
- Frontend: Inertia + React 19 + TypeScript + shadcn/ui + Tailwind. Las rutas en el frontend se usan con Wayfinder, no se escriben URLs a mano. Para el celular conviene usar Drawer (Vaul) en los formularios.
- Hosting: compartido argentino, **sin Node**. En producción, SSR desactivado (`config/inertia.php`) y build con `npm run build`. Base MySQL 8. Backup diario con cron y `mysqldump`, más una copia fuera del hosting.

## Iteración actual: arquitectura ejecutable

1. ✅ Esqueleto Laravel 13 + kit React subido a GitHub. Fortify solo con reset de contraseña.
2. Login solo para los dos socios: agregar `apodo` a `users` y crear un seeder con Marce y Lucho (contraseñas desde `.env`, nunca en el código).
3. Migraciones de `clientes`, `obras` y `movimientos`.
4. Pantallas para listar y crear obras, y para registrar un pago (CU-09 simplificado).
5. Publicación en el hosting: GitHub Action que compila y sube, cron de backup y SSR desactivado.

## Pendientes de validar con los socios (no asumir)

- ¿Una línea bonificada cuenta para la ganancia?
- ¿La doble aprobación aplica también a versiones nuevas por adicionales o renegociación? Por ahora se asume que sí.
- Edición simultánea del mismo borrador: propuesta de bloqueo (avisar "Lucho está editando" y dejarlo en solo lectura).
- Alícuota de IVA, reparto provisorio, visibilidad entre socios, obra con varios presupuestos.
