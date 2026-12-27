<?php

declare(strict_types=1);

namespace App\Support;

use Closure;
use Illuminate\Validation\Rule;

/**
 * Aturan validasi editor blok, disusun dari BlockSchema dan isi blok saat ini (untuk daftar bertingkat
 * seperti kolom & elemen). Kunci aturan relatif ke `$prefix` (mis. "form.").
 *
 * @phpstan-import-type Field from BlockSchema
 */
final class BlockRules
{
    private const string PHOTO_SRC = '/^(uploads|images)\/[A-Za-z0-9_\/.\-]+$/';

    /**
     * @param  array<string, mixed>  $content
     * @param  list<string>  $otherAnchors  anchor blok lain di halaman yang sama
     * @return array<string, mixed>
     */
    public static function block(string $type, array $content, array $otherAnchors, string $prefix): array
    {
        $rules = [
            "{$prefix}anchor" => ['nullable', 'string', 'max:40', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::notIn($otherAnchors)],
            "{$prefix}visible" => ['boolean'],
        ];

        foreach (BlockLayout::supports($type) as $key) {
            $rules["{$prefix}settings.{$key}"] = in_array($key, ['background_custom', 'text_custom'], true)
                ? ['nullable', 'string', 'regex:'.BlockLayout::HEX]
                : ['required', Rule::in(BlockLayout::OPTIONS[$key])];
        }

        foreach (BlockSchema::fields($type) as $field) {
            $rules += self::field($field, $content[$field['key']] ?? null, "{$prefix}content.{$field['key']}", "{$prefix}linesText.{$field['key']}");
        }

        return $rules;
    }

