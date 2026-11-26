<?php

declare(strict_types=1);

namespace App\Http\Panel;

/**
 * O que uma ação responde para a pessoa quando termina (base: rodaro): uma mensagem mostrada junto do registro e,
 * se for o caso, para onde ir depois, um arquivo para baixar ou uma página para abrir em outra aba.
 */
final readonly class Outcome
{
    private function __construct(public string $message, public string $tone, public ?string $open = null, public ?string $download = null, public ?string $newTab = null) {}

    public static function done(string $message): self
    {
        return new self($message, 'success');
    }

    public static function warning(string $message): self
    {
        return new self($message, 'warning');
    }

    /** Feito, e a tela abre este endereço do app (ex.: o registro novo: Resource::link()). */
    public static function open(string $message, string $to): self
    {
        return new self($message, 'success', open: $to);
    }

    public static function download(string $message, string $url): self
    {
        return new self($message, 'success', download: $url);
    }

    /** Feito, e uma página fora do app abre em outra aba (ex.: um PDF para imprimir). */
    public static function newTab(string $message, string $url): self
    {
        return new self($message, 'success', newTab: $url);
    }

    /**
     * @return array{message: string, tone: string, open?: string, download?: string, new_tab?: string}
     */
    public function toArray(): array
    {
        return array_filter(['message' => $this->message, 'tone' => $this->tone, 'open' => $this->open, 'download' => $this->download, 'new_tab' => $this->newTab], static fn ($value) => $value !== null);
    }
}
