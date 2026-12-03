# Despliegue en Plesk (crm.enfoque.media)

## Instalación inicial: un solo comando

Requisitos previos (ya hechos): el subdominio `crm.enfoque.media` existe y Git de Plesk ha bajado el código
del repositorio a su carpeta.

En la terminal del servidor, **como root**:

```bash
bash /var/www/vhosts/enfoque.media/crm.enfoque.media/bin/instalar.sh
```

Pide solo tu nombre y tu email; también se pueden pasar como argumentos:
`bash …/bin/instalar.sh "Nombre" email@enfoque.media`. El script hace todo lo demás:

- quita el chroot del acceso SSH de la suscripción (sin esto fallan los despliegues Git);
- pone la raíz del documento en `public/` y la versión de PHP más reciente (8.3 o superior);
- crea la base de datos MySQL `crm_enfoque` con su usuario y una contraseña aleatoria;
- genera el `.env`: URL, clave de la aplicación, token del formulario web y correo por el servidor de Plesk;
- instala las dependencias, crea las tablas y crea tu usuario administrador con una contraseña aleatoria;
- deja todos los archivos a nombre del usuario de la suscripción y comprueba que la web responde.

Al terminar muestra la URL, tu usuario y la contraseña. Se puede volver a ejecutar sin romper nada.

> Si algún ajuste de Plesk no se puede aplicar automáticamente, el script lo avisa con `!` y dice dónde hacerlo a mano.
> Si la base de datos ya la habías creado tú, te pedirá su nombre, usuario y contraseña.

## Despliegues posteriores

En Plesk → *Git* → *Configuración del repositorio* → **Acciones de despliegue adicionales**, una sola línea:

```bash
bash bin/desplegar.sh
```

Instala las dependencias, aplica las migraciones y regenera la caché, con el PHP correcto detectado solo.
Con el modo de despliegue automático, cada `git push` a `main` se publica solo.

## Datos fiscales de los PDF

Edita las variables `COMPANY_*` del `.env` (NIF, razón social, dirección, IBAN) y luego ejecuta `bash bin/desplegar.sh`
o pulsa *Desplegar ahora* para que se apliquen.

## Copias de seguridad

Incluye la base de datos `crm_enfoque` en el *Administrador de copias de seguridad* de Plesk.
Con la base de datos y el `.env` se restaura todo; los PDF se generan al vuelo.

No hace falta ninguna tarea programada.
