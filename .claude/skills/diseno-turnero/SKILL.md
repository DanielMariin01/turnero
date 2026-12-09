---
name: diseno-turnero
description: Paleta de colores, tipografía, layout, bordes y sombras oficiales (los mismos del Portal Corporativo) para toda interfaz nueva o modificada del Turnero / Admisiones: pantallas de turnos, login, paneles en React y vistas Blade. Úsala siempre que se cree o cambie algo visual.
---

# Diseño del Turnero (mismo sistema visual del Portal Corporativo)

Aplicar en cualquier pantalla, componente, vista Blade o estilo nuevo. No inventar colores ni tamaños fuera de esta guía.

## Paleta de colores

| Índice | Fondo   | Título  | Botón / token  |
|--------|---------|---------|----------------|
| 0      | #EEF0F9 | #5B6BB1 | bg-primario    |
| 1      | #E6F7F7 | #00A09B | bg-secundario  |
| 2      | #EAF1F8 | #587EAC | bg-acento      |
| 3      | #FFF8EC | #D97706 | bg-amber-600   |
| 4      | #F0FDF4 | #16A34A | bg-green-600   |

- `primario` = #5B6BB1, `secundario` = #00A09B, `acento` = #587EAC.
- En CSS usar variables (`--primario`, `--secundario`, `--acento`); en Tailwind/React usar los tokens, no hex sueltos.
- Fondo de página: blanco. El fondo de las pantallas de turnos y del login ya definido en el proyecto se mantiene.

## Tipografía

- Familia sans: **Asap**, y después las fuentes sans por defecto de Tailwind (`font-family: 'Asap', ui-sans-serif, system-ui, sans-serif`).
- Archivos locales en `public/fonts/asap/` (400, 600, 700, formato woff2).
- Tamaños personalizados:
  - `text-cuerpo`: 14px / 20px
  - `text-menu`: 15px / 16px
  - `text-submenu`: 12px / 16px
  - `text-topbar`: 12px / 16px

## Layout

- `max-w-portal`: 1260px.
- Breakpoint `desk`: 959px (escritorio desde 959px; por debajo, móvil apilado).

## Bordes y sombras

- `rounded-cabecera`: 5px.
- `shadow-cabecera`: `0 2px 4px 0 rgba(0,0,0,.09)`.
- `shadow-submenu`: `0 2px 4px 2px rgba(0,0,0,.09)`.

## Configuración Tailwind equivalente

```js
theme: { extend: {
  colors: { primario: '#5B6BB1', secundario: '#00A09B', acento: '#587EAC' },
  fontFamily: { sans: ['Asap', ...defaultTheme.fontFamily.sans] },
  fontSize: { cuerpo: ['14px','20px'], menu: ['15px','16px'], submenu: ['12px','16px'], topbar: ['12px','16px'] },
  maxWidth: { portal: '1260px' },
  screens: { desk: '959px' },
  borderRadius: { cabecera: '5px' },
  boxShadow: { cabecera: '0 2px 4px 0 rgba(0,0,0,.09)', submenu: '0 2px 4px 2px rgba(0,0,0,.09)' },
}}
```

## Login (referencia ya implementada)

- Vista: `resources/views/filament/login/documento.blade.php` (copia del login de `C:\xampp\htdocs\portal-corporativo`): fondo celeste `#E1EEFF` con formas difusas e íconos de salud, tarjeta dividida de 48rem (imagen a la izquierda solo en escritorio, formulario blanco a la derecha), imagen `public/imagenes/login/imagenLogin.png`, logo `logo2.png`, botón "Login" con borde primario.
- Solo pide número de documento (columna `users.cedula`); entra si existe y el usuario está activo.

## Reglas al usar esta skill

1. Los ids y la lógica JS de las pantallas de turnos (sonido, polling) no se tocan al cambiar estilos.
2. Mantener unidades `vh/vw` en las pantallas de TV para que no haya scroll.
3. Panel de administración de Filament: su color primario (turquesa `#00B5B5`) se queda como está salvo que se pida cambiarlo.

## Panel del personal (React, `/panel`)

- Menú igual al de `C:\xampp\htdocs\AuroraQ`: carril de íconos siempre visible (64 px) que se expande a 256 px con la hamburguesa, sobre fondo oscuro (`primario-800`); el ítem activo va en `secundario-600`; "Cerrar sesión" abajo en rojo suave.
- Íconos: **Material Icons** (componente `Icono` en `resources/js/panel/ui.jsx`; fuente local en `public/fonts/material-icons/`). Siempre con `translate="no"`: el traductor del navegador cambia el nombre del ícono y lo rompe.
- Cada turno se muestra como tarjeta (borde izquierdo del color del estado), con resumen de contadores arriba; no usar tablas estilo Filament.
- Colores de estado: en espera = ámbar, llamado = verde, por facturar = acento, prioridad alta = rojo.
