# API PHP - Sistema de Gestión de Tiempo Laboral (SGTL)

## Descripción
API desarrollada en PHP para gestionar la información de los empleados del Sistema de Gestión de Tiempo Laboral (SGTL).

## Tecnologías utilizadas
- PHP
- MySQL / MariaDB
- XAMPP
- Postman

## Operaciones disponibles

| Método | Acción | Descripción |
|---|---|---|
| GET | listar | Consultar todos los empleados |
| POST | consultar | Consultar un empleado por ID |
| POST | registrar | Registrar un empleado |
| POST | actualizar | Actualizar información de un empleado |
| POST | eliminar | Eliminar un empleado |

## Configuración local

1. Instalar y abrir XAMPP.
2. Iniciar Apache y MySQL.
3. Copiar la carpeta del proyecto `gestion_tiempo_api` dentro de `htdocs`.
4. Configurar la conexión con la base de datos `gestion_tiempo_db`.
5. Acceder al servicio desde el navegador o Postman.

## URL base

`http://localhost/gestion_tiempo_api/api.php`

## Pruebas

Las operaciones fueron verificadas utilizando Postman.

- Listar empleados: 200 OK.
- Consultar empleado: 200 OK.
- Registrar empleado: 201 Created.
- Actualizar empleado: 200 OK.
- Eliminar empleado: 200 OK.

Para las operaciones POST se utilizaron parámetros mediante `x-www-form-urlencoded`.

## Proyecto

Sistema de Gestión de Tiempo Laboral (SGTL).

Repositorio: GitHub - SGTL-API-PHP
