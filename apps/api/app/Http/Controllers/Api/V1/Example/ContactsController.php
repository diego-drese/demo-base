<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Example;

use App\Domain\Example\Actions\ContactsSummary;
use App\Domain\Example\Models\Contact;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/** Contatos (EXEMPLO): o painel com gráficos e a foto. A lista e o cadastro são a tela Resource "contatos". */
final class ContactsController
{
    public function summary(ContactsSummary $summary): JsonResponse
    {
        return response()->json(['data' => $summary()]);
    }

    public function photo(Contact $contact): Response
    {
        abort_if($contact->photo_path === null || ! Storage::disk('local')->exists($contact->photo_path), 404);

        return Storage::disk('local')->response($contact->photo_path, headers: ['Cache-Control' => 'private, max-age=31536000, immutable']);
    }
}
