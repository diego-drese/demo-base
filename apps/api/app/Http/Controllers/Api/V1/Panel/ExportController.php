<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Panel;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Audit\AuditLogger;
use App\Http\Panel\ListQuery;
use App\Http\Panel\Screens;
use App\Support\Time\LocalTime;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Options as CsvOptions;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Botão "Exportar" de toda lista (ADR-012/015): exatamente o que está filtrado (mesma ListQuery da tela), com as
 * colunas da tela. Sai em fluxo, de 500 em 500 linhas, sem carregar tudo na memória.
 *   - CSV: separado por ";" e com BOM, para o Excel abrir com acento; dinheiro "1234,56".
 *   - XLSX: dinheiro como número (R$), datas como data.
 */
final class ExportController
{
    public function __invoke(Request $request, string $resource): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $screen = Screens::resource($resource);
        abort_if($screen === null, 404);
        abort_unless($user->can($screen->permission()) && $screen->exportable(), 403, 'Você não tem acesso a esta tela.');
        $format = $request->validate(['formato' => ['nullable', 'in:csv,xlsx']])['formato'] ?? 'xlsx';

        $list = new ListQuery($screen, $user, $request);
        $columns = ListQuery::columns($screen);
        $name = $screen::key().'-'.app(LocalTime::class)->now()->format('Y-m-d-His').'.'.$format;
        // Quem levou dados para fora, de qual tela e com qual filtro (ADR-022).
        app(AuditLogger::class)->record('resource.exported', metadata: ['resource' => $screen::label(), 'format' => $format, 'filters' => array_filter($request->query(), static fn ($value) => $value !== '' && $value !== null)]);

        return response()->streamDownload(function () use ($screen, $list, $columns, $format): void {
            $writer = $format === 'csv' ? new CsvWriter(new CsvOptions(FIELD_DELIMITER: ';', SHOULD_ADD_BOM: true)) : new XlsxWriter;
            $writer->openToFile('php://output');
            $writer->addRow(Row::fromValues(array_column($columns, 'label')));

            $list->rows()->chunk(500, function ($records) use ($writer, $screen, $columns, $format): void {
                foreach ($records as $record) {
                    /** @var Model $record */
                    $row = $screen->row($record);
                    $writer->addRow(Row::fromValues(array_map(fn (array $column) => $this->value($row[$column['key']] ?? null, $column['kind'], $format), $columns)));
                }
            });

            $writer->close();
        }, $name, ['Content-Type' => $format === 'csv' ? 'text/csv; charset=UTF-8' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function value(mixed $cell, string $kind, string $format): string|int|float|bool|\DateTimeImmutable|null
    {
        $value = is_array($cell) ? ($cell['text'] ?? null) : $cell;
        if ($value === null || $value === '') {
            return null;
        }

        return match ($kind) {
            'money' => $format === 'csv' ? number_format(((int) $value) / 100, 2, ',', '') : round(((int) $value) / 100, 2),
            'date' => $format === 'csv' ? Carbon::parse((string) $value)->format('d/m/Y') : Carbon::parse((string) $value)->toDateTimeImmutable(),
            'datetime' => app(LocalTime::class)->format(Carbon::parse((string) $value)),
            'boolean' => $value === true || $value === 1 || $value === '1' ? 'Sim' : 'Não',
            default => is_scalar($value) ? $value : (string) json_encode($value),
        };
    }
}
