# Futuras mejoras de HostalManager

**Última revisión · 16 de diciembre de 2026**

Este documento recoge las mejoras previstas para el sistema de reservas de habitaciones. Los tres primeros bloques tienen prioridad para la entrega de la FCT. El cuarto reúne ampliaciones para versiones posteriores.

Las casillas marcadas indican funciones ya comprobadas. Las pendientes incluyen propuestas que todavía requieren una decisión de diseño. El orden puede cambiar según el tiempo disponible y los resultados de las pruebas.

**Siguiente tarea:** incorporar el envío de un justificante de reserva tras la confirmación definitiva del huésped, evitando envíos duplicados y conservando la reserva confirmada si falla el correo.

## 1. Funcionalidades de reservas y recepción

### 1.1. Número de huéspedes y capacidad

- [x] Solicitar el número total de huéspedes, incluido el titular, y conservar un único contacto por reserva.
- [x] Guardar la ocupación en `reservations.guest_count` y exigir un mínimo de una persona.
- [x] Excluir habitaciones con capacidad insuficiente y dar prioridad a las que coincidan con la ocupación solicitada. A igualdad de capacidad, ordenar por número de habitación.
- [x] Admitir habitaciones de mayor capacidad y mantener el precio por habitación y noche.
- [x] Comprobar la capacidad al abrir el formulario y al guardar la solicitud.
- [x] Conservar las fechas y la ocupación al volver a la búsqueda, incluso si falla el envío del correo.
- [x] Mostrar la ocupación en el formulario de reserva, el correo y la página de confirmación.
- [x] Excluir del aviso de reintento las habitaciones que no pueden alojar al grupo.
- [x] Mostrar la ocupación en cada tarjeta de recepción, junto a la habitación y las fechas. Utilizar «1 huésped» o «2 huéspedes» según corresponda.
- [ ] Añadir una prueba del panel que compruebe la ocupación mostrada y el aislamiento entre establecimientos.

**Ejemplo de comprobación.** Una reserva para una persona en una habitación doble debe mostrar «1 huésped» en recepción. La segunda plaza no se ofrece por separado. La reserva bloquea la habitación completa mientras esté confirmada o pendiente dentro de plazo.

### 1.2. Catálogo y precios

- [x] Preparar datos de demostración con habitaciones individuales, dobles y triples, sus tarifas y varias habitaciones de un mismo tipo.
- [x] Mostrar el tipo, la descripción, los servicios y las fotografías disponibles. Incorporar textos alternativos a las imágenes informativas.
- [x] Mostrar en cada resultado el número de noches y el precio total antes de abrir el formulario. Aprovechar el cálculo que ya realiza la búsqueda.
- [x] Comprobar que el precio mostrado coincide con el resumen cuando las tarifas se mantienen y que una estancia sin tarifa completa queda excluida.
- [x] Incorporar galerías independientes por habitación y un visor ampliado con navegación mediante teclado y gestos táctiles.
- [x] Destacar visualmente los servicios diferenciadores de cada habitación.
- [x] Incorporar transiciones respetando las preferencias de movimiento reducido del dispositivo.

**Ejemplo de comprobación.** Al buscar para dos personas, una doble disponible debe aparecer antes que una triple aunque el número de la triple sea menor. Si la doble se ocupa, la triple debe seguir disponible como alternativa.

### 1.3. Confirmación y justificante

- [x] Mostrar el resumen de la estancia en el correo de solicitud y permitir que el titular lo revise antes de confirmar.
- [ ] Enviar un justificante tras la confirmación definitiva con la referencia, la habitación, las fechas, la ocupación y el importe registrado.
- [ ] Evitar envíos duplicados si el titular vuelve a abrir el enlace o intenta confirmar por segunda vez.
- [ ] Mantener la reserva confirmada si falla el envío del justificante y definir cómo facilitar una nueva copia.

### 1.4. Trabajo diario de recepción

