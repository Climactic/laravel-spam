<?php

namespace Climactic\Spam\Http\Middleware;

use Climactic\Spam\Spam;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class BlockSpamEmails
{
    public function __construct(private readonly Spam $spam) {}

    public function handle(Request $request, Closure $next, ?string $field = null): Response
    {
        $field ??= config('spam.default_field', 'email');

        $value = $request->input($field);

        if (is_string($value) && $value !== '' && $this->spam->isSpamEmail($value)) {
            throw ValidationException::withMessages([
                $field => [config('spam.message')],
            ]);
        }

        return $next($request);
    }
}
