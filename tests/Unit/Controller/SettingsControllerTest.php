<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Registration\Tests\Unit\Controller;

use ChristophWurst\Nextcloud\Testing\TestCase;
use OCA\Registration\AuditLog\Operation;
use OCA\Registration\Controller\SettingsController;
use OCP\AppFramework\Http;
use OCP\AppFramework\Services\IAppConfig;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IGroup;
use OCP\IGroupManager;
use OCP\IL10N;
use OCP\IRequest;
use OCP\Log\Audit\CriticalActionPerformedEvent;
use PHPUnit\Framework\MockObject\MockObject;

class SettingsControllerTest extends TestCase {
	/** @var array<string, string|bool> */
	private array $values = [];
	private IGroupManager&MockObject $groupManager;
	private IEventDispatcher&MockObject $eventDispatcher;
	private SettingsController $controller;

	protected function setUp(): void {
		parent::setUp();

		$config = $this->createMock(IAppConfig::class);
		$config->method('getAppValueString')
			->willReturnCallback(fn (string $key, string $default = ''): string => (string)($this->values[$key] ?? $default));
		$config->method('getAppValueBool')
			->willReturnCallback(fn (string $key, bool $default = false): bool => (bool)($this->values[$key] ?? $default));
		$config->method('setAppValueString')
			->willReturnCallback(function (string $key, string $value): bool {
				$this->values[$key] = $value;
				return true;
			});
		$config->method('setAppValueBool')
			->willReturnCallback(function (string $key, bool $value): bool {
				$this->values[$key] = $value;
				return true;
			});
		$config->method('deleteAppValue')
			->willReturnCallback(function (string $key): void {
				unset($this->values[$key]);
			});
		$this->groupManager = $this->createMock(IGroupManager::class);
		$this->eventDispatcher = $this->createMock(IEventDispatcher::class);
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnArgument(0);

		$this->controller = new SettingsController(
			'registration',
			$this->createMock(IRequest::class),
			$l10n,
			$config,
			$this->groupManager,
			$this->eventDispatcher,
		);
	}

	public function testAdminLogsChangedKeys(): void {
		$this->values = ['additional_hint' => 'Hello', 'show_domains' => true];
		$this->groupManager->method('get')->with('registered')->willReturn($this->createMock(IGroup::class));
		$this->eventDispatcher->expects($this->once())
			->method('dispatchTyped')
			->willReturnCallback(function (CriticalActionPerformedEvent $event): void {
				$this->assertSame('Registration settings were updated: %s', $event->getLogMessage());
				$this->assertSame([
					'changedKeys' => 'allowed_domains, registered_user_group, admin_approval_required, domains_is_blocklist',
				], $event->getParameters());
				$this->assertOperation(Operation::SettingsUpdated, $event);
			});

		$response = $this->controller->admin('registered', 'example.com', 'Hello', '', '', true, false, false, false, false, false, false, true, true, false);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
	}

	public function testAdminWithInvalidRegexLogsNothing(): void {
		$this->eventDispatcher->expects($this->never())->method('dispatchTyped');

		$response = $this->controller->admin(null, '', '', '', '/(', false, false, false, false, false, false, false, false, false, false);

		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
	}

	private function assertOperation(Operation $operation, CriticalActionPerformedEvent $event): void {
		if (method_exists($event, 'getOperation')) {
			$this->assertSame($operation->value, $event->getOperation());
		}
	}
}
