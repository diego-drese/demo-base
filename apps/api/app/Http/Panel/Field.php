<?php

declare(strict_types=1);

namespace App\Http\Panel;

use App\Support\Time\LocalTime;
use BackedEnum;
use Carbon\CarbonImmutable;

/**
 * Um campo de formulário de uma ação ou do cadastro de um Resource (base: rodaro). O servidor descreve e valida; a
 * tela só desenha (FieldInput.vue, com os componentes de @demo-base/ui). Cada tipo vira um componente:
 *
 *   text/email → UiField · mask → UiField com máscara (só dígitos) · textarea/markdown → UiTextarea · richtext → UiRichText
 *   date/datetime → UiField de data · money → UiMoneyInput (CENTAVOS) · number · select → UiSelect
 *   select2 → UiSelect2 (busca no servidor, /api/v1/options/{fonte}) · boolean · file · note (só texto)
 */
final class Field
{
    /** @var list<mixed> */
    private array $rules = [];

    private bool $required = false;

    private mixed $default = null;

    private ?string $help = null;

    /** @var list<array{value: string|int, label: string, hint?: string}> */
    private array $options = [];

    /** @var array<string, mixed> */
    private array $extra = [];

    private function __construct(public readonly string $key, public readonly string $label, public readonly string $type) {}

    public static function text(string $key, string $label, int $max = 255): self
    {
        return (new self($key, $label, 'text'))->rules(['string', 'max:'.$max]);
    }

    public static function email(string $key, string $label): self
    {
        return (new self($key, $label, 'email'))->rules(['string', 'email', 'max:255']);
    }

    /**
     * Documento ou telefone com máscara na tela; chega e é guardado SÓ COM OS DÍGITOS.
     *
     * @param  'cpf'|'cnpj'|'cpf_cnpj'|'phone'|'cep'  $mask
     */
    public static function masked(string $key, string $label, string $mask): self
    {
        $digits = match ($mask) {
            'cpf' => 'digits:11',
            'cnpj' => 'digits:14',
            'cpf_cnpj' => 'regex:/^(\d{11}|\d{14})$/',
            'phone' => 'regex:/^\d{10,11}$/',
            'cep' => 'digits:8',
        };

        return (new self($key, $label, 'mask'))->rules(['string', $digits])->with(['mask' => $mask]);
    }

    public static function textarea(string $key, string $label, int $max = 2000): self
    {
        return (new self($key, $label, 'textarea'))->rules(['string', 'max:'.$max]);
    }

    /** Texto formatado (UiRichText). Limpe com App\Support\SafeHtml::clean() antes de salvar. */
    /**
     * Texto em Markdown (UiTextarea grande, letra de código): para textos longos com formatação mínima, como os termos.
     * Quem mostra converte com Str::markdown e limpa com SafeHtml (veja Domain/Terms/TermsText).
     */
    public static function markdown(string $key, string $label, int $max = 200000): self
    {
        return (new self($key, $label, 'textarea'))->rules(['string', 'max:'.$max])->with(['rows' => 18, 'monospace' => true])
            ->help('# Título · ## Subtítulo · **negrito** · _itálico_ · "- " no começo da linha faz uma lista, "1. " uma lista numerada · "> " citação · linha em branco separa os parágrafos.');
    }

    public static function richtext(string $key, string $label, int $max = 1000000): self
    {
        return (new self($key, $label, 'richtext'))->rules(['string', 'max:'.$max]);
    }

    public static function date(string $key, string $label): self
    {
        return (new self($key, $label, 'date'))->rules(['date']);
    }

    /**
     * Data e hora digitadas no fuso da instalação ("2026-11-24T14:30"). Leia SÓ com Field::moment(): ler no fuso local
     * sem converter guardaria como se fosse UTC.
     */
    public static function dateTime(string $key, string $label): self
    {
        return (new self($key, $label, 'datetime'))->rules(['date']);
    }

    /** "2026-11-24T14:30" (hora local de quem digitou) → instante em UTC, pronto para salvar (ADR-033). */
    public static function moment(string $value): CarbonImmutable
    {
        return app(LocalTime::class)->fromLocal($value);
    }

