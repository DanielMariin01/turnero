/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./resources/**/*.blade.php",
    "./resources/**/*.js",
    "./resources/**/*.jsx",
    "./resources/**/*.vue",
  ],
  theme: {
  extend: {
      // ── Diseño del panel del personal (ver .claude/skills/diseno-turnero) ──
      fontFamily: { asap: ['Asap', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
      fontSize: {
        cuerpo: ['14px', '20px'],
        menu: ['15px', '16px'],
        submenu: ['12px', '16px'],
        topbar: ['12px', '16px'],
      },
      maxWidth: { portal: '1260px' },
      screens: { desk: '959px' },
      borderRadius: { cabecera: '5px' },
      boxShadow: {
        cabecera: '0 2px 4px 0 rgba(0, 0, 0, 0.09)',
        submenu: '0 2px 4px 2px rgba(0, 0, 0, 0.09)',
      },
      colors: {
        primario: { DEFAULT: '#5B6BB1', claro: '#EEF0F9', 600: '#4e5c98', 700: '#404b7c', 800: '#313a60' },
        secundario: { DEFAULT: '#00A09B', claro: '#E6F7F7', 600: '#008a85' },
        acento: { DEFAULT: '#587EAC', claro: '#EAF1F8' },
        'ambar-claro': '#FFF8EC',
        'verde-claro': '#F0FDF4',
        tinta: '#3E4043',
        color: { // 👈 Nombre de tu paleta
          '50': '#E0F7F7',
          '100': '#B3EAEA',
          '200': '#80DDDD',
          '300': '#4DCFCF',
          '400': '#26C2C2',
          '500': '#00B5B5', // principal
          '600': '#009E9E',
          '700': '#008787',
          '800': '#006F6F',
          '900': '#005858',
        },
      },
    },
  },
  plugins: [],
}

