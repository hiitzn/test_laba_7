<?php

declare(strict_types=1);

namespace App\Infrastructure\GraphQL\Type;

use Overblog\GraphQLBundle\Annotation as GQL;

/**
 * Empty type class for GraphQL root Mutation.
 * Methods will be attached via resolver classes using #[GQL\Provider] attribute.
 */
#[GQL\Type(name: "Mutation")]
class Mutation
{
}