<?php

use Illuminate\Console\Command;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Las tareas corren con `Schedule::call()` y no con `Schedule::command()`:
 * `command()` lanza otro PHP con proc_open, y en el hosting compartido el límite
 * de procesos lo rechaza cada tanto (`posix_spawn() failed: Operation not
 * permitted`): el log dice que la tarea falló, pero nunca arrancó. `call()` corre
 * en el mismo proceso. El `name()` es obligatorio para `withoutOverlapping()` y
 * es lo que muestra `schedule:list`.
 */
$tarea = fn (string $comando, array $parametros = []): Closure => fn (): bool => Artisan::call($comando, $parametros) === Command::SUCCESS;

// Consolidación horaria de los eventos de analítica en agregados diarios.
Schedule::call($tarea('analytics:rollup'))->name('analytics:rollup')->hourly();

/*
 * Reset nocturno de la demo pública: deja la cuenta compartida como estaba,
 * borrando lo que hayan tocado los visitantes del día. Solo se registra en el
 * entorno de la demo; en la productiva el `when()` lo deja afuera.
 */
Schedule::call($tarea('demo:reset', ['--force' => true]))
    ->name('demo:reset')
    ->dailyAt(config('demo.reset_at'))
    ->when(fn () => (bool) config('demo.enabled'));