- [ ] Simplificar la navegación entre reservas y habitaciones y señalar qué sección está abierta.
- [ ] Permitir búsquedas por referencia o titular y filtros por fecha y estado, incluidas las solicitudes caducadas.
- [ ] Mostrar las entradas, las salidas y las habitaciones ocupadas del día, con criterios claros para las estancias que terminan ese día.
- [ ] Pedir confirmación antes de cancelar una reserva e identificar la referencia, la habitación y las fechas afectadas.
- [ ] Definir cómo reasignar una estancia si una habitación pasa a mantenimiento. Comprobar la capacidad y la disponibilidad de la alternativa antes de realizar el cambio.

Todas las consultas y acciones de recepción deben conservar el filtro por establecimiento. Las pruebas deben incluir una cuenta de otro establecimiento.

## 2. Diseño y experiencia de usuario

### 2.1. Recorrido público de reserva

- [x] Adaptar el formulario de búsqueda a una columna en móvil y tres campos en una fila a partir de 768 px.
- [x] Mostrar la ocupación solicitada en el resumen de búsqueda y la capacidad máxima en cada resultado.
- [x] Incorporar el resumen de la estancia al correo con los colores y la presentación de HostalManager.
- [x] Diferenciar visualmente una solicitud pendiente de una reserva confirmada en la página de revisión.
- [x] Mostrar la hora límite de confirmación en el horario local del establecimiento.
- [x] Presentar una pantalla informativa para enlaces caducados o no válidos y ofrecer el regreso a la búsqueda.
- [ ] Identificar el paso actual del recorrido mediante una indicación breve, desde la búsqueda hasta la confirmación.
- [ ] Cambiar el texto del botón inicial a «Solicitar reserva» y reservar «Confirmar reserva» para la acción definitiva desde el enlace del correo.
- [ ] Revisar el texto del enlace del correo. «Revisar mi reserva» puede ayudar a explicar que abrirlo aún requiere una acción posterior.

### 2.2. Mensajes y coherencia visual

- [ ] Diferenciar la falta de disponibilidad para unas fechas de la ausencia de habitaciones con capacidad suficiente. Si el grupo supera la capacidad de todas las habitaciones, evitar recomendar otras fechas como única solución.
- [ ] Unificar los colores de los estados «Cancelada» y «Caducada» entre la revisión pública y recepción. Mantener siempre una etiqueta de texto.
- [ ] Igualar la altura mínima del campo de huéspedes a los 44 px de los campos de fecha.
- [ ] Revisar cabeceras, botones, márgenes y mensajes en las vistas públicas y privadas. Extraer componentes Blade cuando compartan estructura y comportamiento.

### 2.3. Accesibilidad y dispositivos

- [ ] Recorrer la búsqueda, la reserva y la confirmación mediante teclado. Comprobar el orden del foco y su visibilidad.
- [ ] Revisar contraste, etiquetas, avisos de error y lectura de estados con tecnologías de apoyo.
- [ ] Comprobar las pantallas en móvil, tableta y escritorio, incluida la ampliación del texto, y corregir posibles desbordamientos.
- [ ] Comprobar la presentación del correo en distintos clientes además de Mailpit, con especial atención al resumen y al botón de revisión.
- [ ] Registrar los resultados de la evaluación de accesibilidad y las incidencias pendientes antes de declarar conformidad con WCAG AA.

## 3. Mejoras técnicas y de seguridad

### 3.1. Fechas y zonas horarias

- [x] Comprobar que Laravel utiliza UTC y que la hora de MariaDB coincide con UTC en el entorno de desarrollo verificado.
- [ ] Configurar explícitamente la sesión de MariaDB en UTC para evitar depender de la zona horaria del sistema.
- [ ] Centralizar la zona horaria del establecimiento y utilizarla para determinar el día actual en búsquedas, solicitudes y operaciones de recepción.
- [ ] Mantener los instantes de creación, confirmación y caducidad en UTC y mostrarlos en la hora local del establecimiento. Conservar la entrada y la salida como fechas de calendario.
- [ ] Añadir pruebas cerca de medianoche y durante los cambios de horario de invierno y verano.

**Caso de prueba.** A las 00:30 del 15 de diciembre en la España peninsular todavía son las 23:30 del día 14 en UTC. La aplicación debe rechazar una entrada para el día 14 y admitir el día 15 si se cumplen las demás condiciones.

### 3.2. Integridad y reglas de negocio

