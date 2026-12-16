<?php
/** Tiny form builder for the dashboard views. Every value is escaped. */
defined('YD') || exit;

final class F
{
    /** Prefix for element ids when a page shows several forms with the same fields. */
    public static string $scope = '';

    private static function id(string $name): string
    {
        return 'f-' . (self::$scope !== '' ? self::$scope . '-' : '') . preg_replace('/[^a-z0-9]+/i', '-', $name);
    }

    private static function wrap(string $name, string $label, string $control, string $help = '', string $class = ''): string
    {
        return '<div class="fld ' . e($class) . '"><label for="' . self::id($name) . '">' . e($label) . '</label>' . $control
            . ($help !== '' ? '<p class="fld__help">' . $help . '</p>' : '') . '</div>';
    }

    public static function text(string $name, string $label, $value = '', array $o = []): string
    {
        $type = $o['type'] ?? 'text';
        $attrs = '';
        foreach (['placeholder', 'maxlength', 'pattern', 'autocomplete', 'min', 'max', 'step', 'inputmode', 'autocapitalize', 'spellcheck'] as $a) {
            if (isset($o[$a])) {
                $attrs .= ' ' . $a . '="' . e($o[$a]) . '"';
            }
        }
        if (!empty($o['required'])) {
            $attrs .= ' required';
        }
        $control = '<input id="' . self::id($name) . '" name="' . e($name) . '" type="' . e($type) . '" value="' . e($value) . '"' . $attrs . '>';
        return self::wrap($name, $label, $control, $o['help'] ?? '', $o['class'] ?? '');
    }

    public static function area(string $name, string $label, $value = '', array $o = []): string
    {
        $control = '<textarea id="' . self::id($name) . '" name="' . e($name) . '" rows="' . (int) ($o['rows'] ?? 3) . '"'
            . (isset($o['maxlength']) ? ' maxlength="' . (int) $o['maxlength'] . '"' : '')
            . (!empty($o['required']) ? ' required' : '')
            . (isset($o['placeholder']) ? ' placeholder="' . e($o['placeholder']) . '"' : '') . '>' . e($value) . '</textarea>';
        return self::wrap($name, $label, $control, $o['help'] ?? '', $o['class'] ?? '');
    }

    public static function select(string $name, string $label, array $options, $value = '', array $o = []): string
    {
        $html = '<select id="' . self::id($name) . '" name="' . e($name) . '">';
        foreach ($options as $k => $v) {
            $html .= '<option value="' . e($k) . '"' . ((string) $k === (string) $value ? ' selected' : '') . '>' . e($v) . '</option>';
        }
        return self::wrap($name, $label, $html . '</select>', $o['help'] ?? '', $o['class'] ?? '');
    }

    public static function toggle(string $name, string $label, $on, string $help = ''): string
    {
        return '<label class="tgl"><input type="hidden" name="' . e($name) . '" value="0"><input type="checkbox" name="' . e($name) . '" value="1"'
            . ($on ? ' checked' : '') . '><span class="tgl__ui" aria-hidden="true"></span><span class="tgl__txt"><b>' . e($label) . '</b>'
            . ($help !== '' ? '<small>' . $help . '</small>' : '') . '</span></label>';
    }

    public static function color(string $name, string $label, string $value): string
    {
        return '<label class="clr"><input type="color" name="' . e($name) . '" value="' . e($value) . '"><span>' . e($label) . '</span></label>';
    }

    public static function range(string $name, string $label, $value, float $min, float $max, float $step, string $unit = ''): string
    {
        return '<div class="fld fld--range"><label for="' . self::id($name) . '">' . e($label) . '</label> <output for="' . self::id($name) . '">' . e($value) . e($unit) . '</output>'
            . '<input id="' . self::id($name) . '" type="range" name="' . e($name) . '" value="' . e($value) . '" min="' . $min . '" max="' . $max . '" step="' . $step . '" data-unit="' . e($unit) . '"></div>';
    }

    public static function icon(string $id, string $class = ''): string
    {
        return '<svg class="ai' . ($class !== '' ? ' ' . e($class) : '') . '" aria-hidden="true" focusable="false"><use href="#a-' . e($id) . '"/></svg>';
    }

    public static function lines(array $items): string
    {
        return implode("\n", array_map('strval', $items));
    }

    public static function splitLines($text, int $max = 40, int $len = 200): array
    {
        $out = [];
        foreach (preg_split('/\R/', (string) $text) as $line) {
            $line = clean_text($line, $len);
            if ($line !== '') {
                $out[] = $line;
            }
        }
        return array_slice($out, 0, $max);
    }
}
