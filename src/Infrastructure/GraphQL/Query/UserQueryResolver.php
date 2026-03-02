<?php

declare(strict_types=1);

namespace App\Infrastructure\GraphQL\Query;

use App\Domain\Model\User;
use App\Infrastructure\GraphQL\Type\UserType;
use Overblog\GraphQLBundle\Annotation as GQL;
use Symfony\Bundle\SecurityBundle\Security;

#[GQL\Provider]
readonly class UserQueryResolver
{
    public function __construct(
        private Security $security
    ) {}

    #[GQL\Query(name: "me", type: "User")]
    public function me(): ?UserType
    {
        /** @var User|null $user */
        $user = $this->security->getUser();

        if ($user === null) {
            return null;
        }

        $type = new UserType();
        $type->externalId = $user->getExternalId();
        $type->name = $user->getName();
        $type->email = $user->getEmail();

        return $type;
    }
}