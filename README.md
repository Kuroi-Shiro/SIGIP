# SIGIP – Sistema de Gestión de Inventario y Pedidos para Spacio Muebles

**Integrantes:**

- [23410291 - Jorge Abdiel Hernández Ponce]
- [23410283 - Daniel Omar Soto Jiménez]
- [23410295 - Omar Gerardo López Alvarado]

**URL pública:** https://sigip.duckdns.org

| Rol | Correo | Contraseña |
| --- | --- | --- |
| Administrador | admin@sigip.com | password1237 |
| Empleado | usuario@sigip.com | password1237 |

**Documentación interactiva de la API:** `/docs/api` (iniciar sesión como Administrador).

**Especificación OpenAPI:** [`codigo/docs/api/openapi.json`](codigo/docs/api/openapi.json).

---

## 1. Idea general

SIGIP (Sistema de Gestión de Inventario y Pedidos) es una aplicación web dirigida al dueño del negocio y al personal de ventas y almacén. SIGIP facilita el acceso al catálogo de productos, al registro de proveedores, a los movimientos de entrada y salida y al registro de pedidos, además cuenta un dashboard que muestra datos y estadísticas relevantes para el administrador del negocio. El propósito de SIGIP es ayudar a que negocios pequeños empiecen a digitalizarse, dejando atrás los registros manuales en hojas o cuadernos, o incluso aquellos que lo hacen digitalmente, pero sin conexión entre todas estas áreas. De esta manera, los negocios se verán beneficiados a la hora de reducir errores humanos y evitar pérdidas de información, logrando una gestión y funcionamiento del negocio más eficiente.

## 2. Descripción de entidades o módulos

| Entidad / Módulo | Descripción |
| --- | --- |
| **Usuarios** | Administra las cuentas del sistema y el rol (Administrador o Empleado). |
| **Categorías** | Clasifica los productos del catálogo (Salas, Recámaras, Comedores, etc). |
| **Productos** | Catálogo de artículos con código, nombre, descripción, categoría, precio, stock actual y stock mínimo. |
| **Proveedores** | Registro de los proveedores y de sus productos. |
| **Movimientos** | Registra entradas y salidas de los productos. |
| **Entregas** | Información de las entregas a realizar o ya realizadas |

Los módulos se relacionan así: un **Producto** pertenece a una **Categoría** y puede ser suministrado por uno o más **Proveedores**; cada **Movimiento de Inventario** y cada **Entrega** hace referencia a **Productos** y quedan asociados al **Usuario** que los generó.

## 3. Tipos de usuario (roles)

- **Administrador:** gestiona usuarios y roles, el catálogo de productos, los proveedores, revisa el historial completo de movimientos, ve el dashboard y genera los reportes del sistema.
- **Empleado:** consulta el catálogo, registra entradas y salidas, registra entregas y su estado. No tiene acceso a la gestión de usuarios y solo puede generar reportes de sus propias entregas.

## 4. Servicios web

1. **Consulta pública de catálogo (JSON):** muestra el listado de productos disponibles (nombre, descripción, categoría, precio, existencia) en formato JSON, para ser usado en una aplicación web dirigida al cliente.
2. **Consulta de estado de pedido (JSON):** muestra la información de una entrega en específico, para ser usado como reporte o para darle información al empleado que realizara la entrega.

## 5. Procesos automáticos

1. **Alertas automáticas de stock bajo:** cuando la existencia de un producto llega a su stock mínimo o se agota, el sistema genera automáticamente una notificación (correo electrónico) para el Administrador.
2. **Alertas automáticas de pedidos no completados (RF-42):** cuando una entrega lleva 30 días o más desde su registro y permanece en estado `pendiente`, una tarea programada revisa su situación y envía un correo a los administradores activos.

## 6. Requerimientos funcionales

