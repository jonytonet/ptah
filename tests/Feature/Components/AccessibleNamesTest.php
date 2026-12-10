<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Components;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Tests\TestCase;

/**
 * PetPlace a11y sweep (1.71.0): every field and icon button has a name a
 * screen reader can say.
 */
class AccessibleNamesTest extends TestCase
{
    #[Test]
    public function an_input_without_label_is_named_by_its_placeholder(): void
    {
        $html = Blade::render('<x-forge-input placeholder="Buscar por nome" />');
        $this->assertStringContainsString('aria-label="Buscar por nome"', $html);

        // A label, or an explicit name, wins.
        $this->assertStringNotContainsString('aria-label', Blade::render('<x-forge-input label="Nome" placeholder="x" />'));
        $this->assertStringContainsString('aria-label="Busca"', Blade::render('<x-forge-input aria-label="Busca" placeholder="x" />'));
        $this->assertSame(1, substr_count(Blade::render('<x-forge-input aria-label="Busca" placeholder="x" />'), 'aria-label='));
    }

    #[Test]
    public function the_textarea_label_is_tied_to_the_field(): void
    {
        $html = Blade::render('<x-forge-textarea label="Observações" wire:model="notes" />');
        $this->assertMatchesRegularExpression('/<label for="(forge-textarea-[0-9a-f]{12})"/', $html);
        preg_match('/<label for="([^"]+)"/', $html, $m);
        $this->assertStringContainsString('id="'.$m[1].'"', $html);
        // Same id on every render (the Livewire morph keys on el.id).
        $this->assertSame($html, Blade::render('<x-forge-textarea label="Observações" wire:model="notes" />'));

        $own = Blade::render('<x-forge-textarea label="Obs" id="obs" />');
        $this->assertStringContainsString('<label for="obs"', $own);
        $this->assertSame(1, substr_count($own, 'id="obs"'));

        $this->assertStringContainsString('aria-label="Escreva aqui"', Blade::render('<x-forge-textarea placeholder="Escreva aqui" />'));
    }

    #[Test]
    public function the_page_header_back_link_has_a_name(): void
    {
        $html = Blade::render('<x-forge-page-header title="Pets" back="/pets" />');
        $this->assertStringContainsString('aria-label="'.__('ptah::ui.btn_back').'"', $html);
    }
}
