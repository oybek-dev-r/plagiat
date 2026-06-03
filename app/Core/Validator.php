<?php

namespace App\Core;

/**
 * Lightweight validation with a small rule set.
 * Usage:
 *   $v = new Validator($data, ['email' => 'required|email', 'age' => 'required|int|min:18']);
 *   if ($v->fails()) { ... $v->errors() ... }
 */
class Validator
{
    protected array $data;
    protected array $rules;
    protected array $errors = [];

    protected array $labels;

    public function __construct(array $data, array $rules, array $labels = [])
    {
        $this->data   = $data;
        $this->rules  = $rules;
        $this->labels = $labels;
        $this->validate();
    }

    protected function label(string $field): string
    {
        return $this->labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
    }

    protected function validate(): void
    {
        foreach ($this->rules as $field => $ruleSet) {
            $rules = is_array($ruleSet) ? $ruleSet : explode('|', $ruleSet);
            $value = $this->data[$field] ?? null;

            foreach ($rules as $rule) {
                $param = null;
                if (str_contains($rule, ':')) {
                    [$rule, $param] = explode(':', $rule, 2);
                }
                $this->applyRule($field, $value, $rule, $param);
            }
        }
    }

    protected function applyRule(string $field, mixed $value, string $rule, ?string $param): void
    {
        $label = $this->label($field);
        $empty = $value === null || $value === '';

        switch ($rule) {
            case 'required':
                if ($empty) {
                    $this->addError($field, "{$label} maydoni majburiy.");
                }
                break;
            case 'email':
                if (!$empty && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, "{$label} to'g'ri email bo'lishi kerak.");
                }
                break;
            case 'int':
                if (!$empty && filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $this->addError($field, "{$label} butun son bo'lishi kerak.");
                }
                break;
            case 'numeric':
                if (!$empty && !is_numeric($value)) {
                    $this->addError($field, "{$label} raqam bo'lishi kerak.");
                }
                break;
            case 'min':
                if (!$empty && mb_strlen((string) $value) < (int) $param) {
                    $this->addError($field, "{$label} kamida {$param} ta belgidan iborat bo'lishi kerak.");
                }
                break;
            case 'max':
                if (!$empty && mb_strlen((string) $value) > (int) $param) {
                    $this->addError($field, "{$label} ko'pi bilan {$param} ta belgidan iborat bo'lishi kerak.");
                }
                break;
            case 'in':
                $options = explode(',', (string) $param);
                if (!$empty && !in_array((string) $value, $options, true)) {
                    $this->addError($field, "{$label} qiymati noto'g'ri.");
                }
                break;
            case 'date':
                if (!$empty && !strtotime((string) $value)) {
                    $this->addError($field, "{$label} to'g'ri sana bo'lishi kerak.");
                }
                break;
            case 'confirmed':
                if ($value !== ($this->data[$field . '_confirmation'] ?? null)) {
                    $this->addError($field, "{$label} tasdig'i mos kelmadi.");
                }
                break;
        }
    }

    protected function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function passes(): bool
    {
        return empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    /** First error message for each field, flattened. */
    public function firstErrors(): array
    {
        $out = [];
        foreach ($this->errors as $field => $messages) {
            $out[$field] = $messages[0];
        }
        return $out;
    }

    public function firstError(): ?string
    {
        foreach ($this->errors as $messages) {
            return $messages[0];
        }
        return null;
    }
}
