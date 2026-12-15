# Kattuy Leads

Plugin de WordPress de [Puyu](https://puyu.ec): un chat guiado de Kattuy que recibe leads (nombre, teléfono, correo, interés) o lleva la conversación a WhatsApp.

- Botón flotante con el bot de Kattuy, logo y colores propios de cada empresa.
- Los leads se guardan en WordPress (Kattuy Leads › Leads), con aviso por correo, exportación CSV y webhook opcional.
- Vista previa web y móvil en Ajustes.

## Instalación
Descarga el zip del código (botón *Code › Download ZIP*) o `kattuy-leads.zip` de un release, y súbelo en WordPress › Plugins › Añadir nuevo › Subir plugin.

## Actualizaciones
El plugin revisa las versiones publicadas en este repositorio. Cuando hay una nueva, aparece en Plugins con "Actualizar ahora".

Para publicar una versión basta con subir el número en `kattuy-leads.php` (cabecera `Version:` y `KTL_VERSION`) y en `readme.txt`, y llevarlo a la rama `main`. Los sitios lo ven en unas 6 horas, o al momento con "Buscar actualizaciones" en Plugins. Un release con etiqueta `vX.Y.Z` también sirve (se toma la versión más alta de las dos).
