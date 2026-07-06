@php
    $scannerId = 'filament-modal-scanner-' . uniqid();
@endphp

<div x-data="{
    scannerId: @js($scannerId),
    statePath: @js($statePath),
    isHeaderAction: @js($isHeaderAction ?? false),
    hasPhpModifier: @js($hasPhpModifier ?? false),
    stateModifierJs: @js($stateModifierJs),

    init() {
        // Listen for scan events from the Tier 1 component
        window.addEventListener('barcode-scanned', (event) => {
            if (event.detail.scannerId === this.scannerId) {
                this.handleFilamentScan(event.detail);
            }
        });
    },

    sanitizeScannedText(text) {
        if (typeof text !== 'string') {
            return '';
        }
        return text.replace(/<[^>]*>/g, '').trim();
    },

    applyStateModifier(value, formatId) {
        if (!this.stateModifierJs) {
            return value;
        }

        try {
            const modifierFn = new Function('return ' + this.stateModifierJs)();
            return modifierFn(value, formatId);
        } catch (error) {
            console.warn('Error applying state modifier:', error);
            return value;
        }
    },

    async handleFilamentScan(detail) {
        const sanitizedText = this.sanitizeScannedText(detail.value);
        const formatId = detail.formatId;

        await new Promise(resolve => setTimeout(resolve, 50));

        if (this.isHeaderAction) {
            // Header action - custom callback with redirect support
            $wire.processBarcodeScanHeader(sanitizedText, formatId)
                .then(response => {
                    if (response && response.redirect) {
                        window.location.href = response.redirect;
                        return;
                    }
                    this.closeModal();
                });
        } else if (this.hasPhpModifier) {
            // Form action - PHP closure via Livewire
            $wire.processBarcodeScan(this.statePath, sanitizedText, formatId)
                .then(modifiedValue => {
                    if (this.statePath) {
                        $wire.set(this.statePath, modifiedValue);
                    }
                    this.closeModal();
                });
        } else {
            // Form action - JS modifier or no modifier
            const modifiedValue = this.applyStateModifier(sanitizedText, formatId);
            if (this.statePath) {
                $wire.set(this.statePath, modifiedValue);
            }
            this.closeModal();
        }
    },

    closeModal() {
        // Filament v4 unified header, table and schema/form-component actions under a
        // single unmountAction() (see filament/actions action-modal.blade.php, which
        // closes every action modal with $wire.unmountAction(false)). The legacy
        // unmountFormComponentAction() only exists where InteractsWithForms is present
        // (Resource create/edit pages); it is ABSENT on custom Pages and Livewire
        // components that use InteractsWithSchemas, so calling it there throws
        // MethodNotFoundException and 500s the Livewire request. A
        // `typeof $wire.method === 'function'` guard cannot detect this, because the
        // Livewire $wire proxy makes every property callable — so always call the
        // universally-present unmountAction().
        $wire.unmountAction(false);
    }
}"
    x-on:modal-closed.window="$refs.scanner?.destroy?.()"
    x-on:close-modal.window="$refs.scanner?.destroy?.()"
    class="space-y-4">

    <div x-ref="scanner">
        <x-filament-qrcode-scanner-html5::barcode-scanner
            :id="$scannerId"
            :config="$scannerConfig"
            :supported-formats="$supportedFormats"
            :labels="$labels"
        />
    </div>
</div>
