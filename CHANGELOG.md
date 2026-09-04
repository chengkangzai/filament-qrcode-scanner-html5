# Changelog

All notable changes to `filament-qrcode-scanner-html5` will be documented in this file.

## v2.1.3 - 2026-09-04

### Fixed

- **The scanner stayed live on disabled fields** - Filament never cascades a field's disabled state to its affix actions: the `disabled` flag on the input wrapper is styling only, and affix actions are filtered by `isVisible()` alone. So the camera button rendered and stayed clickable on a disabled field, and because the scanner modal calls `$wire.set()` unconditionally, scanning rewrote a value the form could never save — which reads to the user as an edit that silently did nothing. Most visibly on a Filament view page, where `ViewRecord::defaultForm()` renders the edit form with `->disabled()`. `BarcodeScannerAction` now hides itself when its field is disabled, whether disabled on the field itself or via its container.

### Added

- **`hideWhenFieldDisabled()`** - Opts out of the above for a deliberately scan-only field: one disabled to stop manual typing but kept in the payload with `->dehydrated()`. The guard is applied by overriding `isHidden()` rather than calling `->hidden()` internally, so a consumer setting their own `->hidden()` condition cannot silently drop it.

## v2.1.2 - 2026-07-20

### Fixed

- **`modifyStateUsing()` was silently skipped on Filament v4 Pages** - The `processBarcodeScan` Livewire hook resolved the scanner action by iterating `getCachedForms()`, a deprecated alias that only `InteractsWithForms` provides. Filament v4 Pages use `InteractsWithSchemas` (via `BasePage`) and therefore do not have it, so the hook bailed out early and returned the raw scanned value — the PHP state modifier never ran. The hook now reads `getCachedSchemas()` (with a `getCachedForms()` fallback for older components).
- **Corrected `BarcodeFormat` enum values** - `Code39`, `Code93`, `Code128`, `DataMatrix`, `Ean8` and `Pdf417` did not match `Html5QrcodeSupportedFormats` in html5-qrcode. Because these values are passed to the scanner as `formatsToSupport` and used to map a scan result back to a format, Code 39 barcodes could not be scanned at all with the default configuration, and several formats were reported under the wrong name. Values now match the library: Code39=3, Code93=4, Code128=5, DataMatrix=6, ITF=8, Ean13=9, Ean8=10, Pdf417=11.

## v2.1.1 - 2026-07-06

### Fixed

- **Modal close on Filament v4 Pages / Livewire components** - The scanner modal closed form-component actions via the legacy `unmountFormComponentAction()`, which only exists where `InteractsWithForms` is present (Resource create/edit pages). On custom Pages and Livewire components (which use `InteractsWithSchemas`) the method is absent, so closing the modal threw `Livewire\Exceptions\MethodNotFoundException` and 500'd the request — surfacing an "Error while loading page" toast and rolling back the `$wire.set()` that writes the scanned value. The modal now closes via the universally-present `unmountAction()`, matching how Filament v4 core closes every action modal. The old `typeof $wire.method === 'function'` guard was ineffective because Livewire's `$wire` proxy makes every property callable.

## v2.1.0 - 2026-03-02

### Added

- **Filament 5 support** - Now supports both Filament 4.x and 5.x from the same codebase
- **Livewire 4 support** - Compatible with both Livewire 3.x and 4.x
- Expanded CI test matrix covering Filament 4/5 x Livewire 3/4 x PHP 8.2-8.4 x Laravel 11/12
- Compatibility verification test suite (`Filament5CompatibilityTest`)

### Changed

- Widened `composer.json` constraints: `filament/filament: ^4.0|^5.0`, `livewire/livewire: ^3.0|^4.0`
- Made test `TestCase` service provider loading cross-version resilient with `class_exists()` checks

### Backward Compatibility

- 100% backward compatible with existing Filament 4 installations
- No code changes required in your application
- All existing APIs unchanged

---

## v2.0.0 - 2026-01-28

### BREAKING CHANGES

**Updated Requirements:**
- **PHP 8.2+** (was 8.1+)
- **Laravel 11.28+** (was 10+)
- **Filament 4.x** (was 3.x)

**For Filament 3 users:** Use v1.x instead:
```bash
composer require chengkangzai/filament-qrcode-scanner-html5 "^1.3"
```

See [UPGRADE.md](UPGRADE.md) for detailed migration instructions.

### Public API - 100% Compatible

**No code changes required in your application:**
- ✅ All configuration methods unchanged (`fps()`, `qrbox()`, `preferBackCamera()`, etc.)
- ✅ Three-tier architecture unchanged (Filament actions, Livewire, Alpine.js)
- ✅ Form actions work identically (`BarcodeScannerAction`)
- ✅ Header actions work identically (`BarcodeScannerHeaderAction`)
- ✅ State transformation unchanged (`modifyStateUsing()`, `modifyStateUsingJs()`)
- ✅ Callback API unchanged (`afterScan()`)
- ✅ Browser events unchanged (`barcode-scanned`, etc.)
- ✅ Standalone Livewire/Alpine.js usage unchanged

### Added

- Filament 4.x support
- PHP 8.4 support
- Laravel 12 support

### Removed

