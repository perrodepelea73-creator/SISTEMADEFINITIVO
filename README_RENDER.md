# GreenTrack — Render + PostgreSQL Aiven
Portal responsive para huerto escolar: login por equipo, tablero público, macetas, bitácora de crecimiento y cuidados. PHP 8.3 + Apache Docker + PostgreSQL/PDO.

## Despliegue
1. Sube el contenido de esta carpeta a GitHub.
2. Render → New → Web Service → conecta el repositorio.
3. Runtime: Docker; despliega.
4. En Environment configura variables:
   - DB_HOST = host Aiven (sin `postgres://`)
   - DB_PORT = puerto Aiven
   - DB_NAME = defaultdb
   - DB_USER = avnadmin
   - DB_PASSWORD = contraseña real Aiven
   - DB_SSL = require
5. Guarda y redeploy. Las tablas y registros iniciales se crean automáticamente sin borrar datos existentes.

## Accesos de demostración
10 equipos (5 de grupo 303 y 5 de grupo 503), 2 macetas por equipo.
- IDs: 30301 a 30305 y 50301 a 50305
- Clave 303: Huerto303!
- Clave 503: Huerto503!
Estos equipos y claves son de demostración porque los archivos originales no contenían lista real de credenciales. Cambia las claves antes del uso real.

## Rutas
- `/` interfaz web
- `/health.php` estado del servicio
- `/api.php` API JSON

## Seguridad
No subas contraseñas ni certificados de Aiven al repositorio. Configura DB exclusivamente en variables de Render. La sesión autentica equipos y la API valida que cada maceta pertenezca al equipo conectado. Para una implementación real, usa contraseñas distintas por equipo.