    /** Dinheiro em CENTAVOS (inteiro), como a tela manda e o banco guarda (ADR-012). Negativo só com $signed. */
    public static function money(string $key, string $label, bool $signed = false): self
    {
        return (new self($key, $label, 'money'))->rules(array_values(array_filter(['integer', $signed ? null : 'min:0'])))->with(['signed' => $signed]);
    }

    public static function number(string $key, string $label, float $min = 0, ?float $max = null, float $step = 1): self
    {
        return (new self($key, $label, 'number'))
            ->rules(array_values(array_filter(['numeric', 'min:'.$min, $max !== null ? 'max:'.$max : null])))
            ->with(['min' => $min, 'max' => $max, 'step' => $step]);
    }

    /**
     * Escolha numa lista curta e conhecida (UiSelect). `multiple()` para vários.
     *
     * @param  array<string|int, string|array{label: string, hint?: string|null, tag?: string|null, tone?: string|null}>  $options  valor => rótulo
     */
    public static function select(string $key, string $label, array $options): self
    {
        $field = new self($key, $label, 'select');
        $field->options = self::normalize($options);

        return $field->rules(['in:'.implode(',', array_keys($options))]);
    }

    /**
     * @param  class-string<BackedEnum>  $enum
     */
    public static function enum(string $key, string $label, string $enum): self
    {
        return self::select($key, $label, self::enumOptions($enum));
    }

    /**
     * valor => rótulo, usando o label() do enum quando houver.
     *
     * @param  class-string<BackedEnum>  $enum
     * @return array<string, string>
     */
    public static function enumOptions(string $enum): array
    {
        $options = [];
        foreach ($enum::cases() as $case) {
            $options[(string) $case->value] = method_exists($case, 'label') ? $case->label() : $case->name;
        }

        return $options;
    }

    /**
     * Escolha numa lista grande, buscada no servidor de 10 em 10 (UiSelect2). A fonte é uma classe de
     * app/Http/Options (config/screens.php). A validação confere que o valor existe na fonte.
     */
    public static function select2(string $key, string $label, string $source): self
    {
        return (new self($key, $label, 'select2'))->with(['source' => $source]);
    }

    /**
     * Vários itens marcados em grupos, com "marcar o grupo todo" (UiCheckboxGroups). Ex.: as permissões de um perfil.
     *
     * @param  array<string, array<string, string>>  $groups  grupo => [valor => rótulo]
     */
    public static function checkboxGroups(string $key, string $label, array $groups): self
    {
        $field = new self($key, $label, 'checkbox_groups');
        $values = [];
        $field->extra['groups'] = [];
        foreach ($groups as $group => $options) {
            $field->extra['groups'][] = ['label' => $group, 'options' => array_map(static fn ($value, $text) => ['value' => $value, 'label' => $text], array_keys($options), $options)];
            $values = [...$values, ...array_keys($options)];
        }
        $field->extra['multiple'] = true;

        return $field->rules(['in:'.implode(',', $values)]);
    }

    /** Um ícone do menu, escolhido numa grade (UiIconPicker; os nomes estão em packages/ui/src/icons.ts). ADR-031. */
    public static function icon(string $key, string $label): self
    {
        return (new self($key, $label, 'icon'))->rules(['string', 'max:40', 'regex:/^[a-z0-9-]+$/']);
    }

    public static function boolean(string $key, string $label): self
    {
        return (new self($key, $label, 'boolean'))->rules(['boolean'])->default(false);
    }

    public static function file(string $key, string $label, string $accept, int $maxKb): self
    {
        return (new self($key, $label, 'file'))->rules(['file', 'max:'.$maxKb])->with(['accept' => $accept]);
    }

    /** Um texto no formulário, sem campo. */
    public static function note(string $text): self
    {
        return new self('_note_'.md5($text), $text, 'note');
    }

    /** Vários valores (select e select2). */
    public function multiple(): self
    {
        $this->extra['multiple'] = true;

        return $this;
    }

    /**
     * Select2 dependente: manda o valor do campo `$field` para a fonte como `$param` (ex.: cidades dependem de
     * `states`). Sem valor no campo de que depende, o select2 fica bloqueado com "Escolha … primeiro".
     */
    public function dependsOn(string $field, ?string $param = null): self
    {
        return $this->with(['depends_on' => ['field' => $field, 'param' => $param ?? $field]]);
    }

