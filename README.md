# p14-lamp

Práctica P14 (Portainer), punto 3: escenario LAMP multicontenedor desplegado como stack de Portainer.

| Servicio | Imagen | Función |
|---|---|---|
| `db` | `mariadb:11.4` | Base de datos `inventario`, con volumen `db_data` y healthcheck |
| `app` | `p14-lamp-app:1.0` (se construye desde `app/`) | PHP 8.3 + Apache con un CRUD de inventario de equipos |
| `phpmyadmin` | `phpmyadmin:5` | Administración web de la base de datos |

- La tabla `equipos` y unos datos de ejemplo los crea la propia aplicación la primera vez.
- La base de datos no publica puertos. La app y phpMyAdmin tampoco: están en la red `proxy-net` y se
  publican con Nginx Proxy Manager y HTTPS en https://inventario.internet4all.es y
  https://pma.internet4all.es (este último con una Access List que solo deja entrar a IPs permitidas).
- Las contraseñas no están en el repositorio: se definen en Portainer como variables
  `MARIADB_ROOT_PASSWORD` y `MARIADB_PASSWORD`.

Despliegue en Portainer: **Stacks → Add stack → Repository**, ruta del compose `compose.yaml`.
