# Gestica — Gestión de almacén para carnicería

Aplicación web para llevar el almacén de una carnicería: control de stock por
lotes, caducidades, despiece de piezas y seguimiento de lo que se gana y se
pierde.

Proyecto de Fin de Grado del ciclo de Desarrollo de Aplicaciones Web (DAW).

---

## Probarlo online

### 👉 [gestica-almacen.infinityfreeapp.com](http://gestica-almacen.infinityfreeapp.com)

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | `admin@gestica.com` | `admin123` |
| Empleado | `empleado@gestica.com` | `empleado123` |

Los datos son de prueba, así que se puede trastear sin miedo. Si alguien deja el
inventario hecho un desastre, se reinicia reimportando el SQL.

Está en un hosting gratuito, así que la primera carga puede tardar unos segundos.
Funciona igual desde el móvil.

![Panel principal](docs/01-dashboard.png)

---

## Por qué existe

Empecé con la idea de hacer un control de inventario normal, hasta que me di
cuenta de que una carnicería no funciona como un almacén cualquiera:

- **La mercancía caduca.** Vender producto pasado de fecha no es un despiste, es
  una infracción sanitaria.
- **Hay que saber de qué lote salió cada venta.** Si un proveedor retira un lote,
  tienes que poder rastrearlo.
- **Un producto se convierte en otros.** Compras 20 kg de pollo entero, pero no
  vendes 20 kg de pollo entero: vendes pechuga, muslos y alitas. Y una parte se
  queda en hueso y piel, que es dinero perdido.
- **Las mermas cuentan.** Si no las contabilizas, no sabes tu margen real.

Un Excel no cubre esto sin volverse ingobernable. De ahí Gestica.

---

## Qué hace

### Stock por lotes con FEFO

Cada compra genera su lote con número de albarán y fecha de caducidad. Al vender,
el sistema descuenta del lote que antes caduca, no del más antiguo. En productos
frescos es la diferencia entre tirar género o no.

![Entradas y lotes](docs/02-entradas.png)

### Control de caducidad

Avisa en el panel de lo que está a punto de caducar, bloquea la venta de lo ya
caducado (obliga a tramitarlo como merma) y da de baja solo lo que se pasa sin
venderse.

![Aviso de caducidad](docs/03-caducidad.png)

### Despiece

Defines en qué piezas se trocea cada producto y qué porcentaje representa cada
una. Al registrar un despiece, el sistema reparte los kg, crea el stock de cada
pieza heredando la caducidad del lote original, y apunta la diferencia como
merma. También calcula el rendimiento real de cada partida, que sirve para
comparar proveedores.

![Despiece](docs/04-despiece.png)

### Ventas por pieza

Cada pieza obtenida tiene su propio stock y su precio. Se pueden vender varias a
la vez, y el sistema no deja pedir más de lo que hay.

![Salidas](docs/05-salidas.png)

### Control económico e informes

Ventas, compras, balance y pérdidas (estas valoradas a precio de coste, que es lo
que de verdad te ha costado). Los informes se descargan en Excel para cualquier
rango de fechas: un día suelto, una semana o el mes entero.

![Informes](docs/06-informes.png)

### Tablón de notas

Avisos internos en el panel principal, para lo típico de "llega el pedido el
jueves" o "revisar la cámara 2".

### Dos roles

El empleado registra movimientos; el administrador además puede borrar, archivar
productos, gestionar usuarios y ver los informes económicos.

![Vista de empleado](docs/07-permisos.png)

### Contraseñas olvidadas

Si alguien pierde la suya, el administrador se la restablece desde la ficha del
usuario. No hay recuperación por correo: montarla obligaría a configurar un
servidor SMTP, y en una instalación local eso no funciona. En un negocio pequeño,
además, pedírselo al encargado es lo que se haría igualmente.

---

## Instalarlo en local

Si prefieres montarlo en tu equipo en lugar de usar la demo, necesitas
[XAMPP](https://www.apachefriends.org/es/index.html) (trae Apache, PHP y
MariaDB). Cualquier stack equivalente con PHP 8+ vale igual.

### 1. Descargar el proyecto

Con Git:

```bash
git clone https://github.com/TU-USUARIO/gestica.git
```

O desde GitHub: botón verde **Code** → **Download ZIP** → descomprimir.

### 2. Colocarlo en el servidor

Mueve la carpeta a `htdocs` y llámala **carniceria-almacen**:

```
C:\xampp\htdocs\carniceria-almacen
```

### 3. Arrancar Apache y MySQL

