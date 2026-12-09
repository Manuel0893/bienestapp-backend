<?php

namespace App\Enums;

use Illuminate\Support\Str;

/**
 * Temas generales que se detectan en el chat de apoyo por palabras clave. Al equipo solo llega
 * la etiqueta del tema (nunca el texto de la persona), y solo si ya tiene un caso abierto.
 */
enum TemaChat: string
{
    case Sueno = 'sueno';
    case CargaLaboral = 'carga_laboral';
    case ConflictoLaboral = 'conflicto_laboral';
    case Familia = 'familia';
    case AnimoBajo = 'animo_bajo';
    case Ansiedad = 'ansiedad';
    case DolorFisico = 'dolor_fisico';
    case Economico = 'economico';
    case Aislamiento = 'aislamiento';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Sueno => 'Sueño',
            self::CargaLaboral => 'Carga laboral',
            self::ConflictoLaboral => 'Conflicto en el trabajo',
            self::Familia => 'Familia',
            self::AnimoBajo => 'Ánimo bajo',
            self::Ansiedad => 'Ansiedad o estrés',
            self::DolorFisico => 'Dolor físico',
            self::Economico => 'Preocupación económica',
            self::Aislamiento => 'Aislamiento',
        };
    }

    /**
     * Palabras o frases que activan el tema, sin tildes y en minúsculas. Se buscan como parte del
     * texto, así que "estres" también encuentra "estresado". Es una lista inicial: debe revisarla
     * un psicólogo.
     *
     * @return list<string>
     */
    public function palabras(): array
    {
        return match ($this) {
            self::Sueno => ['insomnio', 'no puedo dormir', 'no duermo', 'duermo mal', 'duermo poco', 'pesadilla', 'no pegue ojo'],
            self::CargaLaboral => ['sobrecarga', 'mucho trabajo', 'demasiado trabajo', 'horas extra', 'no doy abasto', 'agotado', 'agotada', 'turnos largos', 'sin descanso'],
            self::ConflictoLaboral => ['jefe', 'jefa', 'acoso', 'maltrato', 'me gritan', 'me grito', 'hostil', 'companeros me', 'discriminacion', 'amenaza'],
            self::Familia => ['mi familia', 'mi pareja', 'mi esposo', 'mi esposa', 'mis hijos', 'mi hijo', 'mi hija', 'separacion', 'divorcio', 'discusion en casa'],
            self::AnimoBajo => ['tristeza', 'triste', 'deprimid', 'depresion', 'sin animo', 'sin ganas', 'vacio', 'desesperanza', 'llorar', 'lloro'],
            self::Ansiedad => ['ansiedad', 'ansioso', 'ansiosa', 'estres', 'angustia', 'nervios', 'ataque de panico', 'panico', 'preocupado', 'preocupada'],
            self::DolorFisico => ['dolor de espalda', 'dolor de cabeza', 'migrana', 'me duele', 'lesion', 'dolor cronico', 'dolor muscular'],
            self::Economico => ['deuda', 'no me alcanza la plata', 'problemas de plata', 'problemas economicos', 'despido', 'me van a echar', 'finiquito'],
            self::Aislamiento => ['estoy solo', 'estoy sola', 'me siento solo', 'me siento sola', 'nadie me escucha', 'no tengo con quien hablar', 'me aislo'],
        };
    }

    /**
     * Temas que aparecen en el texto. `Str::ascii` quita las tildes y `Str::lower` pasa a minúsculas,
     * así "Sueño" y "sueno" se comparan igual.
     *
     * @return list<self>
     */
    public static function detectar(string $texto): array
    {
        $normalizado = Str::lower(Str::ascii($texto));

        // array_values reordena los índices (0, 1, 2…): en TS sería `.filter(...)` sobre un arreglo.
        return array_values(array_filter(
            self::cases(),
            fn (self $tema): bool => Str::contains($normalizado, $tema->palabras()),
        ));
    }
}