    /** CEP: ao completar, preenche os campos marcados com address() pelo ViaCEP. */
    public function postalCode(): self
    {
        return $this->with(['postal_code' => true]);
    }

    /**
     * Campo que o CEP preenche. Para os select2 de estado e cidade (fontes `states`/`cities`): 'stateId' e 'cityId'.
     *
     * @param  'street'|'district'|'city'|'state'|'ibge'|'stateId'|'cityId'  $part
     */
    public function address(string $part): self
    {
        return $this->with(['address' => $part]);
    }

    /**
     * Só aparece enquanto outro campo tem um destes valores. Campo escondido vai vazio; valide com
     * required_if/required_unless quando importar.
     *
     * @param  string|list<string>|bool  $values
     */
    public function when(string $field, string|array|bool $values): self
    {
        return $this->with(['when' => ['field' => $field, 'values' => is_array($values) ? array_values($values) : [$values]]]);
    }

    /**
     * Largura no formulário. Padrão: data, dinheiro e número → pequeno (um terço); escolha única e texto curto → metade;
     * texto longo, vários, arquivo, nota, sim/não → inteiro.
     *
     * @param  'small'|'half'|'full'  $width
     */
    public function width(string $width): self
    {
        return $this->with(['width' => $width]);
    }

    public function readonly(): self
    {
        return $this->with(['readonly' => true]);
    }

    public function required(bool $required = true): self
    {
        $this->required = $required;

        return $this;
    }

    public function default(mixed $value): self
    {
        $this->default = $value;

        return $this;
    }

    public function help(?string $text): self
    {
        $this->help = $text;

        return $this;
    }

    /**
     * @param  list<mixed>  $rules
     */
    public function rules(array $rules): self
    {
        $this->rules = [...$this->rules, ...$rules];

        return $this;
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    public function with(array $extra): self
    {
        $this->extra = [...$this->extra, ...$extra];

        return $this;
    }

    public function isInput(): bool
    {
        return $this->type !== 'note';
    }

    public function isMultiple(): bool
    {
        return ($this->extra['multiple'] ?? false) === true;
    }

    public function source(): ?string
    {
        return $this->extra['source'] ?? null;
    }

    /**
     * Regras de validação do campo (as de lista viram regra de cada item).
     *
     * @return array<string, list<mixed>>
     */
    public function validation(): array
    {
        if (! $this->isInput()) {
            return [];
        }

        $presence = $this->required && $this->type !== 'boolean' ? 'required' : 'nullable';

        if ($this->isMultiple()) {
            return [
                $this->key => [$presence, 'array', ...($this->required ? ['min:1'] : [])],
                $this->key.'.*' => $this->rules,
            ];
        }

        return [$this->key => [$presence, ...$this->rules]];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $extra = $this->extra;
        $extra['width'] ??= match (true) {
            in_array($this->type, ['date', 'money', 'number'], true) => 'small',
            in_array($this->type, ['select', 'select2', 'text', 'email', 'mask', 'datetime'], true) && ! $this->isMultiple() => 'half',
            default => 'full',
        };

        return array_filter([
            'key' => $this->key,
            'label' => $this->label,
            'type' => $this->type,
            'required' => $this->required,
            'default' => $this->default,
            'help' => $this->help,
            'options' => $this->options,
            ...$extra,
        ], static fn ($value) => $value !== null && $value !== []);
    }

    /**
     * Opção: um rótulo, ou rótulo com segunda linha, etiqueta e tom (desenhados pelo UiSelect).
     *
     * @param  array<string|int, string|array{label: string, hint?: string|null, tag?: string|null, tone?: string|null, disabled?: bool}>  $options
     * @return list<array{value: string|int, label: string, hint?: string, tag?: string, tone?: string, disabled?: bool}>
     */
    private static function normalize(array $options): array
    {
        return array_map(static fn ($value, $option) => is_array($option)
            ? ['value' => $value, ...array_filter($option, static fn ($part) => $part !== null && $part !== '' && $part !== false)]
            : ['value' => $value, 'label' => $option], array_keys($options), $options);
    }
}
