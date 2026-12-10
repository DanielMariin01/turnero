<?php

return [

    /*
    | Consulta médica de urgencias: si es true, cada médico ve solo los pacientes que admisiones
    | dirigió a su consultorio. Mientras se normaliza el proceso queda en false (ven toda la cola),
    | para que no se pierdan los pacientes que ya estaban esperando sin consultorio.
    */
    'solo_mi_consultorio' => (bool) env('TURNOS_SOLO_MI_CONSULTORIO', false),

];