| ID | Módulo | Nombre | Rol | Descripción del requerimiento | Prioridad | Estado |
| --- | --- | --- | --- | --- | --- | --- |
| **RF-01** | Usuarios | Autenticar usuario | Sistema | El sistema solo dará acceso mediante correo y contraseña, limita lo que cada usuario puede ver según su rol. | Imprescindible | Implementado |
| **RF-02** | Usuarios | Registrar usuario | Administrador | El sistema permitirá registrar nuevos usuarios asignándoles el rol de Administrador o Empleado. | Imprescindible | Implementado |
| **RF-03** | Usuarios | Eliminar usuario | Administrador | El sistema permitirá eliminar otros usuarios sin movimientos ni entregas asociados, revocando su acceso al sistema. | Imprescindible | Implementado |
| **RF-04** | Usuarios | Modificar usuario | Administrador | El sistema permitirá modificar los datos de un usuario y su rol. | Imprescindible | Implementado |
| **RF-05** | Usuarios | Archivar usuario | Administrador | El sistema permitirá archivar a un usuario, deshabilitando el acceso del usuario al sistema y ocultándolo de registros y listas. | Imprescindible | Implementado |
| **RF-06** | Usuarios | Consultar usuario | Administrador | El sistema permitirá consultar un usuario según su nombre, rol y otros datos | Imprescindible | Implementado |
| **RF-07** | Productos | Registrar producto | Administrador | El sistema permitirá registrar un producto con código, nombre, descripción, categoría, precio, stock, stock mínimo e imagen. | Imprescindible | Implementado |
| **RF-08** | Productos | Eliminar producto | Administrador | El sistema permitirá eliminar productos sin movimientos ni entregas asociados, conservando los proveedores y el historial del inventario. | Imprescindible | Implementado |
| **RF-09** | Productos | Modificar producto | Administrador | El sistema permitirá modificar los datos de un producto. | Imprescindible | Implementado |
| **RF-10** | Productos | Archivar producto | Administrador | El sistema permitirá archivar un producto, ocultándolo de listas, registros y de ser usable por los Empleados. | Imprescindible | Implementado |
| **RF-11** | Productos | Consultar producto | Administrador, Empleado | El sistema permitirá consultar y filtrar productos según sus datos | Imprescindible | Implementado |
| **RF-12** | Productos | Consultar catálogo | Administrador, Empleado | El sistema permitirá buscar o filtrar productos por nombre o categoría | Imprescindible | Implementado |
| **RF-13** | Productos | Actualizar catálogo | Administrador, Empleado | El sistema permitirá actualizar el catálogo para reflejar cambios recientes | Imprescindible | Implementado |
| **RF-14** | Productos | Modificar catálogo | Administrador | El sistema permitirá modificar el catálogo y los productos visibles en él. | Imprescindible | Implementado |
| **RF-15** | Proveedores | Registrar proveedor | Administrador | El sistema permitirá registrar los datos de contacto de un proveedor y sus productos. | Imprescindible | Implementado |
| **RF-16** | Proveedores | Eliminar proveedor | Administrador | El sistema permitirá eliminar proveedores y sus asociaciones con productos, sin eliminar los productos ni modificar sus existencias. | Imprescindible | Implementado |
| **RF-17** | Proveedores | Modificar proveedor | Administrador | El sistema permitirá modificar los datos de un proveedor. | Imprescindible | Implementado |
| **RF-18** | Proveedores | Archivar proveedor | Administrador | El sistema permitirá archivar un proveedor, ocultándolo de listas, registros y de ser usable por los Empleados. | Imprescindible | Implementado |
| **RF-19** | Proveedores | Consultar proveedor | Administrador | El sistema permitirá consultar y filtrar proveedores según sus datos o productos | Imprescindible | Implementado |
| **RF-20** | Movimientos | Registrar entrada de mercancía | Administrador, Empleado | El sistema permitirá registrar una entrada de mercancía y actualiza el inventario actual automáticamente. | Imprescindible | Implementado |
| **RF-21** | Movimientos | Registrar salida de mercancía | Administrador, Empleado | El sistema permitirá marcar una salida de mercancía y actualizar el inventario actual automáticamente | Imprescindible | Implementado |
| **RF-22** | Movimientos | Cancelar entrada de mercancía | Administrador | El sistema permitirá cancelar una entrada de mercancía y actualizar el inventario actual automáticamente | Imprescindible | Implementado |
| **RF-23** | Movimientos | Cancelar salida de mercancía | Administrador | El sistema permitirá cancelar una salida de mercancía y actualizar el inventario actual automáticamente | Imprescindible | Implementado |
| **RF-24** | Movimientos | Modificar entrada de mercancía | Administrador | El sistema permitirá modificar una entrada de mercancía y actualizar el inventario actual automáticamente | Imprescindible | Implementado |
| **RF-25** | Movimientos | Modificar salida de mercancía | Administrador | El sistema permitirá modificar una salida de mercancía y actualizar el inventario actual automáticamente | Imprescindible | Implementado |
| **RF-26** | Movimientos | Consultar entrada de mercancía | Administrador, Empleado | El sistema permitirá consultar las entradas de mercancía y filtrarlas según sus datos | Imprescindible | Implementado |
| **RF-27** | Movimientos | Consultar salida de mercancía | Administrador, Empleado | El sistema permitirá consultar las salidas de mercancía y filtrarlas según sus datos | Imprescindible | Implementado |
| **RF-28** | Entregas | Crear entrega | Administrador, Empleado | El sistema permitirá crear una entrega, seleccionando productos, cantidades, destino, cliente y estado. | Imprescindible | Implementado |
| **RF-29** | Entregas | Modificar entrega | Administrador, Empleado | El sistema permitirá actualizar la información y el estado de una entrega | Imprescindible | Implementado |
| **RF-30** | Entregas | Eliminar entrega | Administrador | El sistema permitirá eliminar una entrega ya registrada | Imprescindible | Implementado |
| **RF-31** | Entregas | Consultar entrega | Administrador, Empleado | El sistema permitirá consultar una entrega ya registrada según sus datos | Imprescindible | Implementado |
| **RF-32** | Entregas | Validar disponibilidad de stock | Sistema | El sistema impedirá crear una entrega si no hay suficiente inventario del producto a entregar | Imprescindible | Implementado |
| **RF-33** | Dashboard | Visualizar dashboard | Administrador | El sistema mostrará información y estadísticas elegidas por el Administrador entre varias opciones disponibles. | Imprescindible | Implementado |
| **RF-34** | Categorías | Crear categoría | Administrador | El sistema permitirá crear una categoría para ser asignada a los productos | Imprescindible | Implementado |
| **RF-35** | Categorías | Modificar categoría | Administrador | El sistema permitirá modificar una categoría y actualizar automáticamente el sistema con los cambios. | Imprescindible | Implementado |
| **RF-36** | Categorías | Archivar categoría | Administrador | El sistema permitirá archivar una categoria, deshabilitándola de ser usada por el Empleado y ocultándola a la vista | Imprescindible | Implementado |
| **RF-37** | Categorías | Eliminar categoría | Administrador | El sistema permitirá eliminar una categoría y y actualizar automáticamente el sistema con los cambios. | Imprescindible | Implementado |
| **RF-38** | Categorías | Consultar categoría | Administrador | El sistema permitirá consultar una categoría y mostrar sus datos | Imprescindible | Implementado |
| **RF-39** | Reportes | Generar catalogo | Sistema, Administrador | El sistema permitirá generar un catálogo en formato PDF descargable | Imprescindible | Implementado |
| **RF-40** | Reportes | Generar reporte de entrega | Sistema, Administrador, Empleado | El sistema permitirá generar un reporte de una o varias entregas en específico en formato PDF descargable | Imprescindible | Implementado |
| **RF-41** | Alertas | Alertar stock mínimo | Sistema | El sistema mandará un correo al administrador cuando un producto se encuentre en su stock mínimo. | Imprescindible | Implementado |
| **RF-42** | Alertas | Alerta pedido no completado | Sistema | El sistema mandará un correo al administrador cuando un pedido lleve 30 dias en estado Pendiente. | Imprescindible | Implementado |

## Actualización:

Cambiamos la generacion automática de reportes por otro proceso automático gracias a la corrección del profesor. El nuevo proceso automático será una alerta automática cuando un pedido siga estando en estado Pendiente a los 30 días desde que se generó. Esto con el proposito de avisar al administrador para que pueda revisar si el pedido no se marcó como Completado o Cancelado por error, o si no se ha realizado su entrega por alguna razón.

## Cambios respecto a la propuesta

