<?php

use CCK\FilamentQrcodeScannerHtml5\BarcodeScannerAction;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Livewire\Component;
use Livewire\Livewire;

/**
 * Hosts a single scanner-bearing field whose disabled state and visibility conditions
 * are set per test, so the action is resolved exactly as it is when a page renders.
 */
class DisabledFieldScannerComponent extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public ?array $data = [];

    public bool $fieldDisabled = false;

    public bool $schemaDisabled = false;

    public ?bool $optOut = null;

    public ?bool $explicitHidden = null;

    public ?bool $explicitVisible = null;

    public function mount(
        bool $fieldDisabled = false,
        bool $schemaDisabled = false,
        ?bool $optOut = null,
        ?bool $explicitHidden = null,
        ?bool $explicitVisible = null,
    ): void {
        $this->fieldDisabled = $fieldDisabled;
        $this->schemaDisabled = $schemaDisabled;
        $this->optOut = $optOut;
        $this->explicitHidden = $explicitHidden;
        $this->explicitVisible = $explicitVisible;

        // Filament discovers schema names lazily, on first access.
        $this->getSchema('form');
    }

    public function form(Schema $schema): Schema
    {
        $action = BarcodeScannerAction::make();

        if ($this->optOut !== null) {
            $action->hideWhenFieldDisabled($this->optOut);
        }

        if ($this->explicitHidden !== null) {
            $action->hidden($this->explicitHidden);
        }

        if ($this->explicitVisible !== null) {
            $action->visible($this->explicitVisible);
        }

        $field = TextInput::make('code')->suffixAction($action);

        if ($this->fieldDisabled) {
            $field->disabled();
        }

        $schema = $schema->components([$field])->statePath('data');

        return $this->schemaDisabled ? $schema->disabled() : $schema;
    }

    public function render(): string
    {
        return '<div></div>';
    }

    /** Testbench's Livewire validation support requires a non-null error bag. */
    public function getErrorBag(): Illuminate\Support\MessageBag
    {
        $bag = parent::getErrorBag();

        return $bag instanceof Illuminate\Support\MessageBag ? $bag : new Illuminate\Support\MessageBag;
    }
}

/**
 * Whether the input wrapper would filter the scanner out when rendering the field.
 */
function scannerIsHidden(array $props = []): bool
{
    $livewire = Livewire::test(DisabledFieldScannerComponent::class, $props)->instance();

    $field = $livewire->getSchema('form')->getComponents()[0];

    return $field->getSuffixActions()['barcode-scanner']->isHidden();
}

it('shows on an editable field', function () {
    expect(scannerIsHidden())->toBeFalse();
});

it('hides itself when its own field is disabled', function () {
    expect(scannerIsHidden(['fieldDisabled' => true]))->toBeTrue();
});

it('hides itself when the whole schema is disabled, as on a read-only view page', function () {
    expect(scannerIsHidden(['schemaDisabled' => true]))->toBeTrue();
});

it('can opt out of hiding for a deliberately scan-only field', function () {
    expect(scannerIsHidden(['fieldDisabled' => true, 'optOut' => false]))->toBeFalse();
});

it('keeps the guard when the consumer sets their own hidden condition', function () {
    expect(scannerIsHidden(['fieldDisabled' => true, 'explicitHidden' => false]))->toBeTrue();
});

it('still honours an explicit hidden condition on an editable field', function () {
    expect(scannerIsHidden(['explicitHidden' => true]))->toBeTrue();
});

it('composes with visible(), which Filament tracks separately from hidden()', function () {
    expect(scannerIsHidden(['explicitVisible' => false]))->toBeTrue();
});

it('does not blow up when used without a schema component', function () {
    expect(BarcodeScannerAction::make()->isHidden())->toBeFalse();
});
