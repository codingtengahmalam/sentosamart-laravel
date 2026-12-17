<?php

namespace App\Livewire\Concerns;

use Closure;
use Illuminate\Validation\ValidationException;

/**
 * Livewire screens call the service-layer Actions, which validate their own input. This shows
 * an Action's validation errors on the screen's form fields: an error for `name` lands on
 * `{form}.name`, so a page with several forms marks only the one that was submitted.
 */
trait ShowsActionErrors
{
    /**
     * Run an Action and re-key its validation errors under a form's property name.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $action
     * @return TResult
     *
     * @throws ValidationException
     */
    protected function withErrorsOn(string $form, Closure $action): mixed
    {
        try {
            return $action();
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(
                collect($exception->errors())
                    ->mapWithKeys(fn (array $messages, string $field): array => ["{$form}.{$field}" => $messages])
                    ->all(),
            );
        }
    }
}
