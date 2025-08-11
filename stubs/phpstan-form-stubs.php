<?php



/**
 * Global helpers used in views.
 */
if (!function_exists('vars')) {
    function vars(string $key, ...$args): string {}
}
if (!function_exists('content')) {
    function content(int $id): string {}
}

/**
 * Minimal fluent API stubs for your UI/Form layer.
 * These mirror the methods you chain in the view.
 */
class PolyForm
{
    public function initialize(string $action, string $mode = 'submit', string $method = 'post', ?string $enctype = null): self {}
    /** @param object $field */
    public function add($field): self {}
    public function transact(string $label, string $backUrl = '', ?string $button_class_transact_custom = null): self {}
}

class Select
{
    /** @param array<int|string, string> $options */
    public function __construct(string $name, array $options, $value = null) {}
    public function setDefaultValue($value): self {}
}

class InputValidation
{
    public function __construct(string $name) {}
    public function setDefaultValue($value): self {}
    public function setValidation(callable $validator): self {}
    public function setHelpText(string $text): self {}
}

class DateInput
{
    public function __construct(string $name) {}
    public function setDefaultValue(string $value): self {}
    public function setValidation(callable $validator): self {}
    public function setHelpText(string $text): self {}
}