| Cambio | Justificación | RF afectados |
| --- | --- | --- |
| El reporte periódico se reemplazó por una alerta de pedidos pendientes a los 30 días. | Corrección del profesor; permite revisar pedidos que quedaron sin completar. | RF-42 |
| El catálogo y el reporte de entregas se generan en PDF. | El PDF es el formato descargable más simple para el usuario. | RF-39, RF-40 |
| El Administrador elige qué productos son visibles en el catálogo. | Se agregó la columna `visible_catalogo` en `productos`. | RF-14, RF-39 |
| La clave primaria de `usuarios` se llama `usuario_id`. | Se mantuvo el nombre definido en las migraciones. | RF-01 a RF-06 |
| Solo el Administrador puede modificar y cancelar movimientos | Se protege el inventario de cambios erroneos hechos por empleados | RF-22, RF-23, RF-24, RF-25 |
| Solo el Administrador consulta categorías | Los empleados solo usan la categoría al ver productos | RF-38 |
| Se guarda por usuario qué estadísticas del dashboard quiere ver. | Permite que cada Administrador elija sus estadísticas. Se agregó la columna `dashboard_estadisticas` en `usuarios`. | RF-33 |
| Se recuperó la eliminación de usuarios, productos y proveedores con restricciones de seguridad. | Inicialmente se había descartado para conservar la información del negocio. Ahora se permite eliminar registros elegibles, con confirmación y restricciones que protegen el historial, la cuenta propia del Administrador y los productos asociados. Se conserva el archivado como alternativa. | RF-03, RF-05, RF-08, RF-16 |

## Criterios de Aceptación

#### RF-01 – Autenticar usuario

**Escenario A: Flujo de Éxito**
Dado que el usuario ingresó un correo y una contraseña registrados, cuando presione el botón «Iniciar sesión», entonces el sistema le dará acceso y solo mostrará las secciones permitidas para su rol.

**Escenario B: Flujo de Validación o Excepción**
- Dado que el usuario ingresó un correo o una contraseña incorrectos, cuando presione el botón «Iniciar sesión», entonces el sistema no le dará acceso y mostrará el mensaje: «Correo o contraseña incorrectos».
- Dado que un Empleado intenta entrar a una sección exclusiva del Administrador, cuando solicite esa sección, entonces el sistema le negará el acceso y mostrará el mensaje: «No cuenta con permisos para acceder a esta sección».

#### RF-02 – Registrar usuario

**Escenario A: Flujo de Éxito**
Dado que el Administrador ingresó nombre, correo, contraseña y rol válidos, cuando presione el botón «Guardar», entonces el sistema registrará al usuario con el rol asignado y mostrará un mensaje de confirmación.

**Escenario B: Flujo de Validación o Excepción**
- Dado que el correo ingresado ya pertenece a otro usuario, cuando presione el botón «Guardar», entonces el sistema no guardará la información y mostrará el mensaje: «El correo ya se encuentra registrado».
- Dado que falta algún dato obligatorio, cuando presione el botón «Guardar», entonces el sistema no guardará la información y mostrará un mensaje indicando los campos faltantes.

#### RF-03 – Eliminar usuario

**Escenario A: Flujo de Éxito**
Dado que el Administrador seleccionó otro usuario existente sin movimientos ni entregas asociados, cuando confirme su eliminación, entonces el sistema eliminará definitivamente al usuario, revocará sus tokens de acceso, eliminará sus sesiones y solicitudes de recuperación de contraseña almacenadas en la base de datos y mostrará un mensaje de confirmación. El usuario eliminado ya no podrá acceder con esa cuenta.

**Escenario B: Flujo de Validación o Excepción**
- Dado que un Empleado intenta eliminar un usuario, cuando realice la acción, entonces el sistema no la permitirá y mostrará el mensaje: «No cuenta con permisos para realizar esta acción».
- Dado que el Administrador intenta eliminar su propia cuenta, entonces el sistema rechazará la acción.
- Dado que el usuario tiene movimientos o entregas asociados, sin importar su estado, entonces el sistema impedirá su eliminación y recomendará archivarlo para conservar el historial.
- Dado que ocurre un error de base de datos durante la eliminación, entonces el sistema conservará al usuario y sus registros de acceso mediante la reversión de la transacción y mostrará un mensaje de error.

#### RF-04 – Modificar usuario

**Escenario A: Flujo de Éxito**
Dado que el Administrador modificó los datos o el rol de un usuario con valores válidos, cuando presione el botón «Guardar», entonces el sistema actualizará la información y el nuevo rol se aplicará en el siguiente inicio de sesión del usuario.

**Escenario B: Flujo de Validación o Excepción**
Dado que el correo ingresado ya pertenece a otro usuario, cuando presione el botón «Guardar», entonces el sistema no guardará los cambios y mostrará el mensaje: «El correo ya se encuentra registrado».

#### RF-05 – Archivar usuario

**Escenario A: Flujo de Éxito**
Dado que el Administrador seleccionó otro usuario activo, cuando lo archive, entonces el sistema deshabilitará su acceso y lo ocultará de los registros y listas correspondientes, conservando su historial.

**Escenario B: Flujo de Validación o Excepción**
- Dado que un usuario está archivado, cuando intente iniciar sesión, entonces el sistema no le dará acceso y mostrará el mensaje: «Su cuenta se encuentra deshabilitada».
- Dado que el Administrador intenta archivar su propia cuenta, entonces el sistema rechazará la acción.

#### RF-06 – Consultar usuario

**Escenario A: Flujo de Éxito**
Dado que el Administrador ingresó un nombre, rol u otro dato de búsqueda, cuando realice la consulta, entonces el sistema mostrará la lista de usuarios que coincidan con los datos ingresados.

**Escenario B: Flujo de Validación o Excepción**
Dado que ningún usuario coincide con los datos ingresados, cuando realice la consulta, entonces el sistema mostrará el mensaje: «No se encontraron resultados».

#### RF-07 – Registrar producto

**Escenario A: Flujo de Éxito**
Dado que el Administrador ingresó código, nombre, descripción, categoría, precio, stock, stock mínimo e imagen válidos, cuando presione el botón «Guardar», entonces el sistema registrará el producto y mostrará un mensaje de confirmación.

**Escenario B: Flujo de Validación o Excepción**
- Dado que el código ingresado ya pertenece a otro producto, cuando presione el botón «Guardar», entonces el sistema no guardará la información y mostrará el mensaje: «El código ya se encuentra registrado».
- Dado que falta algún dato obligatorio o que el precio, el stock o el stock mínimo tienen un valor negativo, cuando presione el botón «Guardar», entonces el sistema no guardará la información y mostrará un mensaje indicando los campos con error.

#### RF-08 – Eliminar producto

**Escenario A: Flujo de Éxito**
Dado que el Administrador seleccionó un producto existente sin movimientos ni entregas asociados, cuando confirme su eliminación definitiva, entonces el sistema eliminará el producto, sus existencias registradas y sus asociaciones con proveedores, sin eliminar a dichos proveedores. Si el producto tiene una imagen almacenada localmente, el sistema intentará eliminarla después de eliminar el registro. Se mostrará un mensaje de confirmación.

