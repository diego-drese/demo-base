<?php

// Fixture do teste negativo de fronteira: NÃO é carregada pelo autoload, só lida pelo verificador.

namespace Fixture\Domain\Alpha;

use App\Http\Controllers\Controller;
use Fixture\Domain\Beta\Events\BetaHappened;
use Fixture\Domain\Beta\Models\BetaThing;
use Fixture\Domain\Beta\Ports\BetaDirectory;

final class UsesBeta
{
    public function run(BetaDirectory $directory, BetaHappened $event): void
    {
        BetaThing::query();
        \Fixture\Domain\Beta\Models\Secret::class;
        Controller::class;
    }
}
