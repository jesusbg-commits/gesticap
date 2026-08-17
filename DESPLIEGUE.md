# Subir la aplicación a un hosting gratuito

> **Desplegado en:** http://gestica-almacen.infinityfreeapp.com
> (cuenta `if0_42664002` en InfinityFree, base de datos en `sql201.infinityfree.com`)

El objetivo es tener un enlace que cualquiera pueda abrir y probar sin instalar
nada. Con InfinityFree se tarda unos 20 minutos la primera vez.

Sirve igual para AwardSpace o cualquier hosting con PHP y MySQL: solo cambian
los nombres de los menús.

---

## 1. Crear la cuenta

Entra en [infinityfree.com](https://www.infinityfree.com/) y regístrate. No pide
tarjeta.

Una vez dentro, **Create Account**. Te pedirá elegir un subdominio; algo del
estilo:

```
gestica.infinityfreeapp.com
```

El alta tarda unos minutos en activarse. Mientras, ve preparando el resto.

---

## 2. Crear la base de datos

En el panel: **MySQL Databases**.

Escribe un nombre corto (`carniceria`, por ejemplo) y dale a crear. El hosting le
pondrá un prefijo, así que el nombre real acabará siendo algo como
`if0_31234567_carniceria`.

Apunta los cuatro datos que te muestra, que hacen falta enseguida:

- **Hostname** — algo tipo `sql104.infinityfree.com`
- **Database name** — `if0_31234567_carniceria`
- **Username** — `if0_31234567`
- **Password** — la de tu cuenta de InfinityFree

---

## 3. Importar las tablas

En el panel, **phpMyAdmin** (junto a la base de datos que acabas de crear).

Una vez dentro:

1. Selecciona tu base de datos en la lista de la izquierda
2. Pestaña **Importar**
3. Elige el archivo `sql/database-hosting.sql` del proyecto

> Importante: en el hosting va **database-hosting.sql**, no `database.sql`. El
> segundo intenta crear la base de datos, y eso los hostings gratuitos no lo
> permiten (la creas tú desde el panel).

4. **Continuar**

Deberían aparecer las 11 tablas con los datos de ejemplo.

---

## 4. Configurar la conexión

En la carpeta `includes/` del proyecto hay un archivo llamado
`db.config.example.php`. Haz una copia y llámala **`db.config.php`**.

Ábrela y pon los datos del paso 2:

```php
return [
    'host' => 'sql104.infinityfree.com',
    'user' => 'if0_31234567',
    'pass' => 'tu-contraseña',
    'name' => 'if0_31234567_carniceria',
];
```

Ese archivo está en el `.gitignore`, así que no se sube al repositorio y tus
credenciales no quedan publicadas.

---

## 5. Subir los archivos

En el panel, **File Manager** (o por FTP con FileZilla, si te resulta más cómodo
para subir muchos archivos).

Todo va dentro de la carpeta **`htdocs`**. Sube el contenido del proyecto, no la
carpeta que lo contiene: `index.php` tiene que quedar directamente dentro de
`htdocs`, no en `htdocs/gestica/index.php`.

Debería quedar así:

```
htdocs/
├── index.php
├── login.php
├── logout.php
├── registro.php
├── actions/
├── pages/
├── includes/     (con tu db.config.php dentro)
├── css/ · js/ · img/
└── sql/
```

Si usas el File Manager de la web, lo más rápido es subir un ZIP con todo y
descomprimirlo allí.

---

## 6. Probar

Abre tu dirección:

```
http://gestica.infinityfreeapp.com
```

Y entra con los usuarios de prueba:

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | `admin@gestica.com` | `admin123` |
| Empleado | `empleado@gestica.com` | `empleado123` |

---

## 7. Poner el enlace en el README

Lo primero que se debe ver al abrir el repositorio:

```markdown
## Probarlo online

**[gestica.infinityfreeapp.com](http://gestica.infinityfreeapp.com)**

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | admin@gestica.com | admin123 |
| Empleado | empleado@gestica.com | empleado123 |
```

---

## Si algo falla

**"No se ha podido conectar con la base de datos"**
Los datos de `db.config.php` no cuadran. Revisa sobre todo el *hostname*: no es
`localhost`, es el servidor concreto que te asignaron (`sqlXXX.infinityfree.com`).

**Página en blanco**
Suele ser un error de PHP que el hosting oculta. Busca en el panel la opción de
ver el *error log*. También puede ser que falte algún archivo por subir.

**La web carga pero sin estilos**
No se subió la carpeta `css/`, o quedó en otro nivel.

**Sale una página de "aparcamiento" del hosting**
El dominio todavía se está activando. Suele tardar entre 15 minutos y un par de
horas la primera vez.

---

## Cosas a tener en cuenta

Un hosting gratuito tiene sus límites: puede ir lento, y algunos suspenden la
cuenta si no entras en varias semanas. Para enseñar un proyecto es más que
suficiente, pero conviene entrar de vez en cuando para que no se desactive.

Y como es una demo pública, cualquiera puede tocar los datos. Si alguien lo deja
hecho un desastre, se arregla reimportando `database-hosting.sql`: vuelve al
estado inicial.


---

## Tropiezos que me encontré

Anotados por si tengo que repetir el proceso o desplegarlo en otro sitio.

**Error 403 nada más subir.** Los archivos habían quedado en
`htdocs/gestica-web/` en vez de directamente en `htdocs/`. Al subir por FTP hay
que arrastrar el *contenido* de la carpeta, no la carpeta.

**Error 1044 al importar el SQL.** Estaba usando `database.sql`, que empieza con
`DROP DATABASE`. Los hostings gratuitos no permiten crear ni borrar bases de
datos por SQL: hay que crearla desde el panel y luego importar
`database-hosting.sql`, que solo trae las tablas.

**Error 1050 "la tabla ya existe".** De un intento anterior que llegó a crear
parte de las tablas. Se soluciona borrando todas las tablas desde phpMyAdmin
(desmarcando "habilitar revisión de claves foráneas", o no deja) y volviendo a
importar.

**Error 500 al iniciar sesión.** Al crear `db.config.php` se me quedó `?php` en
lugar de `<?php`. Sin la etiqueta de apertura, PHP trata el archivo como texto
plano y no devuelve la configuración.