- [x] Comprobar en la búsqueda, el acceso al formulario y la creación de la reserva que la habitación y su tipo pertenecen al mismo establecimiento.
- [ ] Extender esta comprobación a las altas, modificaciones y traslados de habitaciones y tipos. Valorar una clave foránea compuesta para proteger también las escrituras directas en MariaDB.
- [ ] Evitar periodos de tarifa solapados para un mismo tipo al crear o editar precios. Definir si se admitirán tarifas sin fecha de fin.
- [ ] Acordar si se limitará la duración máxima de una estancia. Si se establece un límite, aplicarlo tanto en la búsqueda como al reservar y comprobar sus valores extremos.
- [ ] Definir cómo tratar los tipos de habitación inactivos y las reducciones de capacidad cuando ya existen reservas futuras.
- [ ] Comprobar con dos solicitudes simultáneas que solo una puede reservar la misma habitación y revisar si el bloqueo del tipo afecta a otras habitaciones de esa categoría.

### 3.3. Validación, seguridad y mantenimiento

- [ ] Revisar las reglas de validación compartidas entre disponibilidad y reserva para evitar diferencias al modificar los formularios.
- [ ] Sustituir la comparación literal de mensajes de excepción por excepciones específicas para capacidad insuficiente y habitación ocupada.
- [ ] Ampliar las pruebas de acceso directo al formulario y de envío de una ocupación modificada. Verificar que se rechaza el exceso de capacidad y se revierte la creación del titular.
- [ ] Comprobar que el correo y la página de revisión muestran la ocupación y el importe guardados. Verificar también que un enlace no válido no revela datos de la reserva.
- [ ] Revisar los límites de solicitudes, la configuración de Turnstile y la gestión de errores de correo antes del despliegue.
- [ ] Revisar el rendimiento de las consultas de disponibilidad con un catálogo mayor y estancias de distinta duración antes de decidir optimizaciones.

## 4. Ampliaciones para versiones posteriores

Estas propuestas quedan fuera del alcance previsto para la entrega de la FCT.

### 4.1. Registro digital de viajeros

El objetivo es que cada viajero pueda completar su parte de entrada desde el móvil y que recepción pueda identificar qué partes faltan. Así se reduciría la introducción manual de datos en el establecimiento.

Antes de implementar el módulo habrá que estudiar cómo vincular a los viajeros con una reserva, verificar su identidad, recoger las firmas y gestionar los datos de menores. También habrá que revisar los permisos de acceso, la conservación de los datos y la normativa aplicable.

La versión actual registra al titular y el número total de huéspedes. La confirmación de una reserva por correo y el registro individual de viajeros son procesos distintos.

### 4.2. Posible integración con SES.HOSPEDAJES

Estudiar la documentación oficial vigente y los requisitos de acceso antes de definir la integración. Valorar cómo registrar el resultado de cada comunicación, gestionar incidencias y evitar envíos duplicados.

### 4.3. Reservas de restaurante

Valorar un módulo independiente para las reservas de mesas del Hotel Restaurante Las Vegas. Requeriría definir turnos, horarios, aforo y combinaciones de mesas, además de estudiar si conviene vincular una reserva de restaurante con una estancia.

---

## Seguimiento y nuevas propuestas

Al completar una mejora, comprobar el comportamiento esperado, ejecutar las pruebas pertinentes, actualizar la documentación técnica y registrar las decisiones, incidencias y verificaciones en el [diario de desarrollo](diario-desarrollo.md).

Para añadir una idea, indicar a quién beneficia y cómo se comprobará el resultado.

```markdown
- [ ] **Nombre de la propuesta.** Problema que resuelve y usuario al que beneficia.
  - Comprobación prevista: resultado observable que permitirá darla por terminada.
```

### Documentación relacionada

- [Base de datos](02_BASE_DE_DATOS.md)
- [Datos de prueba](03_SEEDERS.md)
- [Lógica de reservas](04_LOGICA_DE_RESERVAS.md)
- [Consulta de disponibilidad](05_CONSULTA_DE_DISPONIBILIDAD.md)
- [Reserva desde el navegador](06_RESERVA_DESDE_NAVEGADOR.md)
- [Panel de recepción](07_PANEL_DE_RECEPCION.md)
- [Interfaz y maquetación](08_INTERFAZ_MAQUETACION.md)