    /**
     * @param  Field  $field
     * @return array<string, mixed>
     */
    public static function field(array $field, mixed $value, string $path, string $linesPath = ''): array
    {
        $required = ($field['required'] ?? false) ? 'required' : 'nullable';
        $max = $field['max'] ?? 255;

        return match ($field['kind']) {
            'text', 'textarea' => [$path => [$required, 'string', "max:{$max}"]],
            'lines' => [$linesPath => ['nullable', 'string', 'max:2000', self::lineCount($field)]],
            'url' => [$path => [$required, 'string', 'max:500', 'regex:'.BlockSchema::LINK_PATTERN]],
            'link' => [
                "{$path}.label" => [$required, 'string', 'max:60'],
                "{$path}.href" => [$required, 'string', 'max:500', 'regex:'.BlockSchema::LINK_PATTERN],
            ],
            'select' => [$path => ['required', Rule::in($field['options'] ?? [])]],
            'toggle' => [$path => ['boolean']],
            'richtext' => [$path => ['nullable', 'string', 'max:20000', self::richTextLength($max)]],
            'photo' => self::photo($path, $field['required'] ?? false),
            'photos' => [
                $path => ['array', 'min:'.($field['min_items'] ?? 0), 'max:'.($field['max_items'] ?? 20)],
                ...self::photo("{$path}.*", true),
            ],
            'items' => [
                $path => ['array', 'max:'.($field['max_items'] ?? 20)],
                ...collect($field['fields'] ?? [])->mapWithKeys(fn (array $sub): array => self::field($sub, null, "{$path}.*.{$sub['key']}"))->all(),
            ],
            'menu' => [
                $path => ['array', 'max:'.BlockSchema::MAX_MENU_ITEMS],
                "{$path}.*.label" => ['required', 'string', 'max:40'],
                "{$path}.*.href" => ['nullable', 'string', 'max:500', 'regex:'.BlockSchema::LINK_PATTERN],
                "{$path}.*.visible" => ['boolean'],
                "{$path}.*.children" => ['array', 'max:'.BlockSchema::MAX_SUBMENU_ITEMS],
                "{$path}.*.children.*.label" => ['required', 'string', 'max:40'],
                "{$path}.*.children.*.href" => ['required', 'string', 'max:500', 'regex:'.BlockSchema::LINK_PATTERN],
            ],
            'link_columns' => [
                $path => ['array', 'max:'.BlockSchema::MAX_LINK_COLUMNS],
                "{$path}.*.title" => ['nullable', 'string', 'max:40'],
                "{$path}.*.links" => ['array', 'max:'.BlockSchema::MAX_COLUMN_LINKS],
                "{$path}.*.links.*.kind" => ['required', Rule::in(['link', 'categories'])],
                "{$path}.*.links.*.label" => ['exclude_if:'.self::sibling($path, 'kind').',categories', 'required', 'string', 'max:60'],
                "{$path}.*.links.*.href" => ['exclude_if:'.self::sibling($path, 'kind').',categories', 'required', 'string', 'max:500', 'regex:'.BlockSchema::LINK_PATTERN],
                "{$path}.*.links.*.new_tab" => ['boolean'],
            ],
            'columns' => self::columns($path, is_array($value) ? $value : [], $field),
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, string>
     */
    public static function attributes(string $type, array $content, string $prefix): array
    {
        $attributes = [
            "{$prefix}anchor" => __('admin.blocks.anchor'),
        ];

        foreach (BlockLayout::supports($type) as $key) {
            $attributes["{$prefix}settings.{$key}"] = __('admin.blocks.layout.'.$key);
        }

        foreach (BlockSchema::fields($type) as $field) {
            $attributes += self::fieldAttributes($field, "{$prefix}content.{$field['key']}", "{$prefix}linesText.{$field['key']}", __('admin.blocks.fields.'.$field['key']));
        }

        if ($type === 'section') {
            $columns = is_array($content['columns'] ?? null) ? $content['columns'] : [];
            foreach ($columns as $ci => $column) {
                $elements = is_array($column) && is_array($column['elements'] ?? null) ? $column['elements'] : [];
                foreach ($elements as $ei => $element) {
                    if (! is_array($element)) {
                        continue;
                    }
                    $base = "{$prefix}content.columns.{$ci}.elements.{$ei}";
                    foreach (BlockSchema::elementFields((string) ($element['type'] ?? '')) as $field) {
                        $attributes += self::fieldAttributes($field, "{$base}.{$field['key']}", '', __('admin.blocks.element_fields.'.$field['key']));
                    }
                }
            }
        }

        return $attributes;
    }

    /**
     * @param  Field  $field
     * @return array<string, string>
     */
    private static function fieldAttributes(array $field, string $path, string $linesPath, string $label): array
    {
        $attributes = [$path => $label];
        if ($linesPath !== '') {
            $attributes[$linesPath] = $label;
        }
        $attributes["{$path}.label"] = $label.' ('.__('admin.blocks.link_label').')';
        $attributes["{$path}.href"] = $label.' ('.__('admin.blocks.link_href').')';
        foreach (['', '.*'] as $wild) {
            $attributes["{$path}{$wild}.src"] = $label;
            $attributes["{$path}{$wild}.alt"] = __('admin.images.alt');
            $attributes["{$path}{$wild}.caption"] = __('admin.blocks.caption');
            $attributes["{$path}{$wild}.focus"] = __('admin.images.focus');
        }
        foreach ($field['fields'] ?? [] as $sub) {
            $attributes["{$path}.*.{$sub['key']}"] = __('admin.blocks.fields.'.$sub['key']);
        }
        $attributes["{$path}.*.label"] = __('admin.blocks.link_label');
        $attributes["{$path}.*.href"] = __('admin.blocks.link_href');
        $attributes["{$path}.*.children.*.label"] = __('admin.blocks.link_label');
        $attributes["{$path}.*.children.*.href"] = __('admin.blocks.link_href');
        $attributes["{$path}.*.title"] = __('admin.blocks.column_title');
        $attributes["{$path}.*.links.*.label"] = __('admin.blocks.link_label');
        $attributes["{$path}.*.links.*.href"] = __('admin.blocks.link_href');

        return $attributes;
    }

    /**
     * @param  array<array-key, mixed>  $columns
     * @param  Field  $field
     * @return array<string, mixed>
     */
    private static function columns(string $path, array $columns, array $field): array
    {
        $rules = [
            $path => ['required', 'array', 'min:1', 'max:'.($field['max_items'] ?? BlockSchema::MAX_COLUMNS)],
            "{$path}.*.elements" => ['array', 'max:'.BlockSchema::MAX_ELEMENTS],
            "{$path}.*.elements.*.type" => ['required', Rule::in(BlockSchema::ELEMENT_TYPES)],
        ];

        foreach (array_values($columns) as $ci => $column) {
            $elements = is_array($column) && is_array($column['elements'] ?? null) ? array_values($column['elements']) : [];
            foreach ($elements as $ei => $element) {
                $base = "{$path}.{$ci}.elements.{$ei}";
                foreach (BlockSchema::elementFields(is_array($element) ? (string) ($element['type'] ?? '') : '') as $sub) {
                    $rules += self::field($sub, null, "{$base}.{$sub['key']}");
                }
                foreach (BlockLayout::ELEMENT_OPTIONS as $key => $options) {
                    $rules["{$base}.style.{$key}"] = ['required', Rule::in($options)];
                }
                $rules["{$base}.style.background_custom"] = ['nullable', 'string', 'regex:'.BlockLayout::HEX];
                $rules["{$base}.style.text_custom"] = ['nullable', 'string', 'regex:'.BlockLayout::HEX];
                $rules["{$base}.ref"] = ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'];
            }
        }

        return $rules;
    }

    /**
     * @return array<string, mixed>
     */
    private static function photo(string $prefix, bool $required): array
    {
        return [
            // src hanya berasal dari unggahan (uploads/...) atau aset bawaan di public/images.
            "{$prefix}.src" => [$required ? 'required' : 'nullable', 'string', 'max:255', 'regex:'.self::PHOTO_SRC, 'not_regex:/\.\./'],
            "{$prefix}.alt" => ["required_with:{$prefix}.src", 'nullable', 'string', 'max:255'],
            "{$prefix}.caption" => ['nullable', 'string', 'max:80'],
            "{$prefix}.focus" => ['required', 'regex:'.ImageFocus::PATTERN],
        ];
    }

    /** Aturan `exclude_if` butuh nama isian saudara dengan wildcard yang sama. */
    private static function sibling(string $path, string $key): string
    {
        return "{$path}.*.links.*.{$key}";
    }

    /**
     * @param  Field  $field
     */
    private static function lineCount(array $field): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($field): void {
            $lines = array_filter(array_map('trim', preg_split('/\R/', is_string($value) ? $value : '') ?: []), fn (string $line): bool => $line !== '');
            $min = $field['min_items'] ?? 0;
            $max = $field['max_items'] ?? 20;

            if (count($lines) < $min) {
                $fail(__('admin.blocks.lines_min', ['count' => $min]));
            } elseif (count($lines) > $max) {
                $fail(__('admin.blocks.lines_max', ['count' => $max]));
            }
        };
    }

    private static function richTextLength(int $max): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($max): void {
            if (mb_strlen(RichText::plain(is_string($value) ? $value : '')) > $max) {
                $fail(__('validation.max.string', ['attribute' => __('admin.blocks.element_fields.html'), 'max' => $max]));
            }
        };
    }
}
