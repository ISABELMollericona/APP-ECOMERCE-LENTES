# Imágenes de productos

Este documento explica cómo poblar imágenes de productos en este proyecto.

Estructura
- `uploads/products/` : directorio de archivos de imagen (debe existir y ser escribible por PHP/Apache).
- `producto_imagenes` : tabla en la base de datos que referencia imágenes por `producto_id` y `url`.

Opciones para poblar imágenes

1) Subir desde la UI (recomendado)
   - Inicia sesión como admin.
   - Ve a la página de crear/editar producto y sube la imagen. El sistema guardará el archivo en `uploads/products/` y añadirá una fila en `producto_imagenes`.

2) Copiar archivos manualmente + INSERT SQL
   - Copia tus archivos a `uploads/products/` (ej: `123.jpg`).
   - Inserta la referencia en la BD:
     ```sql
     INSERT INTO producto_imagenes (producto_id, url, orden, alt_text) VALUES (123, '/uploads/products/123.jpg', 0, 'Foto frontal');
     ```

3) Usar el script de sincronización
   - Hay un script listo: `tools/sync_images_to_db.php`.
   - Uso básico (desde la raíz del proyecto):
     ```bash
     php tools/sync_images_to_db.php
     ```
     El script intentará inferir `producto_id` desde el nombre de archivo (ej: `123.jpg` → producto_id=123).

   - Si tus archivos no contienen el ID, pasa un CSV con el mapeo:
     CSV formato: `producto_id,filename,alt_text`
     Ejemplo `map.csv`:
     ```csv
     123,mi-foto-principal.jpg,Foto frontal
     124,otro-ángulo.png,Imagen lateral
     ```
     Ejecutar:
     ```bash
     php tools/sync_images_to_db.php map.csv
     ```

Notas
- El script solo inserta filas si no existe ya una fila con el mismo `producto_id` y `url`.
- Asegúrate de que las rutas en `url` usen el prefijo `/uploads/products/filename` para que las vistas muestren correctamente las imágenes.