**Escenario B: Flujo de Validación o Excepción**
- Dado que un Empleado intenta eliminar un producto, cuando realice la acción, entonces el sistema no la permitirá y mostrará el mensaje: «No cuenta con permisos para realizar esta acción».
- Dado que el producto tiene movimientos o entregas asociados, sin importar su estado, entonces el sistema impedirá su eliminación, conservará su imagen y recomendará archivarlo.
- Dado que la base de datos impide eliminar el producto, entonces el sistema mostrará un mensaje de error y no eliminará su imagen.
- Dado que se eliminó el producto pero no fue posible eliminar su imagen local del almacenamiento, entonces el sistema mostrará una advertencia. Las imágenes externas no se eliminan del disco local.

#### RF-09 – Modificar producto

**Escenario A: Flujo de Éxito**
Dado que el Administrador modificó los datos de un producto con valores válidos, cuando presione el botón «Guardar», entonces el sistema actualizará la información del producto y mostrará un mensaje de confirmación.

**Escenario B: Flujo de Validación o Excepción**
Dado que el código ingresado ya pertenece a otro producto o que el precio, el stock o el stock mínimo tienen un valor negativo, cuando presione el botón «Guardar», entonces el sistema no guardará los cambios y mostrará un mensaje indicando los campos con error.

#### RF-10 – Archivar producto

**Escenario A: Flujo de Éxito**
Dado que el Administrador seleccionó un producto activo, cuando lo archive, entonces el sistema lo ocultará de listas y registros y ya no podrá ser usado por los Empleados.

**Escenario B: Flujo de Validación o Excepción**
Dado que un producto está archivado, cuando un Empleado registre un movimiento o una entrega, entonces el sistema no mostrará ese producto como opción disponible.

#### RF-11 – Consultar producto

**Escenario A: Flujo de Éxito**
Dado que el usuario ingresó uno o varios filtros de búsqueda (código, nombre, categoría, etc.), cuando realice la consulta, entonces el sistema mostrará los productos que coincidan con los filtros.

**Escenario B: Flujo de Validación o Excepción**
Dado que ningún producto coincide con los filtros ingresados, cuando realice la consulta, entonces el sistema mostrará el mensaje: «No se encontraron resultados».

#### RF-12 – Consultar catálogo

**Escenario A: Flujo de Éxito**
Dado que el usuario ingresó un nombre o seleccionó una categoría, cuando realice la búsqueda, entonces el sistema mostrará los productos del catálogo que coincidan.

**Escenario B: Flujo de Validación o Excepción**
Dado que ningún producto del catálogo coincide con el nombre o la categoría indicados, cuando realice la búsqueda, entonces el sistema mostrará el mensaje: «No se encontraron resultados».

#### RF-13 – Actualizar catálogo

**Escenario A: Flujo de Éxito**
Dado que se registraron o modificaron productos recientemente, cuando el usuario actualice el catálogo, entonces el sistema mostrará la información más reciente de los productos.

**Escenario B: Flujo de Validación o Excepción**
Dado que un producto fue archivado, cuando el usuario actualice el catálogo, entonces el sistema ya no mostrará ese producto en el catálogo.

#### RF-14 – Modificar catálogo

**Escenario A: Flujo de Éxito**
Dado que el Administrador seleccionó los productos que serán visibles en el catálogo, cuando presione el botón «Guardar», entonces el sistema actualizará el catálogo y solo mostrará los productos seleccionados.

**Escenario B: Flujo de Validación o Excepción**
Dado que un Empleado intenta modificar el catálogo, cuando realice la acción, entonces el sistema no la permitirá y mostrará el mensaje: «No cuenta con permisos para realizar esta acción».

#### RF-15 – Registrar proveedor

**Escenario A: Flujo de Éxito**
Dado que el Administrador ingresó los datos de contacto del proveedor y sus productos de forma válida, cuando presione el botón «Guardar», entonces el sistema registrará al proveedor y mostrará un mensaje de confirmación.

**Escenario B: Flujo de Validación o Excepción**
Dado que falta algún dato obligatorio, cuando presione el botón «Guardar», entonces el sistema no guardará la información y mostrará un mensaje indicando los campos faltantes.

#### RF-16 – Eliminar proveedor

**Escenario A: Flujo de Éxito**
Dado que el Administrador seleccionó un proveedor existente, cuando confirme su eliminación definitiva, entonces el sistema eliminará al proveedor y sus asociaciones con productos mediante una transacción, conservará los productos, sus existencias y sus asociaciones con otros proveedores, y mostrará un mensaje de confirmación.

**Escenario B: Flujo de Validación o Excepción**
- Dado que un Empleado intenta eliminar un proveedor, cuando realice la acción, entonces el sistema no la permitirá y mostrará el mensaje: «No cuenta con permisos para realizar esta acción».
- Dado que ocurre un error de base de datos durante la eliminación, entonces el sistema revertirá la transacción, conservará al proveedor y sus asociaciones y mostrará un mensaje de error.

#### RF-17 – Modificar proveedor

**Escenario A: Flujo de Éxito**
Dado que el Administrador modificó los datos de un proveedor con valores válidos, cuando presione el botón «Guardar», entonces el sistema actualizará la información y mostrará un mensaje de confirmación.

**Escenario B: Flujo de Validación o Excepción**
Dado que el Administrador dejó vacío algún dato obligatorio, cuando presione el botón «Guardar», entonces el sistema no guardará los cambios y mostrará un mensaje indicando los campos faltantes.

#### RF-18 – Archivar proveedor

**Escenario A: Flujo de Éxito**
Dado que el Administrador seleccionó un proveedor activo, cuando lo archive, entonces el sistema lo ocultará de listas y registros y ya no podrá ser usado por los Empleados.

**Escenario B: Flujo de Validación o Excepción**
Dado que un proveedor está archivado, cuando un Empleado necesite seleccionar un proveedor, entonces el sistema no mostrará al proveedor archivado como opción disponible.

#### RF-19 – Consultar proveedor

**Escenario A: Flujo de Éxito**
Dado que el Administrador ingresó uno o varios filtros (datos del proveedor o producto), cuando realice la consulta, entonces el sistema mostrará los proveedores que coincidan con los filtros.

**Escenario B: Flujo de Validación o Excepción**
Dado que ningún proveedor coincide con los filtros ingresados, cuando realice la consulta, entonces el sistema mostrará el mensaje: «No se encontraron resultados».

#### RF-20 – Registrar entrada de mercancía

