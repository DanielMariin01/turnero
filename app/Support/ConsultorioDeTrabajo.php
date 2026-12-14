<?php

namespace App\Support;

use App\Models\Consultorio;

/**
 * Consultorio en el que un médico está trabajando durante su sesión. Lo elige al entrar al panel
 * y se olvida al cerrar sesión. Los administradores no eligen: conservan los selectores de siempre.
 */
final class ConsultorioDeTrabajo
{
    public const SESION = 'consultorio_trabajo';

    /** Panel => rol médico que lo usa y área de los consultorios que puede elegir. */
    private const PANELES = [
        'medico' => ['rol' => 'medico', 'area' => 'consulta_externa'],
        'consultorio-urgencias' => ['rol' => 'medico_urgencias', 'area' => 'urgencias'],
        'consulta-medica-urgencias' => ['rol' => 'medico_consulta_urgencias', 'area' => 'consulta_medica_urgencias'],
        'consulta-medica-prepagada' => ['rol' => 'medico_consulta_prepagada', 'area' => 'consulta_medica_urgencias'],
    ];

    private const TITULOS = [
        'consulta_externa' => 'Consulta externa',
        'urgencias' => 'Triage',
        'consulta_medica_urgencias' => 'Consulta médica de urgencias',
    ];

    /** ¿Este usuario debe elegir consultorio para usar este panel? */
    public static function aplica(string $panel): bool
    {
        $usuario = auth()->user();
        $definicion = self::PANELES[$panel] ?? null;

        return $usuario !== null && $definicion !== null
            && ! $usuario->hasRole(AreaDeTrabajo::ROL_ADMINISTRADOR)
            && $usuario->hasRole($definicion['rol']);
    }

    /** @return list<string> Paneles médicos del usuario. */
    public static function paneles(): array
    {
        return array_values(array_filter(array_keys(self::PANELES), self::aplica(...)));
    }

    /** @return list<string> Áreas de consultorios que el usuario puede elegir. */
    public static function areas(): array
    {
        return array_values(array_unique(array_map(fn ($panel) => self::PANELES[$panel]['area'], self::paneles())));
    }

    /** Consultorio elegido en esta sesión, si todavía es válido para el usuario. */
    public static function actual(): ?Consultorio
    {
        $id = session(self::SESION);

        return $id ? Consultorio::whereIn('area', self::areas())->find($id) : null;
    }

    public static function elegir(int $id): void
    {
        session([self::SESION => $id]);
        // Al cambiar de consultorio ya no se vuelve a llamar al paciente del anterior.
        session()->forget('ultimo_llamado');
    }

    /**
     * Consultorio que fija el panel. Null si el usuario no tiene que elegir (administrador, admisiones).
     * Si debe elegir y no lo ha hecho (o eligió uno de otra área), la petición se rechaza.
     */
    public static function exigir(string $panel): ?int
    {
        if (! self::aplica($panel)) {
            return null;
        }

        $consultorio = self::actual();
        abort_unless($consultorio && $consultorio->area === self::PANELES[$panel]['area'], 409, 'Selecciona el consultorio en el que vas a trabajar.');

        return $consultorio->getKey();
    }

    /** ¿El panel sirve para el consultorio elegido? Los paneles que no son médicos siempre sirven. */
    public static function visible(string $panel): bool
    {
        $actual = self::actual();

        return ! self::aplica($panel) || ! $actual || $actual->area === self::PANELES[$panel]['area'];
    }

    /** Estado sin selección de consultorio (mientras el usuario todavía no elige su área). */
    public static function estadoVacio(): array
    {
        return ['requiere' => false, 'actual' => null, 'inicio' => null, 'grupos' => []];
    }

    /** Lo que el panel necesita para pintar la selección de consultorio. */
    public static function estado(): array
    {
        $areas = self::areas();
        $actual = self::actual();
        $porArea = Consultorio::whereIn('area', $areas)->get()
            ->sortBy('nombre', SORT_NATURAL | SORT_FLAG_CASE)
            ->groupBy('area');

        return [
            'requiere' => $areas !== [],
            'actual' => $actual ? ['id' => $actual->getKey(), 'nombre' => $actual->nombre, 'ubicacion' => $actual->ubicacion] : null,
            // Primer panel médico que corresponde al consultorio elegido.
            'inicio' => $actual ? (array_values(array_filter(self::paneles(), self::visible(...)))[0] ?? null) : null,
            'grupos' => array_map(fn ($area) => [
                'area' => $area,
                'titulo' => self::TITULOS[$area],
                'consultorios' => ($porArea[$area] ?? collect())->map(fn ($c) => ['id' => $c->getKey(), 'nombre' => $c->nombre, 'ubicacion' => $c->ubicacion])->values(),
            ], $areas),
        ];
    }
}
