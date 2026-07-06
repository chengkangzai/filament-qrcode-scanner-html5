<?php

/*
 * Regression coverage for the Filament v4 unmount incompatibility.
 *
 * Form-component scanner actions live on hosts that use InteractsWithSchemas
 * (custom Pages, Livewire components) which expose unmountAction() but NOT the
 * legacy unmountFormComponentAction(). Closing the modal with the legacy method
 * threw Livewire\Exceptions\MethodNotFoundException and 500'd the request, which
 * also rolled back the $wire.set() that writes the scanned value. The modal must
 * close via the universally-present unmountAction().
 */

/**
 * Render the scanner modal partial with the variables BarcodeScannerAction
 * passes to it, so the compiled Alpine markup can be asserted against.
 */
function renderBarcodeScannerModal(array $overrides = []): string
{
    return view('filament-qrcode-scanner-html5::barcode-scanner-modal', array_merge([
        'statePath' => 'data.phone_number',
        'hasPhpModifier' => true,
        'stateModifierJs' => null,
        'supportedFormats' => [8],
        'scannerConfig' => [],
        'labels' => [],
    ], $overrides))->render();
}

it('closes the modal via unmountAction for form component actions', function () {
    expect(renderBarcodeScannerModal())->toContain('$wire.unmountAction(false)');
});

it('never calls the Filament v3 unmountFormComponentAction method', function () {
    expect(renderBarcodeScannerModal())->not->toContain('$wire.unmountFormComponentAction');
});

it('closes the header action modal via unmountAction too', function () {
    expect(renderBarcodeScannerModal(['isHeaderAction' => true]))
        ->toContain('$wire.unmountAction(false)')
        ->not->toContain('$wire.unmountFormComponentAction');
});
