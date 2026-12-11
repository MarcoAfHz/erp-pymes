# Gestiona ERP

ERP para una pyme de distribución: clientes, catálogo de productos y control de stock, con usuarios y permisos por rol. Panel web adaptado a móvil, con tema claro y oscuro.

Hecho con Symfony 8.2, PHP 8.4, Doctrine ORM y MySQL.

## Qué hace

- **Inicio:**
  - indicadores de clientes activos, productos a la venta, productos bajo el stock mínimo y valor del inventario;
  - lista de productos que hay que reponer;
  - últimos movimientos de stock.
- **Clientes:** alta, edición, búsqueda por nombre, NIF, email o ciudad, y paginación. El NIF se normaliza (mayúsculas, sin espacios ni guiones) y no se puede repetir.
- **Productos:**
  - catálogo con precio, IVA (21, 10 o 4 %) y stock mínimo;
  - filtro de productos bajo mínimo;
  - ficha con el historial de movimientos.
- **Stock:** entradas, salidas y ajustes de inventario (se escribe lo contado y se calcula la diferencia). Cada cambio queda registrado con usuario, fecha, motivo y stock resultante.
- **Usuarios:** Administración da de alta usuarios y les asigna un rol.

## Roles y permisos

| Rol | Puede |
|-----|-------|
| Administración | Todo, incluidos los usuarios y borrar clientes |
| Ventas | Crear y editar clientes; consultar productos y stock |
| Almacén | Gestionar el catálogo y mover stock |

- Los roles se declaran en `security.yaml` con jerarquía: `ROLE_ADMIN` incluye `ROLE_VENTAS` y `ROLE_ALMACEN`.
- Las reglas sobre un objeto concreto están en voters (`src/Security`). Por ejemplo, Almacén puede mover stock, pero no de un producto dado de baja.
- Los controladores usan `#[IsGranted]` y las plantillas `is_granted()` para no enseñar botones que no se pueden usar.
- Seguridad del acceso:
  - el login lleva protección CSRF;
  - se bloquea durante 15 minutos tras 5 intentos fallidos (`login_throttling`);
  - las contraseñas se guardan con el hasher `auto` de Symfony.

## Decisiones técnicas

- **Precios en céntimos.** Se guardan como enteros para evitar los errores de redondeo de los `float`. El formulario usa `MoneyType` con `divisor: 100`: el usuario escribe euros y la entidad recibe céntimos.
- **El stock solo cambia a través de `StockService`.**
  - El servicio guarda el movimiento y actualiza el producto en la misma transacción.
  - Bloquea la fila del producto (`SELECT ... FOR UPDATE`), así dos movimientos simultáneos no pisan el stock.
  - Si una salida dejaría el stock en negativo, se rechaza y no se guarda nada.
- **Fechas en UTC.** Se guardan en UTC (`Kernel::boot()`) y Twig las muestra en hora peninsular.
- **Consultas.** Los listados usan el `Paginator` de Doctrine, y los últimos movimientos se cargan con `JOIN` para evitar una consulta por fila.
- **Interfaz.**
  - Usa Bootstrap como base, más una hoja de estilos propia (`public/css/erp.css`) con los colores en variables para el tema oscuro.
  - En móvil, el menú lateral pasa a ser un panel desplegable y las tablas se muestran como tarjetas.

## Estructura

```
src/
├── Controller/     Pantallas: inicio, clientes, productos, usuarios y login
├── Entity/         Usuario, Cliente, Producto y MovimientoStock
├── Form/           Formularios (y el modelo del formulario de movimientos)
├── Repository/     Consultas: búsqueda, paginación, bajo mínimo, valor del inventario
├── Security/       Voters de clientes y productos
├── Service/        StockService
└── DataFixtures/   Datos de demostración
```

## Puesta en marcha

Requisitos: PHP 8.4 con `intl` y `pdo_mysql`, Composer y MySQL 8.4. Si usas Docker, `compose.yaml` levanta MySQL.

```bash
composer install
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php bin/console doctrine:fixtures:load
symfony serve   # o: php -S 127.0.0.1:8000 -t public
```

La conexión se configura con `DATABASE_URL` en un `.env.local`.

Los datos de demostración crean una distribuidora de suministros de hostelería con 12 clientes, 14 productos y un mes de movimientos. También crean tres usuarios, todos con la contraseña `demo1234`:

| Usuario | Rol |
|---------|-----|
| admin@gestiona.test | Administración |
| ventas@gestiona.test | Ventas |
| almacen@gestiona.test | Almacén |

## Tests

```bash
php bin/phpunit
```

- **Unitarios:** reglas de `Producto` (precio con IVA, stock negativo, stock mínimo).
- **Funcionales (`WebTestCase`):** recrean el esquema en cada test y comprueban:
  - login y permisos por rol;
  - validaciones;
  - movimientos de stock;
  - que no se puede dejar el stock en negativo.
- **CI:** GitHub Actions los ejecuta contra MySQL 8.4 y comprueba que las migraciones se aplican.
