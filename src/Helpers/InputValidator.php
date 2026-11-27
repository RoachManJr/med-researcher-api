<?php

declare(strict_types=1);

namespace App\Helpers;

use Valitron\Validator;

/**
 * Validates a JSON body against a simple field spec, using Valitron for the rules.
 *
 * Spec format, per field:
 *   'name'       => ['type' => 'string', 'max' => 150, 'required' => true],
 *   'birth_year' => ['type' => 'int', 'min' => -3000, 'max' => 2100, 'nullable' => true],
 *   'type'       => ['type' => 'string', 'in' => ['book', 'article']],
 *   'website'    => ['type' => 'url', 'max' => 500, 'nullable' => true],
 *
 * Types: string, int, float, url, email.
 */
final class InputValidator
{
    /**
     * @param array<string, mixed>                $data
     * @param array<string, array<string, mixed>> $spec
     * @param bool                                $enforceRequired true for create (POST), false for partial update (PUT)
     * @return array<string, string[]> field => messages (empty when valid)
     */
    public static function validate(array $data, array $spec, bool $enforceRequired): array
    {
        $errors = [];

        foreach (array_keys($data) as $field) {
            if (!array_key_exists($field, $spec)) {
                $errors[$field][] = 'Unknown field.';
            }
        }

        $v = new Validator($data);
        $v->setPrependLabels(false);

        foreach ($spec as $field => $rules) {
            $present = array_key_exists($field, $data);
            $value = $data[$field] ?? null;

            if ($present && $value === null && !($rules['nullable'] ?? false)) {
                $errors[$field][] = 'This field cannot be null.';
                continue;
            }

            if ($enforceRequired && ($rules['required'] ?? false)) {
                $v->rule('required', $field)->message('This field is required.');
            }

            if (!$present || $value === null) {
                continue;
            }

            switch ($rules['type'] ?? 'string') {
                case 'string':
                case 'url':
                case 'email':
                    if (!is_string($value)) {
                        $errors[$field][] = 'Must be a string.';
                        continue 2;
                    }
                    // On create, Valitron's "required" already rejects blank strings.
                    if (!$enforceRequired && ($rules['required'] ?? false) && trim($value) === '') {
                        $errors[$field][] = 'Cannot be empty.';
                        continue 2;
                    }
                    if (isset($rules['max'])) {
                        $v->rule('lengthMax', $field, $rules['max'])->message("Must be at most {$rules['max']} characters.");
                    }
                    if (($rules['type'] ?? '') === 'url') {
                        $v->rule('url', $field)->message('Must be a valid URL (http or https).');
                    }
                    if (($rules['type'] ?? '') === 'email') {
                        $v->rule('email', $field)->message('Must be a valid email address.');
                    }
                    if (isset($rules['min_length'])) {
                        $v->rule('lengthMin', $field, $rules['min_length'])->message("Must be at least {$rules['min_length']} characters.");
                    }
                    break;

                case 'int':
                    if (!is_int($value)) {
                        $errors[$field][] = 'Must be an integer.';
                        continue 2;
                    }
                    break;

                case 'float':
                    if (!is_int($value) && !is_float($value)) {
                        $errors[$field][] = 'Must be a number.';
                        continue 2;
                    }
                    break;
            }

            if (in_array($rules['type'] ?? 'string', ['int', 'float'], true)) {
                if (isset($rules['min'])) {
                    $v->rule('min', $field, $rules['min'])->message("Must be at least {$rules['min']}.");
                }
                if (isset($rules['max'])) {
                    $v->rule('max', $field, $rules['max'])->message("Must be at most {$rules['max']}.");
                }
            }

            if (isset($rules['in'])) {
                $v->rule('in', $field, $rules['in'])->message('Must be one of: ' . implode(', ', $rules['in']) . '.');
            }
        }

        if (!$v->validate()) {
            foreach ($v->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $errors[$field][] = $message;
                }
            }
        }

        return $errors;
    }

    /**
     * Checks that $from <= $to when both are set (e.g. birth/death years).
     *
     * @param array<string, mixed>    $merged the record as it will be saved
     * @param array<string, string[]> $errors
     */
    public static function checkRange(array $merged, string $from, string $to, array &$errors): void
    {
        if (isset($merged[$from], $merged[$to]) && is_int($merged[$from]) && is_int($merged[$to]) && $merged[$from] > $merged[$to]) {
            $errors[$to][] = "Must be greater than or equal to $from.";
        }
    }
}
