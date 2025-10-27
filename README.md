# LENTESECOMERCE - mini scaffolding

Pequeña capa de modelos y vistas para el esquema `ecommerce_lentes`.

Requisitos
- PHP (>=7.4 recomendado)
- MySQL
- Composer (ya instalado para `vlucas/phpdotenv`)

Instalación y configuración

1. Copia `.env.example` a `.env` y adapta las credenciales de la base de datos:

   - `DB_HOST` - host de MySQL
   - `DB_PORT` - puerto
   - `DB_NAME` - nombre de la base de datos (por defecto `ecommerce_lentes`)
   - `DB_USER` - usuario
   - `DB_PASS` - contraseña

2. Importa el SQL en tu servidor MySQL (por ejemplo usando MySQL Workbench) con `database.sql` que se encuentra en la carpeta.

3. Composer: si aún no instalaste las dependencias (vlucas/phpdotenv), desde la carpeta `LENTESECOMERCE` ejecuta:

```powershell
composer install
```

Uso

- `index.php` es un ejemplo mínimo de front controller:
  - `?action=list` o sin parámetros — lista de productos
  - `?slug=producto-slug` — detalle de producto

Notas técnicas
- `MODELS/Database.php` usa `getenv()` para leer variables; `index.php` carga `vendor/autoload.php` y `Dotenv` para poblar las variables desde `.env`.
- Evita commitear `.env` (está en `.gitignore`). Usa `.env.example` para compartir la plantilla.

Próximos pasos sugeridos
- Agregar autoload PSR-4 si quieres reorganizar nombres de espacio.
- Añadir controladores y rutas limpias.
- Implementar autenticación y validación de inputs.
# LENTESECOMERCE - Modelos y Vistas básicas

Pequeña capa de modelos y vistas para el esquema de la base de datos `ecommerce_lentes`.

Configuración rápida:

1. Asegúrate de tener MySQL y la base de datos creada. Puedes ejecutar `database.sql` incluido.
2. Configura variables de entorno (opcional) o modifica los valores por defecto en `MODELS/Database.php`:
   - DB_HOST (por defecto 127.0.0.1)
   - DB_PORT (por defecto 3306)
   - DB_NAME (por defecto ecommerce_lentes)
   - DB_USER (por defecto root)
   - DB_PASS (por defecto vacío)

Uso rápido:

1. Coloca esta carpeta en tu servidor web (ej. htdocs en XAMPP).
2. Accede a `LENTESECOMERCE/index.php` para ver el listado de productos.

Archivos relevantes:

- MODELS/ : clases PHP para acceder a la base de datos (Database, Model y modelos por tabla).
- views/ : vistas simples `products_list.php` y `product_detail.php`.
- index.php : controlador de ejemplo para listar y ver productos.

Notas:

- Las clases están en el namespace `LENTESECOMERCE\MODELS`.
- Los modelos implementan métodos básicos (findAll, findById, insert, update, delete). Ajusta según tus necesidades.
