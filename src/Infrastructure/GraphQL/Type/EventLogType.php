<?php

declare(strict_types=1);

namespace App\Infrastructure\GraphQL\Type;

use Overblog\GraphQLBundle\Annotation as GQL;

#[GQL\Type(name: "EventLog")]
class EventLogType
{
    #[GQL\Field(type: "String!")]
    public string $eventType;

    #[GQL\Field(type: "String!")]
    public string $payload;

    #[GQL\Field(type: "String!")]
    public string $createdAt;
}