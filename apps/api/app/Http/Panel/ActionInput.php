<?php

declare(strict_types=1);

namespace App\Http\Panel;

use App\Domain\Identity\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Valida o que foi digitado num formulário de ação pelos Fields que o servidor descreveu. Além das regras de cada
 * campo, confere que todo valor de select2 existe na fonte E vale para o campo de que depende (cidade de outro estado
 * não passa).
 */
final class ActionInput
{
    /**
     * @param  list<Field>  $fields
     * @return array<string, mixed>
     */
    public static function validate(Request $request, User $user, array $fields): array
    {
        $rules = [];
        foreach ($fields as $field) {
            $rules += $field->validation();
        }
        $attributes = [];
        foreach ($fields as $field) {
            if ($field->isInput()) {
                $attributes[$field->key] = mb_strtolower($field->label);
            }
        }

        $data = validator($request->all(), $rules, [], $attributes)->validate();

        foreach ($fields as $field) {
            if ($field->type !== 'select2' || ! array_key_exists($field->key, $data) || $data[$field->key] === null || $data[$field->key] === []) {
                continue;
            }
            $source = Screens::options((string) $field->source());
            if ($source === null) {
                throw new \LogicException("Fonte de opções '{$field->source()}' não registrada em config/screens.php.");
            }

            $params = [];
            $dependsOn = $field->toArray()['depends_on'] ?? null;
            if (is_array($dependsOn)) {
                $params[$dependsOn['param']] = array_map('strval', (array) ($data[$dependsOn['field']] ?? []));
            }

            $values = array_values(array_unique(array_map('strval', (array) $data[$field->key])));
            $found = $source->query($user, $params)->whereKey($values)->count();
            if ($found !== count($values)) {
                throw ValidationException::withMessages([$field->key => 'Escolha '.mb_strtolower($field->label).' da lista.']);
            }
        }

        return $data;
    }
}
