=== Kattuy Leads ===
Contributors: puyu
Tags: leads, whatsapp, contacto, crm, kattuy
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.3.2
License: GPLv2 or later

Chat flotante de Kattuy que conversa con el visitante, recoge sus datos paso a paso y lo lleva a WhatsApp o lo deja listo para el CRM.

== Descripción ==
* Botón flotante con el bot de Kattuy, globo de saludo y panel animado.
* WhatsApp con mensaje inicial (variables {sitio}, {pagina}, {nombre}).
* Formulario corto: nombre, teléfono o correo, interés (chips), mensaje y consentimiento.
* Cada lead se guarda en el escritorio (Kattuy Leads › Todos los leads), se avisa por correo y se puede exportar a CSV.
* Webhook opcional (JSON por POST) para enviar el lead a Kattuy u otro sistema.
* Antispam sin captcha: campo trampa, tiempo mínimo y límite por IP.
* Eventos para analítica: generate_lead y contact (gtag) / kattuy_lead y kattuy_whatsapp_click (dataLayer).
* Cualquier enlace a #kattuy-leads abre el panel (por ejemplo, el botón "Hablemos").

== Instalación ==
1. Plugins › Añadir nuevo › Subir plugin › kattuy-leads.zip › Instalar › Activar.
2. Kattuy Leads › Ajustes: revisa WhatsApp, correo de aviso e intereses.

== Actualizaciones ==
El plugin busca versiones nuevas en GitHub (puyubi/kattuy-leads) y las ofrece en Plugins con "Actualizar ahora".
En la fila del plugin hay un enlace "Buscar actualizaciones" para revisar al instante.

== Registro de cambios ==
= 1.3.2 =
* Con un color principal claro, los textos y botones se oscurecen solos para que se lean bien.
* Sin barra de desplazamiento en la caja de texto mientras el mensaje es corto.

= 1.3.1 =
* En Plugins se ve si la versión está al día o si el servidor no logró consultar GitHub.

= 1.3.0 =
* Las respuestas rápidas van dentro del chat y se desplazan con la conversación.
* Kattuy animado: respira, mira a los lados, parpadea y saluda.
* Sonido suave de aviso cuando Kattuy escribe (se puede apagar).
* La caja de texto crece y no corta el mensaje; los textos largos de Ajustes se ven completos.
* Actualizaciones también desde la rama main de GitHub.

= 1.2.0 =
* Chat guiado: Kattuy saluda, pregunta qué necesita, el nombre y cómo prefiere seguir (WhatsApp o que lo contacten), paso a paso como en WhatsApp.
* Respuestas rápidas, indicador de "escribiendo…", validación amable del teléfono y correo.
* También se guarda el lead cuando el visitante elige seguir por WhatsApp (canal WhatsApp en la lista de leads y en el webhook).
* Vista previa en Ajustes con el chat funcionando.
= 1.1.0 =
* Panel más compacto: Enviar siempre visible, campos en una columna, intereses en una lista.
* Logo de la empresa, color principal y color de cabecera propios.
* Vista previa en vivo (web y móvil) en Ajustes.
* Correo y mensaje opcionales (se activan en Ajustes).
* Actualizaciones automáticas desde GitHub.
= 1.0.0 =
* Primera versión.
