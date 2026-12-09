<?php

use App\Mail\CodigoAccesoMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Buzón en memoria para los códigos de acceso por correo (el envío va por la cola).
 * `mensajes` lista [destinatario, texto] de cada código enviado y `ultimoCodigo()` devuelve el último.
 */
function buzonFalso(): object
{
    Mail::fake();

    return new class
    {
        /** @return list<array{0: string, 1: string}> */
        public function __get(string $nombre): array
        {
            return Mail::queued(CodigoAccesoMail::class)
                ->map(fn (CodigoAccesoMail $correo): array => [
                    (string) ($correo->to[0]['address'] ?? ''),
                    "Tu código es {$correo->codigo}",
                ])->values()->all();
        }

        public function ultimoCodigo(): string
        {
            $mensajes = $this->mensajes;
            preg_match('/\d{6}/', end($mensajes)[1], $coincidencia);

            return $coincidencia[0];
        }
    };
}
