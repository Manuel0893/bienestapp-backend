<?php

namespace App\Services;

use App\Enums\TipoDestino;
use App\Models\AppUser;
use App\Models\Caso;
use App\Models\DestinoDerivacion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Sugiere a qué destinos derivar un caso. No deriva: eso lo hace CasoService::derivar().
 */
class DerivacionService
{
    /**
     * Destinos de alcance nacional (Mutual y líneas de ayuda) más los que atienden
     * en la comuna del usuario (red pública y otros).
     *
     * @return Collection<int, DestinoDerivacion>
     */
    public function destinosSugeridos(Caso $caso): Collection
    {
        return $this->destinosParaUsuario($caso->appUser);
    }

    /**
     * Lo mismo que `destinosSugeridos`, pero a partir del usuario (no necesita un caso).
     *
     * @return Collection<int, DestinoDerivacion>
     */
    public function destinosParaUsuario(AppUser $appUser): Collection
    {
        $comunaId = $appUser->comuna_id;

        // array_map aplica una función a cada elemento, como `.map()` en TS.
        // `fn (...) => ...` es una función flecha; a diferencia de `function`, no necesita `use`.
        $nacionales = array_map(
            fn (TipoDestino $tipo): string => $tipo->value,
            [TipoDestino::Mutual, TipoDestino::LineaAyuda],
        );

        return DestinoDerivacion::query()
            ->where(function (Builder $consulta) use ($comunaId, $nacionales): void {
                $consulta
                    ->whereIn('tipo', $nacionales)
                    ->orWhereHas('comunas', fn (Builder $comunas) => $comunas->whereKey($comunaId));
            })
            ->orderBy('tipo')
            ->orderBy('nombre')
            ->get();
    }
}
