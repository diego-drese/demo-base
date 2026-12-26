<?php

declare(strict_types=1);

namespace App\Domain\Example\Actions;

use App\Domain\Example\Enums\ContactKind;
use App\Domain\Example\Models\Contact;
use App\Domain\Territory\Ports\PlaceNames;
use App\Support\Cache\AppCache;
use App\Support\Time\LocalTime;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** Os números do painel de contatos (EXEMPLO de painel, ADR-026): totais, por mês, por dia, por estado e por etiqueta. */
final class ContactsSummary
{
    public function __construct(private readonly PlaceNames $places, private readonly LocalTime $time) {}

    /**
     * Os números ficam no cache por até 1 minuto (grupo "paineis", ADR-035): o painel abre muitas vezes e as contas leem
     * a tabela inteira. Cadastrar, mudar ou apagar um contato limpa na hora (Contact::booted).
     *
     * @return array<string, mixed>
     */
    public function __invoke(): array
    {
        return AppCache::remember('paineis', 'contatos:'.$this->time->zone(), fn (): array => $this->compute());
    }

    /** Quantas semanas o calendário de atividade mostra (uma coluna por semana, de domingo a sábado). */
    private const int ACTIVITY_WEEKS = 26;

    /** @return array<string, mixed> */
    private function compute(): array
    {
        // O mês é o do fuso de quem vê (ADR-033): um cadastro de 31/10 às 22h em Brasília é de outubro, não de novembro.
        $now = $this->time->now();
        $months = collect(range(5, 0))->map(fn (int $back) => $now->startOfMonth()->subMonths($back));
        $created = Contact::query()->where('created_at', '>=', $months->first()->utc())->get(['created_at'])
            ->countBy(fn (Contact $contact) => $this->time->toLocal($contact->created_at)->format('Y-m'));

        // O calendário de atividade: os cadastros de cada dia, no fuso de quem vê, desde o domingo de 26 semanas atrás.
        $firstDay = $now->startOfWeek(CarbonInterface::SUNDAY)->subWeeks(self::ACTIVITY_WEEKS - 1);
        $daily = Contact::query()->where('created_at', '>=', $firstDay->utc())->get(['created_at'])
            ->countBy(fn (Contact $contact) => $this->time->toLocal($contact->created_at)->format('Y-m-d'))->sortKeys();

        $byState = Contact::query()->whereNotNull('state_id')->selectRaw('state_id, count(*) as total')->groupBy('state_id')
            ->orderByDesc('total')->limit(8)->pluck('total', 'state_id');
        $names = $this->places->states(array_map('intval', $byState->keys()->all()));

        $tags = array_fill_keys(array_keys(Contact::TAGS), 0);
        Contact::query()->get(['tags'])->each(function (Contact $contact) use (&$tags): void {
            foreach ($contact->tags as $tag) {
                $tags[$tag] = ($tags[$tag] ?? 0) + 1;
            }
        });

        return [
            'total' => Contact::query()->count(),
            'people' => Contact::query()->where('kind', ContactKind::Person)->count(),
            'companies' => Contact::query()->where('kind', ContactKind::Company)->count(),
            'new_this_month' => (int) ($created[$now->format('Y-m')] ?? 0),
            'credit_limit_cents' => (int) Contact::query()->sum('credit_limit_cents'),
            'by_month' => [
                'labels' => $months->map(fn (CarbonImmutable $month) => $month->locale('pt_BR')->isoFormat('MMM/YY'))->all(),
                'data' => $months->map(fn (CarbonImmutable $month) => (int) ($created[$month->format('Y-m')] ?? 0))->all(),
            ],
            'by_day' => [
                'from' => $firstDay->format('Y-m-d'),
                'to' => $now->format('Y-m-d'),
                'weeks' => self::ACTIVITY_WEEKS,
                'days' => $daily->map(fn (int $count, string $date) => ['date' => $date, 'count' => $count])->values()->all(),
            ],
            'by_state' => ['labels' => $byState->keys()->map(fn ($id) => $names[(int) $id] ?? (string) $id)->values()->all(), 'data' => $byState->values()->map(fn ($n) => (int) $n)->all()],
            'by_tag' => ['labels' => array_values(array_map(fn ($key) => Contact::TAGS[$key] ?? $key, array_keys($tags))), 'data' => array_values($tags)],
        ];
    }
}
