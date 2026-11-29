<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\RedirectResponse;

/**
 * A business rule refused the operation. The message key points to lang/pt_BR.
 */
class BusinessRuleException extends Exception
{
    public function __construct(public readonly string $translationKey)
    {
        parent::__construct("Business rule refused: {$translationKey}");
    }

    public function render(): RedirectResponse
    {
        return back()->withErrors(['rule' => __($this->translationKey)]);
    }

    /**
     * Refusals are expected behaviour and do not belong in the error log.
     */
    public function report(): bool
    {
        return true;
    }
}