**Escenario A: Flujo de Éxito**
Dado que el usuario seleccionó un producto e ingresó una cantidad válida, cuando presione el botón «Guardar», entonces el sistema registrará la entrada, sumará la cantidad al stock actual del producto y la asociará al usuario que la generó.

**Escenario B: Flujo de Validación o Excepción**
Dado que la cantidad ingresada es cero, negativa o está vacía, cuando presione el botón «Guardar», entonces el sistema no registrará la entrada y mostrará el mensaje: «La cantidad debe ser mayor a cero».

#### RF-21 – Registrar salida de mercancía

**Escenario A: Flujo de Éxito**
Dado que el usuario seleccionó un producto e ingresó una cantidad menor o igual al stock actual, cuando presione el botón «Guardar», entonces el sistema registrará la salida, restará la cantidad al stock actual del producto y la asociará al usuario que la generó.

**Escenario B: Flujo de Validación o Excepción**
Dado que la cantidad ingresada es mayor al stock actual del producto, cuando presione el botón «Guardar», entonces el sistema no registrará la salida y mostrará el mensaje: «Existencia insuficiente del producto».

#### RF-22 – Cancelar entrada de mercancía

**Escenario A: Flujo de Éxito**
Dado que el usuario seleccionó una entrada activa, cuando la cancele, entonces el sistema marcará la entrada como cancelada y restará la cantidad de esa entrada al stock actual del producto.

**Escenario B: Flujo de Validación o Excepción**
Dado que el stock actual del producto es menor a la cantidad de la entrada, cuando el usuario intente cancelarla, entonces el sistema no realizará la cancelación y mostrará el mensaje: «No es posible cancelar la entrada porque la existencia quedaría negativa».

#### RF-23 – Cancelar salida de mercancía

**Escenario A: Flujo de Éxito**
Dado que el usuario seleccionó una salida activa, cuando la cancele, entonces el sistema marcará la salida como cancelada y sumará la cantidad de esa salida al stock actual del producto.

**Escenario B: Flujo de Validación o Excepción**
Dado que la salida ya fue cancelada, cuando el usuario intente cancelarla de nuevo, entonces el sistema no modificará el inventario y mostrará el mensaje: «La salida ya se encuentra cancelada».

#### RF-24 – Modificar entrada de mercancía

**Escenario A: Flujo de Éxito**
Dado que el usuario modificó los datos de una entrada con valores válidos, cuando presione el botón «Guardar», entonces el sistema actualizará la entrada y ajustará el stock actual del producto según la diferencia de cantidad.

**Escenario B: Flujo de Validación o Excepción**
Dado que la modificación dejaría el stock actual del producto en un valor negativo, cuando presione el botón «Guardar», entonces el sistema no guardará los cambios y mostrará el mensaje: «La modificación dejaría la existencia negativa».

#### RF-25 – Modificar salida de mercancía

**Escenario A: Flujo de Éxito**
Dado que el usuario modificó los datos de una salida con valores válidos, cuando presione el botón «Guardar», entonces el sistema actualizará la salida y ajustará el stock actual del producto según la diferencia de cantidad.

**Escenario B: Flujo de Validación o Excepción**
Dado que la nueva cantidad de la salida es mayor al stock disponible del producto, cuando presione el botón «Guardar», entonces el sistema no guardará los cambios y mostrará el mensaje: «Existencia insuficiente del producto».

#### RF-26 – Consultar entrada de mercancía

**Escenario A: Flujo de Éxito**
Dado que el usuario ingresó uno o varios filtros (producto, fecha, usuario, etc.), cuando realice la consulta, entonces el sistema mostrará las entradas que coincidan con los filtros.

**Escenario B: Flujo de Validación o Excepción**
Dado que ninguna entrada coincide con los filtros ingresados, cuando realice la consulta, entonces el sistema mostrará el mensaje: «No se encontraron resultados».

#### RF-27 – Consultar salida de mercancía

**Escenario A: Flujo de Éxito**
Dado que el usuario ingresó uno o varios filtros (producto, fecha, usuario, etc.), cuando realice la consulta, entonces el sistema mostrará las salidas que coincidan con los filtros.

**Escenario B: Flujo de Validación o Excepción**
Dado que ninguna salida coincide con los filtros ingresados, cuando realice la consulta, entonces el sistema mostrará el mensaje: «No se encontraron resultados».

#### RF-28 – Crear entrega

**Escenario A: Flujo de Éxito**
Dado que el usuario seleccionó productos, cantidades, destino, cliente y estado válidos, cuando presione el botón «Guardar», entonces el sistema registrará la entrega, la asociará al usuario que la generó y mostrará un mensaje de confirmación.

**Escenario B: Flujo de Validación o Excepción**
Dado que falta algún dato obligatorio de la entrega, cuando presione el botón «Guardar», entonces el sistema no guardará la información y mostrará un mensaje indicando los campos faltantes.

#### RF-29 – Modificar entrega

**Escenario A: Flujo de Éxito**
Dado que el usuario modificó la información o el estado de una entrega con valores válidos, cuando presione el botón «Guardar», entonces el sistema actualizará la entrega y mostrará un mensaje de confirmación.

**Escenario B: Flujo de Validación o Excepción**
Dado que el usuario dejó vacío algún dato obligatorio de la entrega, cuando presione el botón «Guardar», entonces el sistema no guardará los cambios y mostrará un mensaje indicando los campos faltantes.

#### RF-30 – Eliminar entrega

**Escenario A: Flujo de Éxito**
Dado que el Administrador seleccionó una entrega registrada, cuando confirme su eliminación, entonces el sistema eliminará la entrega y mostrará un mensaje de confirmación.

**Escenario B: Flujo de Validación o Excepción**
Dado que un Empleado intenta eliminar una entrega, cuando realice la acción, entonces el sistema no la permitirá y mostrará el mensaje: «No cuenta con permisos para realizar esta acción».

#### RF-31 – Consultar entrega

**Escenario A: Flujo de Éxito**
Dado que el usuario ingresó uno o varios datos de búsqueda (cliente, destino, estado, fecha, etc.), cuando realice la consulta, entonces el sistema mostrará las entregas que coincidan con los datos ingresados.

**Escenario B: Flujo de Validación o Excepción**
Dado que ninguna entrega coincide con los datos ingresados, cuando realice la consulta, entonces el sistema mostrará el mensaje: «No se encontraron resultados».

#### RF-32 – Validar disponibilidad de stock

**Escenario A: Flujo de Éxito**
Dado que la cantidad solicitada de cada producto es menor o igual a su stock actual, cuando se cree la entrega, entonces el sistema permitirá registrarla.

