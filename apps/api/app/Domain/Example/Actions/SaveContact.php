<?php

declare(strict_types=1);

namespace App\Domain\Example\Actions;

use App\Domain\Example\Document;
use App\Domain\Example\Enums\ContactKind;
use App\Domain\Example\Models\Contact;
use App\Support\SafeHtml;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Cadastrar e alterar um contato (EXEMPLO de regra no domínio, ADR-016/026). A tela só valida o formato; aqui ficam as
 * regras: documento do tipo certo e válido, sem repetir; HTML limpo; foto guardada fora do público.
 */
final class SaveContact
{
    /**
     * @param  array<string, mixed>  $data  já validado pela tela
     */
    public function __invoke(?Contact $contact, array $data): Contact
    {
        $kind = ContactKind::from((string) $data['kind']);
        $document = ($data['document'] ?? null) ?: null;
        if ($document !== null) {
            if (strlen($document) !== ($kind === ContactKind::Person ? 11 : 14) || ! Document::valid($document)) {
                throw new DomainException($kind === ContactKind::Person ? 'CPF inválido.' : 'CNPJ inválido.');
            }
            $taken = Contact::query()->where('document', $document)->when($contact !== null, fn ($query) => $query->whereKeyNot($contact->id))->exists();
            if ($taken) {
                throw new DomainException('Já existe um contato com este documento.');
            }
        }

        $contact ??= new Contact;
        $contact->fill([
            'kind' => $kind,
            'name' => trim((string) $data['name']),
            'document' => $document,
            'email' => ($data['email'] ?? null) ? mb_strtolower(trim((string) $data['email'])) : null,
            'phone' => ($data['phone'] ?? null) ?: null,
            'postal_code' => ($data['postal_code'] ?? null) ?: null,
            'street' => ($data['street'] ?? null) ?: null,
            'district' => ($data['district'] ?? null) ?: null,
            'state_id' => $data['state_id'] ?? null,
            'city_id' => ($data['state_id'] ?? null) ? ($data['city_id'] ?? null) : null,
            'tags' => array_values(array_unique((array) ($data['tags'] ?? []))),
            'credit_limit_cents' => (int) ($data['credit_limit_cents'] ?? 0),
            'notes' => ($data['notes'] ?? null) ? SafeHtml::clean((string) $data['notes']) : null,
            'born_on' => ($data['born_on'] ?? null) ?: null,
        ])->save();

        $photo = $data['photo'] ?? null;
        if ($photo instanceof UploadedFile) {
            $path = $photo->storeAs('contacts', $contact->id.'.'.$photo->extension(), 'local');
            $contact->forceFill(['photo_path' => $path])->save();
        } elseif (($data['remove_photo'] ?? false) && $contact->photo_path !== null) {
            Storage::disk('local')->delete($contact->photo_path);
            $contact->forceFill(['photo_path' => null])->save();
        }

        return $contact;
    }
}
