# 🏨 HostalManager
**Sistema de Gestión de Reservas y Disponibilidad para Pequeños Alojamientos Turísticos**  
Proyecto de FCT (Formación en Centros de Trabajo) — *Ciclo Formativo de Grado Superior en Desarrollo de Aplicaciones Web (DAW)*.

---

## 📌 Descripción del Proyecto
**HostalManager** es un Producto Mínimo Viable (MVP) acotado a 40 horas de desarrollo efectivo, diseñado para centralizar la gestión de reservas del **Hotel Restaurante Las Vegas** (Ribas de Sil, Lugo). 

El sistema consta de:
1. **Público (Huéspedes):** Motor de búsqueda de disponibilidad por fechas y solicitud de reserva directa sin registro obligatorio.
2. **Privado (Administración):** Panel protegido para el personal con control de estados (`confirmed`, `cancelled`, `completed`) y mantenimiento de habitaciones.

---

## 🛠️ Stack Tecnológico
* **Backend:** PHP 8.5 / Laravel 13 (Arquitectura MVC, Eloquent ORM, Blade)
* **Base de Datos:** MariaDB 11.4 (SGBD Relacional, 7 tablas)
* **Entorno & Contenedores:** Docker Desktop + Laravel Sail sobre **WSL2 (Ubuntu 24.04 LTS)**
* **Frontend:** HTML5, CSS3, Bootstrap 5 (Responsive & WCAG AA)
* **Control de Versiones:** Git & GitHub

---

## 📁 Documentación del Proyecto
Toda la documentación técnica se encuentra organizada en el directorio [`/docs`](./docs):
* [`01_INSTALACION_Y_ENTORNO.md`](./docs/01_INSTALACION_Y_ENTORNO.md): Guía de instalación rápida y despliegue del entorno con Docker Sail.
* [`02_BASE_DE_DATOS.md`](./docs/02_BASE_DE_DATOS.md): Estructura de las tablas, relaciones y restricciones de integridad de HostalManager.
* [`03_SEEDERS.md`](./docs/03_SEEDERS.md): Datos de prueba del establecimiento, tipos de habitación, habitaciones y tarifas, con el orden de ejecución de los seeders.
* [`04_LOGICA_DE_RESERVAS.md`](./docs/04_LOGICA_DE_RESERVAS.md): Cálculo del precio de una estancia, detección de solapamientos y comprobación de la disponibilidad de una habitación.
* [`diario-desarrollo.md`](./docs/diario-desarrollo.md): Registro cronológico del desarrollo, las decisiones tomadas y las pruebas realizadas.

---

## 👤 Autor
* **Manuel Arza Millán** — *Desarrollador Web* — [GitHub](https://github.com/arzajr)