**Escenario B: Flujo de Validación o Excepción**
Dado que la cantidad solicitada de un producto es mayor a su stock actual, cuando se intente crear la entrega, entonces el sistema no la guardará y mostrará el mensaje: «Existencia insuficiente del producto [nombre del producto]».

#### RF-33 – Visualizar dashboard

**Escenario A: Flujo de Éxito**
Dado que el Administrador eligió una o varias de las estadísticas disponibles, cuando abra el dashboard, entonces el sistema mostrará únicamente las estadísticas elegidas con la información actualizada.

**Escenario B: Flujo de Validación o Excepción**
- Dado que un Empleado entra al dashboard, cuando solicite esa sección, entonces el sistema mostrará su vista de inicio sin las estadísticas del Administrador..
- Dado que no existen registros para la estadística elegida, cuando abra el dashboard, entonces el sistema mostrará el mensaje: «No hay datos para mostrar».

#### RF-34 – Crear categoría

**Escenario A: Flujo de Éxito**
Dado que el Administrador ingresó un nombre de categoría válido, cuando presione el botón «Guardar», entonces el sistema registrará la categoría y estará disponible para ser asignada a los productos.

**Escenario B: Flujo de Validación o Excepción**
Dado que el nombre ingresado ya existe o está vacío, cuando presione el botón «Guardar», entonces el sistema no guardará la información y mostrará un mensaje indicando el error.

#### RF-35 – Modificar categoría

**Escenario A: Flujo de Éxito**
Dado que el Administrador modificó los datos de una categoría con valores válidos, cuando presione el botón «Guardar», entonces el sistema actualizará la categoría y los cambios se reflejarán en los productos asociados.

**Escenario B: Flujo de Validación o Excepción**
Dado que el nuevo nombre ya pertenece a otra categoría o está vacío, cuando presione el botón «Guardar», entonces el sistema no guardará los cambios y mostrará un mensaje indicando el error.

#### RF-36 – Archivar categoría

**Escenario A: Flujo de Éxito**
Dado que el Administrador seleccionó una categoría activa, cuando la archive, entonces el sistema la ocultará de la vista y ya no podrá ser usada por los Empleados.

**Escenario B: Flujo de Validación o Excepción**
Dado que una categoría está archivada, cuando se consulten las categorías disponibles para asignar a un producto, entonces el sistema no mostrará la categoría archivada.

#### RF-37 – Eliminar categoría

**Escenario A: Flujo de Éxito**
Dado que el Administrador seleccionó una categoría existente, cuando confirme su eliminación, entonces el sistema eliminará la categoría, actualizará la información que dependa de ella y mostrará un mensaje de confirmación.

**Escenario B: Flujo de Validación o Excepción**
Dado que un Empleado intenta eliminar una categoría, cuando realice la acción, entonces el sistema no la permitirá y mostrará el mensaje: «No cuenta con permisos para realizar esta acción».

#### RF-38 – Consultar categoría

**Escenario A: Flujo de Éxito**
Dado que el usuario seleccionó o buscó una categoría existente, cuando realice la consulta, entonces el sistema mostrará los datos de la categoría.

**Escenario B: Flujo de Validación o Excepción**
Dado que ninguna categoría coincide con la búsqueda, cuando realice la consulta, entonces el sistema mostrará el mensaje: «No se encontraron resultados».

#### RF-39 – Generar catálogo

**Escenario A: Flujo de Éxito**
Dado que existen productos visibles en el catálogo, cuando el Administrador solicite generar el catálogo, entonces el sistema generará un archivo descargable con los productos del catálogo.

**Escenario B: Flujo de Validación o Excepción**
Dado que no hay productos visibles en el catálogo, cuando se solicite generar el catálogo, entonces el sistema no generará el archivo y mostrará el mensaje: «No hay productos disponibles para generar el catálogo».

#### RF-40 – Generar reporte de entrega

**Escenario A: Flujo de Éxito**
Dado que el usuario seleccionó una o varias entregas, cuando solicite generar el reporte, entonces el sistema generará un archivo descargable con la información de las entregas seleccionadas.

**Escenario B: Flujo de Validación o Excepción**
Dado que el usuario no seleccionó ninguna entrega, cuando solicite generar el reporte, entonces el sistema no generará el archivo y mostrará el mensaje: «Debe seleccionar al menos una entrega».

#### RF-41 – Alertar stock mínimo

**Escenario A: Flujo de Éxito**
Dado que el stock actual de un producto llegó a su stock mínimo o se agotó, cuando el sistema actualice el inventario, entonces enviará un correo al Administrador indicando el producto y su stock actual.

**Escenario B: Flujo de Validación o Excepción**
Dado que el stock actual de un producto sigue por encima de su stock mínimo, cuando el sistema actualice el inventario, entonces no enviará ningún correo al Administrador.

#### RF-42 – Alerta pedido no completado

**Escenario A: Flujo de Éxito**
Dado que una entrega lleva 30 días o más en estado Pendiente, cuando el sistema ejecute la tarea programada, entonces enviará un correo al Administrador indicando la entrega pendiente.

**Escenario B: Flujo de Validación o Excepción**
Dado que no existen entregas con 30 días o más en estado Pendiente, cuando el sistema ejecute la tarea programada, entonces no enviará ningún correo al Administrador.

## 7. Diagrama Entidad-Relación

El siguiente diagrama representa la estructura relacional para la base de datos de SIGIP.

