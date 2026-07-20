<?php

use CCK\FilamentQrcodeScannerHtml5\BarcodeScannerAction;
use CCK\FilamentQrcodeScannerHtml5\Enums\BarcodeFormat;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Livewire\Component;
use Livewire\Livewire;

/**
 * Mirrors a Filament v4 Page: it has schemas and actions, but NOT
 * `InteractsWithForms`, so it has no deprecated `getCachedForms()` method.
 */
class PageLikeScannerComponent extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public ?array $data = [];

    public function mount(): void
    {
        // Filament discovers schema names lazily, on first access — rendering the
        // page does this in production, so mirror it here.
        $this->getSchema('form');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('phone')
                    ->suffixAction(
                        BarcodeScannerAction::make()
                            ->modifyStateUsing(fn (string $value, ?BarcodeFormat $format): string => $format === BarcodeFormat::ITF && str_starts_with($value, '0')
                                    ? substr($value, 1)
                                    : $value
                            )
                    ),
            ])
            ->statePath('data');
    }

    public function render(): string
    {
        return '<div></div>';
    }

    /** Testbench's Livewire validation support requires a non-null error bag. */
    public function getErrorBag(): Illuminate\Support\MessageBag
    {
        $bag = parent::getErrorBag();

        if (! $bag instanceof Illuminate\Support\MessageBag) {
            $bag = new Illuminate\Support\MessageBag();
            $this->setErrorBag($bag);
        }

        return $bag;
    }
}

/** Mirrors a Filament v4 Resource page, which does use `InteractsWithForms`. */
class FormLikeScannerComponent extends PageLikeScannerComponent implements HasForms
{
    use InteractsWithForms;

    /** Redeclared: the trait's no-op `form()` would otherwise win over the parent's. */
    public function form(Schema $schema): Schema
    {
        return parent::form($schema);
    }
}

it('applies the php state modifier on a page that has no getCachedForms method', function () {
    expect(method_exists(PageLikeScannerComponent::class, 'getCachedForms'))->toBeFalse();

    Livewire::test(PageLikeScannerComponent::class)
        ->call('processBarcodeScan', 'data.phone', '060173153413', BarcodeFormat::ITF->value)
        ->assertReturned('60173153413');
});

it('still applies the php state modifier on a component using InteractsWithForms', function () {
    Livewire::test(FormLikeScannerComponent::class)
        ->call('processBarcodeScan', 'data.phone', '060173153413', BarcodeFormat::ITF->value)
        ->assertReturned('60173153413');
});

it('leaves the value untouched for non-ITF formats', function () {
    Livewire::test(PageLikeScannerComponent::class)
        ->call('processBarcodeScan', 'data.phone', '60173153413', BarcodeFormat::Code128->value)
        ->assertReturned('60173153413');
});
