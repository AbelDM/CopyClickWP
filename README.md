# CopyClickWP

Plugin profesional, accesible y ultraligero para WordPress que añade copia de código con un clic en bloques `<pre>` y etiquetas `<code>` en línea.

![Versión](https://img.shields.io/badge/version-1.0.1-blue.svg)
![WordPress](https://img.shields.io/badge/WordPress-5.8%2B-21759b.svg)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)
![Licencia](https://img.shields.io/badge/License-GPL--2.0--or--later-green.svg)

---

## Características principales

- **Diferenciación automática (`<pre>` vs `<code>` en línea):**
  - En bloques `<pre>`: muestra un botón flotante accesible en la esquina superior derecha (siempre visible, solo al hacer *hover* o clic directo en el bloque) y un *badge* discreto con el lenguaje detectado (`PHP`, `JS`, `CSS`, `HTML`, `Bash`, `SQL`, etc.).
  - En etiquetas `<code>` en línea dentro de párrafos: permite copiar con clic directo mostrando un *tooltip* limpio (`¡Copiado!`) sin superponer botones.
- **Tooltip configurable al pasar el cursor (hover):** Muestra un aviso discreto (por defecto: *"Este texto se puede copiar"*) al pasar el cursor sobre bloques `<pre>` o códigos `<code>` copiables, personalizable o desactivable desde ajustes.
- **Limpieza inteligente al copiar:**
  - Ignora números de línea generados por resaltadores de sintaxis (Prism, Highlight.js, etc.).
  - Opción para limpiar símbolos de prompt de terminal (`$ `, `> `) al inicio de cada línea.
- **Portapapeles moderno + Fallback seguro:** Usa `navigator.clipboard.writeText()` con respaldo automático mediante `document.execCommand('copy')` para entornos HTTP o navegadores antiguos.
- **Accesibilidad (A11y):** Botón nativo `<button type="button">` navegable con teclado (`Enter` / `Espacio`), atributos `aria-label` y región `aria-live="polite"` para lectores de pantalla.
- **Rendimiento (WPO):** Carga condicional de CSS y JS únicamente cuando la página o entrada contiene `<pre>` o `<code>` (sin jQuery y con `defer`), con opción para forzar carga global si se usa en widgets o footer.
- **Compatibilidad universal:** Gutenberg, Classic Editor, WPBakery Page Builder, Elementor y contenido dinámico cargado por AJAX, pestañas o acordeones (`MutationObserver` ligero).
- **Exclusión granular:** Añade la clase CSS `.no-copy` a cualquier bloque o contenedor para desactivar la copia en ese elemento.
- **Panel de ajustes con vista previa en vivo:** Configura selectores, modos, textos y temas (*Claro*, *Oscuro* o *Personalizado*) viendo los cambios en tiempo real antes de guardar, con botón de restauración por defecto.
- **Actualizaciones automáticas nativas:** Integrado con el actualizador de WordPress y enlace directo **"Buscar actualizaciones"** en la lista de plugins.

---

## Instalación

1. Descarga el archivo `copyclickwp.zip` desde la sección de [Releases](https://github.com/AbelDM/CopyClickWP/releases).
2. En el administrador de WordPress ve a **Plugins → Añadir nuevo → Subir plugin**.
3. Selecciona el archivo ZIP, haz clic en **Instalar ahora** y luego en **Activar**.
4. Configura el plugin desde **Ajustes → CopyClickWP**.

---

## Exclusión de bloques

Para evitar que CopyClickWP actúe sobre un bloque o sección específica, agrega la clase `no-copy`:

```html
<pre class="no-copy"><code>Este bloque no mostrará el botón de copiar.</code></pre>
```

---

## Seguridad

Desarrollado siguiendo estándares **OWASP** y **WordPress Coding Standards**:

- Bloqueo de acceso directo (`ABSPATH`) en todos los archivos PHP.
- Verificación de permisos (`manage_options` / `update_plugins`) y *nonces* en todos los formularios y acciones.
- Sanitización estricta de entradas y escapado de salidas.
- Limpieza completa de opciones y transients al desinstalar (`uninstall.php`).

---

## Estructura del proyecto

```text
copyclickwp/
├── copyclickwp.php
├── uninstall.php
├── update.json
├── README.md
├── includes/
│   ├── class-ccwp-settings.php
│   ├── class-ccwp-frontend.php
│   └── class-ccwp-updater.php
└── assets/
    ├── css/
    │   ├── copyclickwp.css
    │   └── admin.css
    ├── js/
    │   ├── copyclickwp.js
    │   └── admin.js
    └── images/
        └── icon.svg
```

---

## Historial de cambios

### 1.0.1
- Nuevo tooltip configurable al pasar el cursor sobre bloques `<pre>` y códigos `<code>` copiables (por defecto: *"Este texto se puede copiar"*).
- Campo **Tooltip al pasar el cursor** en **Ajustes → CopyClickWP** conectado a la vista previa en vivo (dejar vacío para ocultar).

### 1.0.0
- Lanzamiento inicial de CopyClickWP.

---

## Soporte y autor

- **Autor:** Abel Daza
- **Soporte técnico / WhatsApp:** [+51 994447715](https://wa.me/51994447715)
- **Repositorio de actualizaciones:** [AbelDM/wp-plugins-updates](https://github.com/AbelDM/wp-plugins-updates)
