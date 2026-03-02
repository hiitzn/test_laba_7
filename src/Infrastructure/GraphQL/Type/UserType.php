<?php

declare(strict_types=1);

namespace App\Infrastructure\GraphQL\Type;

use Overblog\GraphQLBundle\Annotation as GQL;

#[GQL\Type(name: "User")]
class UserType
{
    #[GQL\Field(type: "Int!")]
    public int $externalId;

    #[GQL\Field(type: "String!")]
    public string $name;

    #[GQL\Field(type: "String!")]
    public string $email;
}