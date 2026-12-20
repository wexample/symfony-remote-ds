<?php

namespace Wexample\SymfonyRemoteDs\Api\Controller;

use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Wexample\PhpRemote\Class\RemoteRegistry;
use Wexample\PhpRemote\Class\RemoteStatus;
use Wexample\SymfonyApi\Api\Class\ApiResponse;
use Wexample\SymfonyApi\Api\Controller\AbstractApiController;
use Wexample\SymfonyHelpers\Controller\AbstractController;
use Wexample\SymfonyRemoteDs\Security\RemoteAccessVoter;

/**
 * Checks one remote on demand, for the screen's rows and its "Test" button.
 * Restricted to the configured access role: every call reaches out to a service
 * outside the app.
 *
 * The check is the remote's own, timed as the registry times it, and told to
 * nobody: the registry's reports what it finds, and a page opened would then
 * open and close incidents by being looked at.
 */
#[Route(path: '_api/remote/', name: 'api_remote_')]
#[IsGranted(RemoteAccessVoter::ATTRIBUTE)]
class RemoteController extends AbstractApiController
{
    final public const string ROUTE_CHECK = 'api_remote_check';

    #[Route(path: 'check/{key}', name: 'check', methods: AbstractController::ROUTE_OPTIONS_METHOD_ONLY_GET, options: AbstractController::ROUTE_OPTIONS_ONLY_EXPOSE)]
    public function check(
        string $key,
        RemoteRegistry $registry,
    ): ApiResponse {
        if (! isset($registry->all()[$key])) {
            return self::apiResponseError('Unknown remote.');
        }

        $remote = $registry->get($key);

        return self::apiResponseSuccess(data: [
            'key' => $key,
            'label' => $remote->getLabel(),
        ] + RemoteStatus::measure($remote->checkStatus(...))->toArray());
    }
}