- PHP 8.1 support (minimum now 8.2)
- Laravel 10 support (minimum now 11.28)
- Filament 3.x support (now requires 4.x)

### Internal Changes

- `BarcodeScannerAction` now extends `Filament\Actions\Action` (unified action namespace in Filament 4)
- `BarcodeScannerServiceProvider` now uses `Filament\Schemas\Components\Component` (Filament 4 schema architecture)
- Updated GitHub Actions test matrix (PHP 8.2-8.4, Laravel 11-12, Testbench 9-10)
- Updated composer constraints

### Fixed

- **CRITICAL:** Fixed `BadMethodCallException: Method getComponent does not exist` - Changed to `getSchemaComponent()` for Filament 4 compatibility
- Laravel 12 test compatibility: Added `getErrorBag()` override in `BarcodeScanner` Livewire component to handle null error bags in test environment
- Removed redundant Livewire event dispatching from `BarcodeScanner` component (browser events are handled by Alpine.js component)
- Updated test suite to reflect proper event architecture (browser events vs Livewire component events)
- **All 109 tests passing** with 180 assertions and 64.1% code coverage

### Maintenance

- **v1.x branch** created for Filament 3 users
- Critical bugfixes backported to v1.x for 12 months
- New features only in v2.x

---

## Pre-release History

### v2.0.0-alpha.2 - 2026-01-28

Fixed critical production bug from v2.0.0-alpha. Changed `getComponent()` to `getSchemaComponent()` for Filament 4 compatibility.

### v2.0.0-alpha - 2026-01-28

Initial alpha release for Filament 4. **Deprecated due to critical bug** - use v2.0.0 instead.

---

## v1.3.0 - 2026-01-28

### Added
- **UI configuration options** for scanner controls:
  - `controlButtonStyle(string)` - Switch camera button display style ('icon' or 'icon-text')
  - `controlPosition(string)` - Controls alignment ('left', 'center', or 'right')
  - `showCameraName(bool)` - Toggle camera name visibility
  - `iconOnly()` - Convenience method for icon-only button
  - `iconWithText()` - Convenience method for icon with text button
  - `hideCameraName()` - Convenience method to hide camera name

### Enhanced
- Scanner controls now support flexible visual configurations
- Alpine.js component supports dynamic button styles and control positioning

### Tests
- Added 41 new tests for UI configuration options
- All 109 tests passing (179 assertions)

### Backward Compatibility
- ✅ 100% backward compatible
- ✅ Default values match previous UI behavior (icon-text, left, show camera name)
- ✅ All new features are opt-in

## v1.2.0 - 2025-01-XX

### Added
- **Three-tier architecture** for progressive enhancement:
  - Tier 1: Pure Alpine.js component (no framework dependencies)
  - Tier 2: Standalone Livewire component (works without Filament)
  - Tier 3: Enhanced Filament actions (existing API + new options)
- **Configurable scanner options** for all tiers:
  - `fps(int)` - Frames per second (1-30)
  - `qrbox(int, ?int)` - Focus box dimensions
  - `aspectRatio(float)` - Camera aspect ratio
  - `facingMode(string)` - Camera facing mode ('user' or 'environment')
  - `preferBackCamera()` - Convenience method for back camera
  - `preferFrontCamera()` - Convenience method for front camera
- **Browser event system** for Tier 1 component:
  - `barcode-scanned` - Emitted when barcode is successfully scanned
  - `barcode-scanner-error` - Emitted when scanner error occurs
  - `barcode-scanner-ready` - Emitted when scanner is initialized
  - `barcode-scanner-stopped` - Emitted when scanner is stopped
- Standalone Livewire component (`<livewire:barcode-scanner />`) for non-Filament usage
- Pure Alpine.js component (`<x-filament-qrcode-scanner-html5::barcode-scanner />`) for framework-agnostic usage
- `HasScannerConfiguration` trait for DRY configuration across all tiers

### Enhanced
- `BarcodeScannerAction` now supports all new scanner configuration options
- `BarcodeScannerHeaderAction` now supports all new scanner configuration options
- Modal view refactored to use Tier 1 component internally

### Internal
- Extracted scanner logic to reusable Alpine.js component
- Improved code organization with shared configuration trait

### Backward Compatibility
- ✅ 100% backward compatible - all existing API methods unchanged
- ✅ Default values match previous behavior
- ✅ All new features are opt-in
- ✅ Published views continue to work

## v1.1.0 - 2025-01-08

### Added
- New `BarcodeScannerHeaderAction` for standalone scanning without form fields
- Support for attendance check-in, inventory lookup, and similar use cases
- `afterScan()` callback that supports returning `redirect()` directly
- Automatic handling of `RedirectResponse`, string URLs, and array responses

### Example
```php
BarcodeScannerHeaderAction::make()
    ->afterScan(function (string $value, ?BarcodeFormat $format) {
        $user = User::where('qr_code', $value)->first();
        return redirect()->route('users.show', $user);
    })
```

## v1.0.0 - 2025-01-07

- Initial release
- Support for scanning QR codes and various barcode formats
- PHP closure support for transforming scanned values (`modifyStateUsing`)
- JavaScript function support for client-side transformation (`modifyStateUsingJs`)
- Camera switching support for devices with multiple cameras
- Customizable labels and error messages
- Dark mode support
