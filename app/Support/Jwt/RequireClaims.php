<?php

namespace App\Support\Jwt;

use Lcobucci\JWT\Token;
use Lcobucci\JWT\UnencryptedToken;
use Lcobucci\JWT\Validation\Constraint;
use Lcobucci\JWT\Validation\ConstraintViolation;

final class RequireClaims implements Constraint
{
    /** @param list<string> $claims */
    public function __construct(private readonly array $claims) {}

    public function assert(Token $token): void
    {
        if (! $token instanceof UnencryptedToken) {
            throw ConstraintViolation::error('The token has no readable claims.', $this);
        }

        foreach ($this->claims as $claim) {
            if (! $token->claims()->has($claim)) {
                throw ConstraintViolation::error("The token is missing the [{$claim}] claim.", $this);
            }
        }
    }
}
