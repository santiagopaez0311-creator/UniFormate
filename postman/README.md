# Colección Postman - UniFormate API

## Cómo usarla
1. En Postman: Import -> `uniformate.postman_collection.json`.
2. En la pestaña Variables de la colección, cambia `correo` y `contrasena` por los de una cuenta de aprendiz.
3. Enciende Apache y MySQL en XAMPP.
4. Ejecuta las peticiones en orden (1 a 6).

## Peticiones
| # | Método | Ruta | Resultado esperado |
|---|--------|------|--------------------|
| 1 | POST | /controllers/api/auth.php?accion=login | 200 con el usuario |
| 2 | GET | /controllers/api/calificaciones.php?empresa=1 | 200 con la lista |
| 3 | POST | /controllers/api/calificaciones.php | 201 reseña creada |
| 4 | PUT | /controllers/api/calificaciones.php?id=ID | 200 reseña editada |
| 5 | DELETE | /controllers/api/calificaciones.php?id=ID | 200 reseña eliminada |
| 6 | GET | /controllers/api/calificaciones.php (sin sesión) | 401 |

## Notas
- Postman guarda la cookie PHPSESSID automáticamente.
- La petición 3 guarda el id de la reseña en la variable `id_resena`.
- La petición 6 no envía cookies, por eso responde 401.