```mermaid
erDiagram

    USUARIOS {
        bigint usuario_id PK
        varchar nombre
        varchar email UK
        timestamp email_verified_at "nullable"
        varchar password
        text two_factor_secret "nullable"
        text two_factor_recovery_codes "nullable"
        timestamp two_factor_confirmed_at "nullable"
        varchar rol
        boolean activo "default true"
        varchar remember_token "nullable"
        json dashboard_estadisticas
        timestamp created_at
        timestamp updated_at
    }

    CATEGORIAS {
        bigint id PK
        varchar nombre UK
        text descripcion "nullable"
        boolean activo "default true"
        timestamp created_at
        timestamp updated_at
    }

    PRODUCTOS {
        bigint id PK
        bigint categoria_id FK "nullable"
        varchar codigo UK
        varchar nombre
        text descripcion "nullable"
        varchar imagen "nullable"
        decimal precio "10,2"
        int stock_actual "default 0"
        int stock_minimo "default 0"
        boolean activo "default true"
        boolean visible_catalogo "default true"
        timestamp created_at
        timestamp updated_at
    }

    PROVEEDORES {
        bigint id PK
        varchar nombre
        varchar telefono "nullable"
        varchar email "nullable"
        varchar direccion "nullable"
        boolean activo "default true"
        timestamp created_at
        timestamp updated_at
    }

    PROVEEDOR_PRODUCTO {
        bigint id PK
        bigint proveedor_id FK "unico junto con producto_id"
        bigint producto_id FK
        timestamp created_at
        timestamp updated_at
    }

    MOVIMIENTOS {
        bigint id PK
        bigint producto_id FK
        bigint usuario_id FK
        enum tipo "entrada, salida"
        int cantidad
        enum estado "activo, cancelado"
        text observaciones "nullable"
        datetime fecha_movimiento
        timestamp created_at
        timestamp updated_at
    }

    ENTREGAS {
        bigint id PK
        bigint usuario_id FK
        varchar cliente
        varchar telefono_cliente "nullable"
        varchar destino
        enum estado "pendiente, completado, cancelado"
        datetime fecha_entrega "nullable"
        text observaciones "nullable"
        timestamp created_at
        timestamp updated_at
    }

    ENTREGA_PRODUCTO {
        bigint id PK
        bigint entrega_id FK "unico junto con producto_id"
        bigint producto_id FK
        int cantidad
        timestamp created_at
        timestamp updated_at
    }

    PASSKEYS {
        bigint id PK
        bigint usuario_id FK
        varchar name
        varchar credential_id UK
        json credential
        timestamp last_used_at "nullable"
        timestamp created_at
        timestamp updated_at
    }

    PERSONAL_ACCESS_TOKENS {
        bigint id PK
        varchar tokenable_type "polimorfica"
        bigint tokenable_id "polimorfica"
        text name
        varchar token UK
        text abilities "nullable"
        timestamp last_used_at "nullable"
        timestamp expires_at "nullable"
        timestamp created_at
        timestamp updated_at
    }

    SESSIONS {
        varchar id PK
        bigint user_id "nullable, sin FK"
        varchar ip_address "nullable"
        text user_agent "nullable"
        longtext payload
        int last_activity
    }

    PASSWORD_RESET_TOKENS {
        varchar email PK
        varchar token
        timestamp created_at "nullable"
    }

    CATEGORIAS |o--o{ PRODUCTOS : clasifica
    PROVEEDORES ||--o{ PROVEEDOR_PRODUCTO : suministra
    PRODUCTOS ||--o{ PROVEEDOR_PRODUCTO : "es suministrado por"
    USUARIOS ||--o{ MOVIMIENTOS : registra
    PRODUCTOS ||--o{ MOVIMIENTOS : afecta
    USUARIOS ||--o{ ENTREGAS : registra
    ENTREGAS ||--o{ ENTREGA_PRODUCTO : contiene
    PRODUCTOS ||--o{ ENTREGA_PRODUCTO : "se incluye en"
    USUARIOS ||--o{ PASSKEYS : posee
    USUARIOS ||..o{ PERSONAL_ACCESS_TOKENS : genera
    USUARIOS |o..o{ SESSIONS : inicia
    USUARIOS ||..o| PASSWORD_RESET_TOKENS : solicita
```

### Tablas de soporte de Laravel

Se usan para la caché y las colas; no tienen relaciones con las demás tablas.

```mermaid
erDiagram

    CACHE {
        varchar key PK
        mediumtext value
        bigint expiration
    }

    CACHE_LOCKS {
        varchar key PK
        varchar owner
        bigint expiration
    }

    JOBS {
        bigint id PK
        varchar queue
        longtext payload
        smallint attempts
        int reserved_at "nullable"
        int available_at
        int created_at
    }

    JOB_BATCHES {
        varchar id PK
        varchar name
        int total_jobs
        int pending_jobs
        int failed_jobs
        longtext failed_job_ids
        mediumtext options "nullable"
        int cancelled_at "nullable"
        int created_at
        int finished_at "nullable"
    }

    FAILED_JOBS {
        bigint id PK
        varchar uuid UK
        varchar connection
        varchar queue
        longtext payload
        longtext exception
        timestamp failed_at
    }
```

## 8. API REST (JSON)

SIGIP expone servicios JSON para consultar el catálogo, obtener un token de acceso y consultar una entrega. Las rutas siguientes están definidas en `codigo/SIGIP/routes/api.php` y comparten el prefijo `/api`. La consulta de una entrega está protegida con **Laravel Sanctum** y con la Policy de propiedad: el Administrador puede consultar cualquier entrega y el Empleado solo las suyas.

| Método | Ruta | Autenticación | Función |
| --- | --- | --- | --- |
| `GET` | `/api/catalogo` | Pública | Devuelve los productos activos con sus datos y categoría. |
| `POST` | `/api/tokens` | Pública | Valida credenciales y genera un token personal Bearer. |
| `GET` | `/api/entregas/{entrega}` | `Bearer` de Sanctum | Consulta una entrega por su ID, respetando los permisos del usuario. |

### 8.1 Consultar el catálogo público

```bash
curl -i http://127.0.0.1:8000/api/catalogo
```

La respuesta exitosa es `200 OK` y contiene una colección JSON bajo `data`. Los productos incluyen identificador, código, nombre, descripción, imagen, precio, existencias, stock mínimo, estado y categoría cargada. Si no hay productos activos, la API responde `200` con `data: []`.

### 8.2 Obtener un token de acceso

Las cuentas deben estar **activas** y tener el correo **verificado**. Ejemplo desde WSL o Bash (utilizar credenciales válidas del entorno de prueba):

```bash
curl -i -X POST http://127.0.0.1:8000/api/tokens \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  -d '{"email":"admin@sigip.com","password":"<CONTRASEÑA_DE_PRUEBA>"}'
```

Si las credenciales son válidas, la respuesta incluye `message`, `token` y `token_type: "Bearer"`. **El token es secreto:** no subirlo al repositorio, no copiarlo en capturas públicas y revocarlo cuando ya no se utilice.

### 8.3 Consultar una entrega protegida

Sustituir `<TOKEN>` por el token generado y `1` por un ID de entrega existente:

```bash
curl -i http://127.0.0.1:8000/api/entregas/1 \
  -H 'Accept: application/json' \
  -H 'Authorization: Bearer <TOKEN>'
```

En caso de éxito, `200 OK` devuelve la entrega bajo `data`, con cliente, destino, estado, fecha, responsable y productos asociados. No se incluyen contraseñas del usuario.

### 8.4 Respuestas de error

