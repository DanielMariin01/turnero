import { useEffect } from "react";
import { useNavigate } from "react-router-dom";

const EVENTOS = ["mousemove", "keydown", "click", "scroll", "touchstart"];

/** En el kiosco: si nadie toca la pantalla en el tiempo dado, regresa al inicio. */
export default function useVolverAlInicio(milisegundos = 20000) {
  const navigate = useNavigate();

  useEffect(() => {
    let temporizador;

    const reiniciar = () => {
      clearTimeout(temporizador);
      temporizador = setTimeout(() => navigate("/"), milisegundos);
    };

    EVENTOS.forEach((evento) => window.addEventListener(evento, reiniciar));
    reiniciar();

    return () => {
      clearTimeout(temporizador);
      EVENTOS.forEach((evento) => window.removeEventListener(evento, reiniciar));
    };
  }, [navigate, milisegundos]);
}
