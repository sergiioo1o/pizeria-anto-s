# Base de datos para Proyecto Pizza

## 1. Crear la base de datos

Importa el archivo `database/schema.sql` desde phpMyAdmin o MySQL.

## 2. Configurar la conexión

Edita `config.php` si tu usuario, contraseña o nombre de base cambian.

Valores actuales:

- Host: `127.0.0.1`
- Puerto: `3306`
- Base de datos: `proyecto_pizza`
- Usuario: `root`
- Contraseña: ``

## 3. Abrir el proyecto

En Laragon, entra por:

- `http://localhost/proyecto_pizza/index.php`

## 4. Flujo guardado en MySQL

- Los pedidos se guardan en `pedidos`
- Las ventas se guardan en `ventas`
- El detalle de cada venta se guarda en `venta_detalles`
