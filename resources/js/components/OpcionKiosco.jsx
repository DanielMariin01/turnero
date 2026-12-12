import { motion } from "framer-motion";

/**
 * Opción grande y táctil del kiosco: imagen arriba sobre blanco, nombre en una franja de color, borde y pulso alrededor.
 * Con `esIcono` la imagen se muestra completa (para dibujos); si no, llena el espacio (para fotos).
 */
export default function OpcionKiosco({ titulo, imagen, orden, esIcono = false, onClick }) {
  return (
    <motion.div
      initial={{ opacity: 0, y: 16 }}
      animate={{ opacity: 1, y: 0, transition: { delay: orden * 0.08 } }}
      className="relative flex"
    >
      {/* Pulso: un aro que crece y se desvanece. */}
      <motion.span
        aria-hidden="true"
        className="pointer-events-none absolute inset-0 rounded-2xl border-4 border-primario"
        animate={{ scale: [1, 1.09], opacity: [0.9, 0] }}
        transition={{ duration: 1.5, ease: "easeOut", repeat: Infinity }}
      />

      <motion.button
        type="button"
        onClick={onClick}
        whileTap={{ scale: 0.96 }}
        className="relative flex w-full flex-col overflow-hidden rounded-2xl border-4 border-primario bg-white text-primario shadow-submenu focus:outline-none focus-visible:ring-4 focus-visible:ring-primario focus-visible:ring-offset-4"
      >
        <img
          src={imagen}
          alt=""
          className={`h-[32vh] max-h-80 min-h-[8rem] w-full ${esIcono ? "object-contain p-3" : "object-cover"}`}
        />
        <span className="flex w-full flex-1 items-center justify-center bg-primario px-3 py-4 text-kiosco-menu font-bold text-white desk:min-h-[6rem]">
          {titulo}
        </span>
      </motion.button>
    </motion.div>
  );
}