La API utiliza respuestas JSON con `message` y `errors` cuando una solicitud falla. Se contemplan, entre otros:

| Estado HTTP | Situación | Ejemplo |
| --- | --- | --- |
| `401` | Falta token, token inválido o credenciales incorrectas | `No autenticado.` / `Correo o contraseña incorrectos.` |
| `403` | Cuenta inactiva o sin verificación, o usuario sin permiso sobre una entrega | `No tiene permiso para realizar esta acción.` |
| `404` | No existe la entrega o la ruta solicitada | `El recurso solicitado no fue encontrado.` |
| `422` | Datos inválidos al solicitar un token | `Los datos proporcionados no son válidos.` |

Para comprobar la protección desde Postman, enviar primero `GET /api/entregas/1` **sin** Bearer y verificar `401`; después repetir con un token válido. Al usar el token de un Empleado sobre una entrega ajena, se espera `403`.

### 8.5 Documentación interactiva y OpenAPI

- - Documentación interactiva generada por **Scramble**: `http://127.0.0.1:8000/docs/api` en desarrollo y `https://sigip.duckdns.org/docs/api` en producción.
- Especificación JSON de Scramble: `/docs/api.json`.
- Archivo exportado y versionado en el repositorio: `codigo/docs/api/openapi.json`.
- El documento OpenAPI incluye el esquema HTTP `bearer` y distingue rutas públicas y rutas protegidas.
- - **Acceso actual:** la documentación interactiva solo se puede abrir iniciando sesión como Administrador (Gate `viewApiDocs`). Las rutas privadas de la API siguen protegidas con Sanctum.

Para regenerar el archivo exportado, ejecutar **desde `codigo/SIGIP`**:

```bash
php artisan scramble:export --path=../docs/api/openapi.json
```

## 9. Procesos automáticos y correo

### 9.1 RF-41: alerta de stock mínimo (Job en cola)

Cuando un movimiento se crea, se modifica o se cancela, el controlador revisa el inventario final de los productos afectados. Si `stock_actual <= stock_minimo`, despacha el Job `EnviarAlertaStockBajo` después de confirmarse la transacción (`afterCommit`). Al ejecutarse, el Job comprueba otra vez el stock y envía `AlertaStockBajoMail` a los administradores activos. Si entretanto se reabasteció el producto y ya supera el mínimo, no envía el correo.

Archivos principales: `app/Jobs/EnviarAlertaStockBajo.php`, `app/Mail/AlertaStockBajoMail.php` y `resources/views/emails/admin/stock-bajo.blade.php`.

### 9.2 RF-42: revisión diaria de entregas pendientes (Scheduler)

El comando `entregas:alertar-pendientes` busca registros en `entregas` cuyo `estado` es `pendiente` y cuya fecha de creación (`created_at`) tiene 30 días o más. Si existen coincidencias, envía `AlertaEntregasPendientesMail` a los administradores activos. El proceso se programa en `routes/console.php` **todos los días a las 08:00, zona horaria `America/Chihuahua`**.

Archivos principales: `app/Console/Commands/RevisarEntregasPendientes.php`, `app/Mail/AlertaEntregasPendientesMail.php` y `resources/views/emails/admin/entregas-pendientes.blade.php`.

### 9.3 Ejecutar los procesos en desarrollo

Desde `codigo/SIGIP`, revisar las variables de `.env` de correo y colas. Para procesar los Jobs de manera asíncrona con un controlador de cola como `database`, debe existir su tabla y mantenerse activo un worker:

```bash
php artisan queue:work
```

Para ejecutar el programador en desarrollo (en otra terminal):

```bash
php artisan schedule:work
```

Comprobaciones y ejecución manual:

```bash
php artisan schedule:list
php artisan entregas:alertar-pendientes
```

**Atención:** el último comando puede generar correos de alerta si hay entregas que cumplen el criterio. Si `MAIL_MAILER=log`, Laravel registrará el correo en el log en lugar de enviarlo a una bandeja real; para correo real se debe configurar un transporte SMTP u otro proveedor compatible mediante variables de entorno. No subir contraseñas o secretos SMTP a Git.

En un servidor de producción es necesario configurar **un worker de colas supervisado** y un **cron que ejecute `php artisan schedule:run` cada minuto**. Registrar `Schedule::command(...)` por sí solo no activa la ejecución automática si ese cron o proceso no está funcionando.

## 10. Verificación técnica

Comandos de verificación, ejecutados desde `codigo/SIGIP`:

```bash
php artisan migrate:fresh --seed
php artisan test
php artisan test tests/Feature/Api
php artisan test tests/Feature/AlertaStockBajoDesdeMovimientoTest.php
php artisan test tests/Feature/AlertaEntregasPendientesTest.php
php artisan test tests/Feature/AutorizacionPropiedadTest.php
php artisan test tests/Feature/EncabezadosSeguridadTest.php
php artisan test --filter=EliminacionSeguraTest
composer audit
php artisan route:cache
php artisan route:clear
```

**Precaución:** `migrate:fresh --seed` borra y reconstruye las tablas de la base configurada; usar solo en una base de desarrollo o pruebas, nunca sobre datos de producción.

Las pruebas incluyen acceso `401` sin token, consulta autorizada `200`, acceso ajeno `403`, recurso inexistente `404`, errores de validación `422`, alertas automáticas, encabezados de seguridad y reversión de transacciones ante errores de base de datos.

La eliminación de usuarios, productos y proveedores se verificó mediante 16 pruebas nuevas y comprobaciones manuales desde la interfaz local. El filtro `EliminacionSeguraTest`, que incluye las pruebas existentes de categorías, obtuvo **25 pruebas exitosas y 130 aserciones**. La suite completa obtuvo **152 pruebas exitosas y 576 aserciones**, sin fallos. Se comprobó la protección del historial, de la cuenta propia del Administrador y de los productos asociados a proveedores.

## 11. Publicación

- Plataforma: servidor virtual AWS EC2 con openSUSE Leap, Nginx, PHP-FPM 8.4 y MariaDB, con HTTPS mediante DuckDNS y Certbot.
- URL pública: https://sigip.duckdns.org
- El archivo `.env` no se sube al repositorio; el servidor usa `APP_ENV=production` y `APP_DEBUG=false`.
- El worker de colas y el scheduler se ejecutan en el servidor con systemd y cron.
- Los estilos se compilan con Vite (`npm run build`) y las cachés de configuración, rutas y vistas están activas.
- El procedimiento completo está en `docs/manual_tecnico.md`.
- Versión final: etiqueta `v1.0-final`.