Desde el panel de XAMPP, botón **Start** en los dos. Deberían quedarse en verde.

### 4. Crear la base de datos

Abre [http://localhost/phpmyadmin](http://localhost/phpmyadmin), pestaña
**Importar**, selecciona el archivo `sql/database.sql` del proyecto y dale a
Continuar.

Eso deja la base de datos montada y con datos de ejemplo: proveedores, productos,
lotes con caducidades escalonadas, un despiece ya hecho y varias ventas. Así se
puede trastear con la aplicación desde el primer minuto sin tener que rellenar
nada a mano.

> Si ya tenías una base de datos llamada `carniceria_almacen`, este script la
> borra y la crea de nuevo. Exporta antes si te interesa conservarla.

En local no hace falta configurar nada más: la aplicación usa los valores por
defecto de XAMPP. Para un servidor con otras credenciales, se copia
`includes/db.config.example.php` como `db.config.php` y se rellenan ahí (ver
`DESPLIEGUE.md`).

### 5. Entrar

[http://localhost/carniceria-almacen/](http://localhost/carniceria-almacen/)

Con los mismos usuarios de prueba de más arriba.

---

## Qué mirar primero

1. **Panel de inicio.** Aviso de lotes próximos a caducar, las cuatro cifras del
   negocio y el tablón de notas.
2. **Despiece.** Verás un despiece de pollo ya registrado con su rendimiento.
   Prueba a hacer otro: al escribir los kg, antes de confirmar te muestra qué vas
   a obtener de cada pieza y cuánta merma saldrá.
3. **Salidas.** Elige el pollo y verás las piezas obtenidas, cada una con su stock
   y su precio. Prueba a pedir más de lo que hay.
4. **Informes.** Elige un rango de fechas y descarga el Excel.
5. **Usuarios.** Como administrador, el botón "🔑 Contraseña" permite asignar una
   nueva a cualquier usuario que haya perdido la suya.
6. **Entra como empleado.** Los botones de borrado desaparecen y el menú de
   Informes ya no está. Y si intentas colarte escribiendo la URL a mano, tampoco
   te deja.

---

## Cómo está hecho

PHP 8 sin framework, MariaDB, JavaScript sin librerías, HTML y CSS. Sin
dependencias externas: se descarga y funciona. La interfaz se adapta al móvil.

```
carniceria-almacen/
├── index.php · login.php · registro.php
├── actions/           Lógica de negocio (procesan los formularios)
├── pages/             Vistas
├── includes/          Conexión, cabecera, permisos, caducidades
├── css/ · js/ · img/
└── sql/database.sql   Instalación completa con datos de ejemplo
```

---

## Algunas decisiones que tomé

**FEFO en vez de FIFO.** Lo lógico en un almacén normal es sacar lo que entró
antes. En productos frescos no: sacas lo que caduca antes, que no siempre es lo
mismo. La consulta ordena por fecha de caducidad.

**El despiece es una operación explícita.** Al principio calculaba las piezas
sobre la marcha en cada venta, aplicando porcentajes. No funcionaba: salían
cantidades imposibles, como poder vender más alitas de las que un pollo puede
dar. Convirtiéndolo en una operación que se registra, cada pieza pasa a tener kg
reales y vender es una simple resta.

**Archivar en lugar de borrar.** Borrar un producto con historial dejaría
movimientos huérfanos y descuadraría el balance. Las claves foráneas ya lo
impiden a nivel de base de datos, así que la aplicación ofrece archivarlo: sale
de en medio pero el histórico sigue intacto. El borrado definitivo existe, pero
avisa de lo que va a pasar.

**Los permisos se comprueban en el servidor.** Ocultar botones no es seguridad.
Cada acción sensible verifica el rol por su cuenta, así que escribir la URL a
mano no sirve de nada.

**Transacciones donde hacen falta.** Un despiece toca cinco tablas y una venta
tres. Van todas dentro de una transacción: si algo falla a mitad, no queda nada
descuadrado.

---

## Lo que le falta

Para ponerlo en producción de verdad faltaría:

- Tokens CSRF en los formularios
- HTTPS (ahora mismo las contraseñas viajan en claro)
- Límite de intentos de acceso fallidos
- Copias de seguridad automáticas

Lo que sí lleva: consultas preparadas contra inyección SQL, escapado de salida
contra XSS, contraseñas hasheadas con `password_hash()` y control de acceso por
rol en el servidor.

---

## Autor

Jesús Bejarano — Desarrollo de Aplicaciones Web
