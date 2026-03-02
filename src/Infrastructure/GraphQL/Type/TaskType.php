<?php

declare(strict_types=1);

namespace App\Infrastructure\GraphQL\Type;

use Overblog\GraphQLBundle\Annotation as GQL;

#[GQL\Type(name: "Task")]
class TaskType
{
    #[GQL\Field(type: "String!")]
    public string $id;

    #[GQL\Field(type: "String!")]
    public string $name;

    #[GQL\Field(type: "String")]
    public ?string $description;

    #[GQL\Field(type: "String!")]
    public string $status;

    #[GQL\Field(type: "Int")]
    public ?int $assignedUserId;

    #[GQL\Field(type: "User")]
    public ?UserType $user = null;
}