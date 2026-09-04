<?php

namespace CCK\FilamentQrcodeScannerHtml5;

use CCK\FilamentQrcodeScannerHtml5\Concerns\HasScannerConfiguration;
use CCK\FilamentQrcodeScannerHtml5\Enums\BarcodeFormat;
use Closure;
use Filament\Actions\Action;
use Illuminate\Support\HtmlString;

class BarcodeScannerAction extends Action
{
    use HasScannerConfiguration;

    /**
     * JavaScript function string to transform the scanned value.
     * Function signature: (value: string, formatId: number) => string
     */
    protected ?string $stateModifierJs = null;

    /**
     * PHP closure to transform the scanned value.
     * Function signature: fn (string $value, ?BarcodeFormat $format) => string
     *
     * @var Closure(string, ?BarcodeFormat): string|null
     */
    protected ?Closure $stateModifierPhp = null;

    /**
     * Whether to hide the action when the schema component it is attached to is disabled.
     */
    protected bool | Closure $shouldHideWhenFieldDisabled = true;

    public static function getDefaultName(): ?string
    {
        return 'barcode-scanner';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->icon('heroicon-o-camera')
            ->color('gray')
            ->modalHeading(__('Scan Barcode'))
            ->modalWidth('md')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('Close'))
            ->modalContent(function (): HtmlString {
                $component = $this->getSchemaComponent();
                $statePath = $component?->getStatePath();

                return new HtmlString(
                    view('filament-qrcode-scanner-html5::barcode-scanner-modal', [
                        'statePath' => $statePath,
                        'hasPhpModifier' => $this->stateModifierPhp !== null,
                        'stateModifierJs' => $this->stateModifierJs,
                        'supportedFormats' => $this->getHtml5QrcodeFormatIds(),
                        'scannerConfig' => $this->getScannerConfig(),
                        'labels' => $this->getLabels(),
                    ])->render()
                );
            });
    }

    /**
     * Set a JavaScript function to transform the scanned value before setting it.
     *
     * The function receives the scanned value and the html5-qrcode format ID.
     *
     * Example usage:
     * ->modifyStateUsingJs("(value, formatId) => value.replace(/^0+/, '')")
     * ->modifyStateUsingJs("(value, formatId) => formatId === 8 && value.startsWith('0') ? value.slice(1) : value")
     *
     * Format IDs (Html5QrcodeSupportedFormats): QR=0, Code39=3, Code93=4, Code128=5, DataMatrix=6, ITF=8, PDF417=11
     */
    public function modifyStateUsingJs(?string $jsFunction): static
    {
        $this->stateModifierJs = $jsFunction;

        return $this;
    }

    /**
     * Set a PHP closure to transform the scanned value before setting it.
     *
     * The closure receives the scanned value and the BarcodeFormat enum.
     *
     * Example usage:
     * ->modifyStateUsing(fn (string $value, ?BarcodeFormat $format) => ltrim($value, '0'))
     * ->modifyStateUsing(fn (string $value, ?BarcodeFormat $format) =>
     *     $format === BarcodeFormat::ITF && str_starts_with($value, '0')
     *         ? substr($value, 1)
     *         : $value
     * )
     *
     * @param  Closure(string, ?BarcodeFormat): string|null  $callback
     */
    public function modifyStateUsing(?Closure $callback): static
    {
        $this->stateModifierPhp = $callback;

        return $this;
    }

    /**
     * @return Closure(string, ?BarcodeFormat): string|null
     */
    public function getStateModifierPhp(): ?Closure
    {
        return $this->stateModifierPhp;
    }

    /**
     * Control whether the scanner hides itself when its field is disabled.
     *
     * On by default. A disabled field is not saved, so scanning into it would only
     * rewrite a value on screen that never persists — which reads to the user as an
     * edit that silently did nothing.
     *
     * Pass `false` for a deliberately scan-only field: one disabled to stop manual
     * typing but kept in the payload with `->dehydrated()`.
     */
    public function hideWhenFieldDisabled(bool | Closure $condition = true): static
    {
        $this->shouldHideWhenFieldDisabled = $condition;

        return $this;
    }

    public function shouldHideWhenFieldDisabled(): bool
    {
        return (bool) $this->evaluate($this->shouldHideWhenFieldDisabled);
    }

    /**
     * Filament never cascades a field's disabled state to its affix actions — the
     * `disabled` flag on the input wrapper is styling only, and affix actions are
     * filtered by `isVisible()` alone. So the action has to ask its own field.
     *
     * This is applied by overriding `isHidden()` rather than calling `->hidden()` in
     * `setUp()`, because `hidden()` writes a single property: a consumer setting their
     * own `->hidden()` would silently drop the guard. Overriding ORs the two together,
     * and composes with `->visible()`, which Filament tracks separately.
     */
    public function isHidden(): bool
    {
        if (parent::isHidden()) {
            return true;
        }

        if (! $this->shouldHideWhenFieldDisabled()) {
            return false;
        }

        return $this->getSchemaComponent()?->isDisabled() ?? false;
    }
}
